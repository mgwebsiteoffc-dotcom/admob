<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\RazorpayGatewaySetting;
use Throwable;

class VerifyDeployment extends Command
{
    protected $signature = 'qcomos:deploy-check';

    protected $description = 'Check database migrations, required tables, encryption, and integration configuration.';

    public function handle(): int
    {
        $failed = false;

        try {
            DB::connection()->getPdo();
            $this->info('Database connection: OK');
        } catch (Throwable) {
            $this->error('Database connection: FAILED. Check database configuration and Laravel logs.');
            return self::FAILURE;
        }

        if (! Schema::hasTable('migrations')) {
            $this->error('Migration repository: missing. Run php artisan migrate first.');
            return self::FAILURE;
        }

        $applied = DB::table('migrations')->pluck('migration')->all();
        $migrationFiles = glob(database_path('migrations/*.php')) ?: [];
        $available = array_map(fn (string $path) => basename($path, '.php'), $migrationFiles);
        $pending = array_values(array_diff($available, $applied));
        if ($pending !== []) {
            $failed = true;
            $this->error('Pending migrations ('.count($pending).'): '.implode(', ', $pending));
        } else {
            $this->info('Migrations: all '.count($available).' migration files are applied.');
        }

        $requiredTables = [
            'organizations', 'workspaces', 'users', 'platform_connections', 'catalog_products', 'sales_records', 'inventory_snapshots',
            'meta_whatsapp_connections', 'meta_whatsapp_daily_deliveries', 'meta_whatsapp_inbound_events',
            'whatsapp_automation_workflows', 'whatsapp_automation_runs', 'razorpay_gateway_settings',
            'razorpay_payment_orders', 'razorpay_payment_events', 'marketplace_channel_daily_metrics', 'qcomos_ai_settings',
        ];
        $missingTables = array_values(array_filter($requiredTables, fn (string $table) => ! Schema::hasTable($table)));
        if ($missingTables !== []) {
            $failed = true;
            $this->error('Required tables missing: '.implode(', ', $missingTables));
        } else {
            $this->info('Required application tables: OK');
        }

        if (! filled(config('app.key'))) {
            $failed = true;
            $this->error('Application encryption key: missing. Configure APP_KEY before using encrypted integration credentials.');
        } else {
            $this->info('Application encryption key: configured (value hidden).');
        }

        if (! $this->validBlinkitSandboxUrl((string) config('qcomos.blinkit.sandbox_base', ''))) {
            $failed = true;
            $this->error('Blinkit sandbox URL must use HTTPS and end with /adservice/api/v1.');
        } else {
            $this->info('Blinkit sandbox endpoint configuration: OK.');
        }

        if (! filled(config('services.meta.whatsapp_app_secret')) || ! filled(config('services.meta.whatsapp_verify_token'))) {
            $this->warn('Meta WhatsApp webhook secrets are not fully configured; signed inbound webhook verification will not work.');
        } else {
            $this->info('Meta webhook verification configuration: present.');
        }

        $gateway = RazorpayGatewaySetting::query()->first();
        if (! $gateway || ! $gateway->is_enabled) {
            $this->warn('Razorpay checkout is disabled or not configured.');
        } else {
            try {
                $keySecretConfigured = filled($gateway->key_secret);
                $webhookSecretConfigured = filled($gateway->webhook_secret);
                if (! $keySecretConfigured) {
                    $failed = true;
                    $this->error('Razorpay key secret is missing or cannot be decrypted.');
                } else {
                    $this->info('Razorpay checkout configuration: enabled (credentials hidden).');
                }
                if (empty($gateway->subscription_plan_ids)) {
                    $this->warn('Razorpay recurring plan mappings are empty; paid checkout will use one-time payments, not automatic renewal.');
                } else {
                    $this->info('Razorpay recurring plan mappings: '.count($gateway->subscription_plan_ids).' configured (IDs hidden).');
                    if (! $webhookSecretConfigured) $this->warn('Recurring subscription confirmation is unavailable until a Razorpay webhook signing secret is configured.');
                }
            } catch (Throwable) {
                $failed = true;
                $this->error('Razorpay credentials could not be decrypted. Verify APP_KEY continuity; credential values remain hidden.');
            }
        }

        if ($failed) {
            $this->error('Deployment check failed. Resolve the items above before enabling integrations.');
            return self::FAILURE;
        }

        $this->info('Deployment check passed.');
        return self::SUCCESS;
    }

    private function validBlinkitSandboxUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts)) return false;
        $host = strtolower((string) ($parts['host'] ?? ''));
        $hostAllowed = $host === 'sandbox-brands.blinkit.dev'
            || $host === 'blinkit.com'
            || str_ends_with($host, '.blinkit.com');

        return strtolower($parts['scheme'] ?? '') === 'https'
            && $hostAllowed
            && rtrim($parts['path'] ?? '', '/') === '/adservice/api/v1'
            && empty($parts['user'])
            && empty($parts['pass'])
            && empty($parts['query'])
            && empty($parts['fragment'])
            && (! isset($parts['port']) || $parts['port'] === 443);
    }
}
