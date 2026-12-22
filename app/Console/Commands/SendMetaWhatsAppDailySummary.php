<?php

namespace App\Console\Commands;

use App\Models\InventorySnapshot;
use App\Models\MetaWhatsAppConnection;
use App\Models\MetaWhatsAppDailyDelivery;
use App\Models\Organization;
use App\Models\SalesRecord;
use App\Models\User;
use App\Services\Meta\MetaWhatsAppClient;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class SendMetaWhatsAppDailySummary extends Command
{
    protected $signature = 'qcomos:send-meta-whatsapp-daily-summary';

    protected $description = 'Send tenant daily summaries through the official Meta WhatsApp Cloud API.';

    public function handle(): int
    {
        $sent = 0;
        $failed = 0;

        MetaWhatsAppConnection::withoutGlobalScopes()->where('is_enabled', true)->orderBy('id')->chunkById(100, function ($connections) use (&$sent, &$failed) {
            foreach ($connections as $connection) {
                $organization = Organization::withoutGlobalScopes()->find($connection->organization_id);
                if (! $organization || $organization->isSuspended()) {
                    continue;
                }

                try {
                    $localNow = CarbonImmutable::now($organization->timezone ?: 'UTC');
                } catch (Throwable) {
                    $localNow = CarbonImmutable::now('UTC');
                }
                if ($localNow->hour < 8) {
                    continue;
                }

                $reportDate = $localNow->subDay()->toDateString();
                if ($connection->last_report_date?->toDateString() === $reportDate) {
                    continue;
                }

                $recipientIds = collect($connection->recipient_user_ids ?? [])->map(fn ($id) => (int) $id)->unique();
                if ($recipientIds->isEmpty()) {
                    continue;
                }

                $bodyParams = $this->summaryParams((int) $organization->id, $reportDate);
                foreach ($recipientIds as $userId) {
                    $delivery = MetaWhatsAppDailyDelivery::withoutGlobalScopes()->firstOrCreate([
                        'meta_whatsapp_connection_id' => $connection->id,
                        'user_id' => $userId,
                        'report_date' => $reportDate,
                    ], [
                        'organization_id' => $organization->id,
                        'status' => 'pending',
                    ]);

                    if ($delivery->status === 'sent') {
                        continue;
                    }

                    $recipient = User::withoutGlobalScopes()
                        ->where('organization_id', $organization->id)
                        ->where('is_active', true)
                        ->find($userId);
                    $digits = preg_replace('/\D+/', '', (string) ($recipient?->phone ?? ''));
                    if (! $recipient || strlen($digits) < 8 || strlen($digits) > 15 || str_starts_with($digits, '0')) {
                        $delivery->forceFill(['status' => 'failed', 'last_error' => 'Recipient is inactive or has no valid phone with country code.'])->save();
                        $failed++;
                        continue;
                    }

                    try {
                        $response = (new MetaWhatsAppClient($connection->access_token))->sendTemplate(
                            $connection->phone_number_id,
                            $digits,
                            $connection->template_name,
                            $connection->template_language,
                            $bodyParams,
                        );
                        $delivery->forceFill([
                            'status' => 'sent',
                            'provider_message_id' => data_get($response, 'messages.0.id'),
                            'last_error' => null,
                            'sent_at' => now(),
                        ])->save();
                        $sent++;
                    } catch (Throwable $e) {
                        report($e);
                        $delivery->forceFill([
                            'status' => 'failed',
                            'last_error' => mb_substr($e->getMessage(), 0, 1000),
                        ])->save();
                        $failed++;
                    }
                }

                $allSent = MetaWhatsAppDailyDelivery::withoutGlobalScopes()->where('meta_whatsapp_connection_id', $connection->id)
                    ->where('report_date', $reportDate)
                    ->whereIn('user_id', $recipientIds->all())
                    ->where('status', '!=', 'sent')
                    ->doesntExist();
                if ($allSent) {
                    $connection->forceFill(['last_report_date' => $reportDate])->save();
                }
            }
        });

        $this->info("Meta WhatsApp daily summary complete. Sent: {$sent}; failed: {$failed}.");
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function summaryParams(int $organizationId, string $reportDate): array
    {
        $sales = SalesRecord::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->whereDate('sale_date', $reportDate);
        $salesRows = (clone $sales)->count();
        $salesValue = (float) (clone $sales)->sum('sales_value');
        $units = (float) (clone $sales)->sum('qty_sold');
        $cities = (clone $sales)->distinct()->count('city_name');

        $inventoryDate = InventorySnapshot::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->max('snapshot_date');
        $inventoryUnits = $inventoryDate
            ? (float) InventorySnapshot::withoutGlobalScopes()
                ->where('organization_id', $organizationId)
                ->whereDate('snapshot_date', $inventoryDate)
                ->sum('available_qty')
            : null;

        return [
            CarbonImmutable::parse($reportDate)->format('d M Y'),
            '₹'.number_format($salesValue, 2).' across '.$salesRows.' records',
            $this->formatQuantity($units).' units sold across '.$cities.' cities',
            $inventoryDate
                ? $inventoryDate.': '.$this->formatQuantity($inventoryUnits).' units'
                : 'No saved inventory snapshot is available',
        ];
    }

    private function formatQuantity(?float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity ?? 0, 3, '.', ','), '0'), '.');
    }
}
