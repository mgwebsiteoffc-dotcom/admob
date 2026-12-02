<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\PlatformConnection;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function index(Request $request): View
    {
        $query = Organization::withoutGlobalScopes()->withCount(['users', 'workspaces']);

        if ($q = $request->string('q')->toString()) {
            $query->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')
                ->orWhere('legal_name', 'like', '%'.$q.'%')
                ->orWhere('billing_email', 'like', '%'.$q.'%')
                ->orWhere('gstin', 'like', '%'.$q.'%'));
        }
        if ($status = $request->string('status')->toString()) {
            if ($status !== 'all') $query->where('status', $status);
        }
        if ($plan = $request->string('plan')->toString()) {
            if ($plan !== 'all') $query->where('plan_code', $plan);
        }

        return view('superadmin.clients.index', [
            'clients' => $query->orderByDesc('created_at')->paginate(25)->withQueryString(),
            'plans' => config('qcomos.plans'),
            'filters' => $request->only(['q', 'status', 'plan']),
            'totals' => [
                'all' => Organization::withoutGlobalScopes()->count(),
                'active' => Organization::withoutGlobalScopes()->where('status', 'active')->count(),
                'trial' => Organization::withoutGlobalScopes()->where('status', 'trialing')->count(),
                'suspended' => Organization::withoutGlobalScopes()->where('status', 'suspended')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('superadmin.clients.create', ['plans' => config('qcomos.plans')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['required', 'string', 'max:160'],
            'brand_name' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'plan_code' => ['required', 'string', 'in:'.implode(',', array_keys(config('qcomos.plans')))],
            'password' => ['required', Password::min(10)->mixedCase()->numbers()],
        ]);

        $org = $this->tenants->onboard($data);

        AuditLog::record('superadmin.client_created', [
            'outcome' => 'success',
            'organization_id' => $org->id,
            'auditable_type' => Organization::class,
            'auditable_id' => $org->id,
            'request_payload' => ['plan' => $org->plan_code, 'email' => $data['email']],
        ]);

        return redirect()->route('superadmin.clients.show', $org)->with('status', 'Client "'.$org->name.'" created.');
    }

    public function show(Organization $client): View
    {
        $client->load(['workspaces', 'subscriptions', 'invoices' => fn ($q) => $q->latest()->limit(10)]);

        return view('superadmin.clients.show', [
            'client' => $client,
            'plan' => $client->plan(),
            'plans' => config('qcomos.plans'),
            'members' => User::withoutGlobalScopes()->where('organization_id', $client->id)->get(),
            'connections' => PlatformConnection::withoutGlobalScopes()->where('organization_id', $client->id)->get(),
            'usage' => [
                'campaigns' => \App\Models\Campaign::withoutGlobalScopes()->where('organization_id', $client->id)->count(),
                'spend' => \App\Models\Campaign::withoutGlobalScopes()->where('organization_id', $client->id)->sum('spend'),
                'settlements' => \App\Models\Settlement::withoutGlobalScopes()->where('organization_id', $client->id)->count(),
                'claims' => \App\Models\Claim::withoutGlobalScopes()->where('organization_id', $client->id)->count(),
                'recovered' => \App\Models\Claim::withoutGlobalScopes()->where('organization_id', $client->id)->sum('recovered_amount'),
                'audit_events' => AuditLog::withoutGlobalScopes()->where('organization_id', $client->id)->count(),
            ],
            'recentAudit' => AuditLog::withoutGlobalScopes()->where('organization_id', $client->id)->latest()->limit(15)->get(),
            'tickets' => \App\Models\SupportTicket::withoutGlobalScopes()->where('organization_id', $client->id)->latest()->limit(8)->get(),
            'invoices' => $client->invoices,
        ]);
    }

    public function update(Request $request, Organization $client): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'legal_name' => ['nullable', 'string', 'max:160'],
            'billing_email' => ['nullable', 'email', 'max:160'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'seats_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $notes = $data['notes'] ?? null;
        unset($data['notes']);
        $settings = $client->settings ?? [];
        $settings['notes'] = $notes;
        $data['settings'] = $settings;

        $client->update($data);
        AuditLog::record('superadmin.client_updated', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'auditable_type' => Organization::class,
            'auditable_id' => $client->id,
        ]);

        return back()->with('status', 'Client updated.');
    }

    public function updatePlan(Request $request, Organization $client): RedirectResponse
    {
        $data = $request->validate([
            'plan_code' => ['required', 'string', 'in:'.implode(',', array_keys(config('qcomos.plans')))],
            'status' => ['required', 'in:trialing,active,past_due,suspended,cancelled'],
            'trial_ends_at' => ['nullable', 'date'],
            'seats_limit' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $client->update($data);
        $client->recalculateMrr();

        Subscription::withoutGlobalScopes()->updateOrCreate(
            ['organization_id' => $client->id, 'status' => 'active'],
            [
                'plan_code' => $client->plan_code,
                'status' => $data['status'] === 'active' ? 'active' : 'trialing',
                'seats' => $data['seats_limit'],
                'amount' => (int) (($client->mrr ?? 0)),
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
                'trial_ends_at' => $data['trial_ends_at'],
            ]
        );

        AuditLog::record('superadmin.plan_changed', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'request_payload' => $data,
        ]);

        return back()->with('status', 'Plan and subscription updated.');
    }

    public function updateEntitlements(Request $request, Organization $client): RedirectResponse
    {
        $data = $request->validate([
            'products' => ['nullable', 'array'],
            'products.*' => ['string', 'in:adpilot,reconpilot,profitpilot,service'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string'],
        ]);

        $client->update([
            'feature_overrides' => [
                'products' => array_values($data['products'] ?? []),
                'features' => array_values($data['features'] ?? []),
            ],
        ]);

        AuditLog::record('superadmin.entitlements_updated', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'request_payload' => $data,
        ]);

        return back()->with('status', 'Product entitlements updated.');
    }

    public function suspend(Organization $client): RedirectResponse
    {
        $client->update(['status' => 'suspended', 'suspended_at' => now()]);
        AuditLog::record('superadmin.client_suspended', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'auditable_type' => Organization::class,
            'auditable_id' => $client->id,
        ]);
        return back()->with('status', 'Client suspended.');
    }

    public function reactivate(Organization $client): RedirectResponse
    {
        $client->update(['status' => 'active', 'suspended_at' => null]);
        AuditLog::record('superadmin.client_reactivated', [
            'outcome' => 'success',
            'organization_id' => $client->id,
        ]);
        return back()->with('status', 'Client reactivated.');
    }

    public function impersonate(Request $request, Organization $client): RedirectResponse
    {
        $target = User::withoutGlobalScopes()->where('organization_id', $client->id)->where('role', 'owner')->first();

        if (! $target) {
            return back()->withErrors(['impersonate' => 'No owner user found for this client.']);
        }

        $session = \App\Models\ImpersonationSession::create([
            'superadmin_user_id' => auth()->id(),
            'organization_id' => $client->id,
            'target_user_id' => $target->id,
            'reason' => $request->string('reason')->toString() ?: 'Support access',
            'ip_address' => $request->ip(),
            'started_at' => now(),
        ]);

        session([
            'impersonator_id' => auth()->id(),
            'impersonation_session_id' => $session->id,
            'impersonator_route' => route('superadmin.clients.show', $client),
        ]);

        auth()->login($target);
        AuditLog::record('superadmin.impersonation_started', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'request_payload' => ['target_user' => $target->email, 'reason' => $session->reason],
        ]);

        return redirect()->route('app.products.home')->with('status', 'Impersonating '.$target->name.' — all actions are audited.');
    }

    public function stopImpersonation(Request $request): RedirectResponse
    {
        $adminId = session('impersonator_id');
        $sessionId = session('impersonation_session_id');
        $returnTo = session('impersonator_route', route('superadmin.dashboard'));

        if (! $adminId) {
            return redirect()->route('app.products.home');
        }

        if ($sessionId) {
            \App\Models\ImpersonationSession::where('id', $sessionId)->update(['ended_at' => now()]);
        }

        AuditLog::record('superadmin.impersonation_ended', ['outcome' => 'success']);
        auth()->loginUsingId($adminId);
        $request->session()->forget(['impersonator_id', 'impersonation_session_id', 'impersonator_route']);
        $request->session()->regenerate();

        return redirect($returnTo)->with('status', 'Returned to superadmin.');
    }

    public function storeUser(Request $request, Organization $client): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'role' => ['required', 'in:owner,admin,ads_manager,finance_approver,recon_ops,analyst,viewer'],
            'password' => ['required', Password::min(10)->mixedCase()->numbers()],
        ]);

        $user = User::withoutGlobalScopes()->create([
            'organization_id' => $client->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        AuditLog::record('superadmin.user_created', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
        ]);

        return back()->with('status', 'User added to client.');
    }

    public function toggleUser(Organization $client, User $user): RedirectResponse
    {
        abort_unless($user->organization_id === $client->id, 404);
        $user->update(['is_active' => ! $user->is_active]);

        AuditLog::record('superadmin.user_toggled', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'request_payload' => ['user' => $user->email, 'active' => $user->is_active],
        ]);

        return back()->with('status', 'User '.($user->is_active ? 'activated' : 'deactivated').'.');
    }

    public function storeWorkspace(Request $request, Organization $client): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'kind' => ['required', 'in:brand,client'],
            'external_code' => ['nullable', 'string', 'max:60'],
        ]);

        $workspace = Workspace::withoutGlobalScopes()->create([
            'organization_id' => $client->id,
            'name' => $data['name'],
            'slug' => Organization::uniqueSlug($data['name']),
            'initials' => strtoupper(substr($data['name'], 0, 2)),
            'is_active' => true,
            'settings' => ['kind' => $data['kind'], 'external_code' => $data['external_code'] ?? null],
        ]);

        AuditLog::record('superadmin.workspace_created', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'auditable_type' => Workspace::class,
            'auditable_id' => $workspace->id,
        ]);

        return back()->with('status', 'Workspace created.');
    }

    public function issueInvoice(Request $request, Organization $client): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:200'],
            'due_at' => ['required', 'date'],
        ]);

        $amount = (float) $data['amount'];
        $tax = round($amount * 0.18, 2);

        $invoice = Invoice::withoutGlobalScopes()->create([
            'organization_id' => $client->id,
            'subscription_id' => $client->activeSubscription()?->id,
            'number' => 'INV-'.now()->format('Ym').'-'.strtoupper(substr(md5(microtime()), 0, 5)),
            'status' => 'open',
            'currency' => 'INR',
            'subtotal' => $amount,
            'tax' => $tax,
            'total' => $amount + $tax,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'due_at' => $data['due_at'],
            'line_items' => [['description' => $data['description'], 'amount' => $amount]],
        ]);

        AuditLog::record('superadmin.invoice_issued', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'auditable_type' => Invoice::class,
            'auditable_id' => $invoice->id,
            'request_payload' => ['total' => $invoice->total],
        ]);

        return back()->with('status', 'Invoice '.$invoice->number.' issued (₹'.number_format($invoice->total).').');
    }

    public function markInvoicePaid(Organization $client, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->organization_id === $client->id, 404);
        $invoice->update(['status' => 'paid', 'paid_at' => now(), 'payment_method' => $invoice->payment_method ?: 'bank_transfer']);

        AuditLog::record('superadmin.invoice_paid', [
            'outcome' => 'success',
            'organization_id' => $client->id,
            'auditable_type' => Invoice::class,
            'auditable_id' => $invoice->id,
        ]);

        return back()->with('status', 'Invoice marked paid.');
    }

    public function destroy(Organization $client): RedirectResponse
    {
        $name = $client->name;
        $client->update(['status' => 'cancelled']);
        $client->delete();

        AuditLog::record('superadmin.client_deleted', [
            'outcome' => 'success',
            'auditable_type' => Organization::class,
            'auditable_id' => $client->id,
        ]);

        return redirect()->route('superadmin.clients.index')->with('status', 'Client "'.$name.'" deleted (soft-deleted, recoverable).');
    }
}
