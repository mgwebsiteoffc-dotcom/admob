<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(): View
    {
        return view('app.team.index', [
            'members' => User::all()->sortBy(fn ($u) => array_search($u->role, array_keys($this->roles())) ?: 99)->values(),
            'roles' => $this->roles(),
            'assignableRoles' => $this->assignableRoles(auth()->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $org = app('currentOrganization');

        if ($org->seatLimitReached()) {
            return back()->withErrors(['seat' => 'Seat limit reached for your plan. Upgrade to add more teammates.']);
        }

        $assignableRoles = $this->assignableRoles($request->user());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'role' => ['required', 'in:'.implode(',', array_keys($assignableRoles))],
            'password' => ['required', Password::min(10)->mixedCase()->numbers()],
        ]);

        $user = User::create([
            'organization_id' => $org->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        AuditLog::record('team.member_added', [
            'outcome' => 'success',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'request_payload' => ['role' => $user->role],
        ]);

        return back()->with('status', $user->name.' added to your team as '.str_replace('_', ' ', $user->role).'.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->organization_id !== app('currentOrganization')->id, 404);
        abort_if($user->role === 'owner', 403, 'Owner access cannot be changed here.');
        abort_if($user->role === 'admin' && $request->user()->role !== 'owner', 403, 'Only the workspace owner can modify an admin.');

        $assignableRoles = $this->assignableRoles($request->user());
        $data = $request->validate([
            'role' => ['required', 'in:'.implode(',', array_keys($assignableRoles))],
            'is_active' => ['required', 'boolean'],
        ]);

        $before = ['role' => $user->role, 'is_active' => $user->is_active];
        $user->update($data);

        AuditLog::record('team.member_updated', [
            'outcome' => 'success',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'request_payload' => ['before' => $before, 'after' => $data],
        ]);

        return back()->with('status', 'Member updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->organization_id !== app('currentOrganization')->id, 404);
        abort_if($user->role === 'owner', 403, 'The owner cannot be removed.');
        abort_if($user->role === 'admin' && auth()->user()->role !== 'owner', 403, 'Only the workspace owner can remove an admin.');
        abort_if($user->id === auth()->id(), 403, 'You cannot remove yourself.');

        $user->delete();
        AuditLog::record('team.member_removed', ['outcome' => 'success', 'auditable_type' => User::class, 'auditable_id' => $user->id]);
        return back()->with('status', 'Member removed.');
    }

    private function assignableRoles(User $actor): array
    {
        $roles = $this->roles();
        unset($roles['owner']);
        if ($actor->role !== 'owner') {
            unset($roles['admin']);
        }
        return $roles;
    }

    private function roles(): array
    {
        return [
            'owner' => 'Owner',
            'admin' => 'Admin',
            'ads_manager' => 'Ads manager',
            'finance_approver' => 'Finance approver',
            'recon_ops' => 'Recon ops',
            'analyst' => 'Analyst',
            'viewer' => 'Viewer',
        ];
    }
}
