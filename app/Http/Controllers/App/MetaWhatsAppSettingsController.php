<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MetaWhatsAppConnection;
use App\Services\Meta\MetaWhatsAppClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class MetaWhatsAppSettingsController extends Controller
{
    public function save(Request $request): RedirectResponse
    {
        // Remove the secret before validation can flash submitted values to the session.
        $submittedToken = trim((string) $request->input('access_token', ''));
        $request->request->remove('access_token');

        $data = $request->validate([
            'waba_id' => ['required', 'string', 'max:64', 'regex:/^[0-9]+$/'],
            'phone_number_id' => ['required', 'string', 'max:64', 'regex:/^[0-9]+$/'],
            'template_name' => ['required', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_]+$/'],
            'template_language' => ['required', 'string', 'max:24', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'recipient_user_ids' => ['required', 'array', 'min:1'],
            'recipient_user_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        if ($submittedToken !== '' && (strlen($submittedToken) < 20 || strlen($submittedToken) > 5000)) {
            return back()->withErrors(['access_token' => 'Enter a valid Meta system-user access token.']);
        }

        $organization = app('currentOrganization');
        $connection = MetaWhatsAppConnection::where('organization_id', $organization->id)->first();
        $accessToken = $submittedToken !== '' ? $submittedToken : $connection?->access_token;
        if (! $accessToken) {
            return back()->withErrors(['access_token' => 'Enter the Meta system-user access token for this WhatsApp Business Account.']);
        }

        $recipientIds = collect($data['recipient_user_ids'])->map(fn ($id) => (int) $id)->unique()->values();
        $recipients = $organization->users()
            ->where('is_active', true)
            ->whereIn('id', $recipientIds)
            ->get(['id', 'name', 'phone']);
        if ($recipients->count() !== $recipientIds->count()) {
            return back()->withErrors(['recipient_user_ids' => 'Choose active team members from this organization only.']);
        }

        foreach ($recipients as $recipient) {
            $digits = preg_replace('/\D+/', '', (string) $recipient->phone);
            if (! $digits || strlen($digits) < 8 || strlen($digits) > 15 || str_starts_with($digits, '0')) {
                return back()->withErrors(['recipient_user_ids' => $recipient->name.' needs a phone number with country code in Team settings.']);
            }
        }

        $otherConnection = MetaWhatsAppConnection::withoutGlobalScopes()->where('phone_number_id', $data['phone_number_id'])
            ->where('organization_id', '!=', $organization->id)
            ->exists();
        if ($otherConnection) {
            return back()->withErrors(['phone_number_id' => 'This Meta phone number is already connected to another organization.']);
        }

        try {
            $client = new MetaWhatsAppClient($accessToken);
            $sender = $client->validatePhoneNumber($data['waba_id'], $data['phone_number_id']);
            $client->validateDailyTemplate($data['waba_id'], $data['template_name'], $data['template_language']);
            $client->subscribeToMessages($data['waba_id']);
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['access_token' => $e->getMessage()]);
        }

        $connection = DB::transaction(function () use ($organization, $connection, $accessToken, $data, $recipientIds, $sender) {
            $connection ??= new MetaWhatsAppConnection();
            $connection->forceFill([
                'organization_id' => $organization->id,
                'access_token' => $accessToken,
                'waba_id' => $data['waba_id'],
                'phone_number_id' => $data['phone_number_id'],
                'display_phone_number' => $sender['display_phone_number'] ?? null,
                'template_name' => $data['template_name'],
                'template_language' => $data['template_language'],
                'recipient_user_ids' => $recipientIds->all(),
                'is_enabled' => true,
            ])->save();

            return $connection;
        });

        AuditLog::record('meta_whatsapp.connected', [
            'outcome' => 'success',
            'organization_id' => $organization->id,
            'auditable_type' => MetaWhatsAppConnection::class,
            'auditable_id' => $connection->id,
            'request_payload' => [
                'waba_id' => $data['waba_id'],
                'phone_number_id' => $data['phone_number_id'],
                'template_name' => $data['template_name'],
                'recipient_count' => $recipientIds->count(),
            ],
        ]);

        return back()->with('status', 'Meta WhatsApp Cloud API connected. Daily summaries are scheduled for 8:00 AM in the organization timezone.');
    }

    public function disconnect(): RedirectResponse
    {
        $connection = MetaWhatsAppConnection::where('organization_id', app('currentOrganization')->id)->first();
        if ($connection) {
            $connection->delete();
        }

        AuditLog::record('meta_whatsapp.disconnected', ['outcome' => 'success']);
        return back()->with('status', 'Meta WhatsApp disconnected and its saved access token removed.');
    }
}
