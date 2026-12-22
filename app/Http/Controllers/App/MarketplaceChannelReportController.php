<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MarketplaceChannelDailyMetric;
use App\Models\PlatformConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarketplaceChannelReportController extends Controller
{
    private const MAX_ROWS = 50000;

    public static function supportedPlatforms(): array
    {
        return collect(config('qcomos.platforms', []))
            ->filter(fn (array $platform, string $key) => $key === 'blinkit'
                || in_array($platform['driver'] ?? '', ['report_ingest', 'shopify_api'], true))
            ->keys()->all();
    }

    public function index(Request $request): View
    {
        $platforms = self::supportedPlatforms();
        $data = $request->validate([
            'platform' => ['nullable', 'string', 'in:all,'.implode(',', $platforms)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $query = MarketplaceChannelDailyMetric::query();
        if (! empty($data['platform']) && $data['platform'] !== 'all') $query->where('platform', $data['platform']);
        if (! empty($data['from'])) $query->whereDate('report_date', '>=', $data['from']);
        if (! empty($data['to'])) $query->whereDate('report_date', '<=', $data['to']);

        $summary = (clone $query)->selectRaw('platform, COUNT(*) AS row_count, COALESCE(SUM(units_sold), 0) AS units_sold, COALESCE(SUM(sales_value), 0) AS sales_value, COALESCE(SUM(ad_spend), 0) AS ad_spend, COALESCE(SUM(orders), 0) AS orders, COALESCE(SUM(available_qty), 0) AS available_qty')
            ->groupBy('platform')->orderBy('platform')->get();

        return view('app.sales.channels', [
            'records' => $query->with('workspace')->orderByDesc('report_date')->orderBy('platform')->orderBy('product_name')->paginate(100)->withQueryString(),
            'summary' => $summary,
            'platforms' => config('qcomos.platforms'),
            'supportedPlatforms' => $platforms,
            'connections' => PlatformConnection::query()->whereIn('platform', $platforms)->where('status', 'connected')->with('workspace')->get(),
            'filters' => ['platform' => $data['platform'] ?? 'all', 'from' => $data['from'] ?? '', 'to' => $data['to'] ?? ''],
            'rowCount' => (clone $query)->count(),
        ]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['report_date', 'sku_code', 'product_name', 'city_name', 'units_sold', 'sales_value', 'ad_spend', 'orders', 'available_qty']);
            fputcsv($output, [now()->toDateString(), 'SKU-1001', 'Example product', 'Ghaziabad', '12', '2400.00', '125.00', '10', '35']);
            fclose($output);
        }, 'marketplace-channel-report-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        $supported = self::supportedPlatforms();
        $data = $request->validate([
            'connection_id' => ['required', 'integer'], 
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
            'mode' => ['required', 'in:dates,append'],
        ]);
        abort_unless($request->user()->can('manage-tenant'), 403);

        $organizationId = (int) app('currentOrganization')->id;
        $connection = PlatformConnection::query()->whereKey($data['connection_id'])->where('status', 'connected')->firstOrFail();
        abort_unless(in_array($connection->platform, $supported, true), 422);
        $workspace = $connection->workspace;
        abort_unless($workspace && (int) $workspace->organization_id === $organizationId, 404);
        $platform = $connection->platform;

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) return back()->withErrors(['file' => 'We could not read the report. Save it as CSV and try again.']);
        $headerRow = fgetcsv($handle);
        if (! is_array($headerRow) || $headerRow === []) {
            fclose($handle);
            return back()->withErrors(['file' => 'This report is empty.']);
        }

        $aliases = [
            'date' => 'report_date', 'sale_date' => 'report_date', 'order_date' => 'report_date', 'day' => 'report_date',
            'sku' => 'sku_code', 'sku_id' => 'sku_code', 'product_id' => 'sku_code', 'item_code' => 'sku_code',
            'item' => 'product_name', 'item_name' => 'product_name', 'product' => 'product_name', 'product_title' => 'product_name',
            'city' => 'city_name', 'location' => 'city_name',
            'qty' => 'units_sold', 'quantity' => 'units_sold', 'qty_sold' => 'units_sold', 'units' => 'units_sold', 'units_ordered' => 'units_sold',
            'gmv' => 'sales_value', 'revenue' => 'sales_value', 'sales' => 'sales_value', 'gross_sales' => 'sales_value', 'mrp' => 'sales_value', 'value' => 'sales_value',
            'spend' => 'ad_spend', 'advertising_spend' => 'ad_spend', 'ad_cost' => 'ad_spend',
            'order_count' => 'orders', 'orders_count' => 'orders',
            'stock' => 'available_qty', 'inventory' => 'available_qty', 'available_units' => 'available_qty', 'closing_stock' => 'available_qty',
        ];
        $headers = array_map(function ($value) use ($aliases): string {
            $name = strtolower(trim((string) $value, "\xEF\xBB\xBF \t\n\r\0\x0B"));
            $name = preg_replace('/[^a-z0-9]+/', '_', $name) ?? '';
            return $aliases[$name] ?? $name;
        }, $headerRow);
        if (count($headers) !== count(array_unique($headers))) {
            fclose($handle);
            return back()->withErrors(['file' => 'This report has duplicate or conflicting column names.']);
        }
        if (! in_array('report_date', $headers, true) || (! in_array('product_name', $headers, true) && ! in_array('sku_code', $headers, true))) {
            fclose($handle);
            return back()->withErrors(['file' => 'Include a report date and at least one product identifier (product name or SKU).']);
        }
        $metricColumns = ['units_sold', 'sales_value', 'ad_spend', 'orders', 'available_qty'];
        if (count(array_intersect($metricColumns, $headers)) === 0) {
            fclose($handle);
            return back()->withErrors(['file' => 'Include at least one metric column: units_sold, sales_value, ad_spend, orders or available_qty.']);
        }

        $rows = [];
        $dates = [];
        $rowNumber = 1;
        $sourceFile = mb_substr(basename($request->file('file')->getClientOriginalName()), 0, 180);
        while (($line = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (count(array_filter($line, fn ($value) => trim((string) $value) !== '')) === 0) continue;
            if (count($line) !== count($headers)) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has missing or extra columns."]);
            }
            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                return back()->withErrors(['file' => 'This report exceeds 50,000 rows. Split it into smaller files.']);
            }
            $row = array_combine($headers, $line);
            $date = $this->parseDate((string) ($row['report_date'] ?? ''));
            if (! $date) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has an invalid date. Use YYYY-MM-DD or M/D/YYYY."]);
            }
            $sku = trim((string) ($row['sku_code'] ?? ''));
            $product = trim((string) ($row['product_name'] ?? ''));
            $city = trim((string) ($row['city_name'] ?? ''));
            if ($sku === '' && $product === '') {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} needs a product name or SKU."]);
            }
            if (mb_strlen($sku) > 120 || mb_strlen($product) > 190 || mb_strlen($city) > 120) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has an identifier, product or city longer than the supported limit."]);
            }
            $metrics = [];
            foreach ($metricColumns as $column) {
                $raw = trim((string) ($row[$column] ?? ''));
                $metrics[$column] = $raw === '' ? null : $this->parseNumber($raw);
                if ($raw !== '' && $metrics[$column] === null) {
                    fclose($handle);
                    return back()->withErrors(['file' => "Row {$rowNumber} has a non-numeric {$column} value."]);
                }
                if ($metrics[$column] !== null && abs($metrics[$column]) > 999999999999) {
                    fclose($handle);
                    return back()->withErrors(['file' => "Row {$rowNumber} has a {$column} value outside the supported range."]);
                }
            }
            if (count(array_filter($metrics, fn ($value) => $value !== null)) === 0) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} does not include any metric values."]);
            }
            foreach (['ad_spend', 'orders', 'available_qty'] as $nonNegative) {
                if ($metrics[$nonNegative] !== null && $metrics[$nonNegative] < 0) {
                    fclose($handle);
                    return back()->withErrors(['file' => "Row {$rowNumber} has a negative {$nonNegative} value."]);
                }
            }
            if ($metrics['orders'] !== null && floor($metrics['orders']) !== $metrics['orders']) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} must use a whole-number orders count."]);
            }

            $rows[] = [
                'organization_id' => $organizationId,
                'workspace_id' => $workspace->id,
                'platform_connection_id' => $connection->id,
                'platform' => $platform,
                'report_date' => $date,
                'sku_code' => $sku !== '' ? $sku : null,
                'product_name' => $product !== '' ? $product : null,
                'city_name' => $city !== '' ? $city : null,
                'units_sold' => $metrics['units_sold'],
                'sales_value' => $metrics['sales_value'],
                'ad_spend' => $metrics['ad_spend'],
                'orders' => $metrics['orders'] !== null ? (int) $metrics['orders'] : null,
                'available_qty' => $metrics['available_qty'],
                'source_file' => $sourceFile,
                'created_at' => now(), 'updated_at' => now(),
            ];
            $dates[$date] = true;
        }
        fclose($handle);
        if ($rows === []) return back()->withErrors(['file' => 'No valid marketplace report rows were found.']);

        DB::transaction(function () use ($data, $organizationId, $workspace, $platform, $rows, $dates) {
            if ($data['mode'] === 'dates') {
                MarketplaceChannelDailyMetric::withoutGlobalScopes()
                    ->where('organization_id', $organizationId)
                    ->where('workspace_id', $workspace->id)
                    ->where('platform', $platform)
                    ->whereIn('report_date', array_keys($dates))
                    ->delete();
            }
            foreach (array_chunk($rows, 1000) as $chunk) MarketplaceChannelDailyMetric::withoutGlobalScopes()->insert($chunk);
        });

        $connection->forceFill(['last_synced_at' => now(), 'last_error' => null, 'status' => 'connected'])->save();
        AuditLog::record('marketplace.report_imported', [
            'outcome' => 'success', 'auditable_type' => PlatformConnection::class, 'auditable_id' => $connection->id,
            'response_summary' => ['platform' => $platform, 'workspace_id' => $workspace->id, 'rows' => count($rows), 'dates' => count($dates), 'mode' => $data['mode']],
        ]);

        return redirect()->route('app.sales.channels', ['platform' => $platform])
            ->with('status', number_format(count($rows)).' '.$this->platformLabel($platform).' report rows imported.');
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m)) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m)) {
            [$year, $month, $day] = [(int) $m[3], (int) $m[1], (int) $m[2]];
            if ($month > 12 && $day <= 12) [$month, $day] = [$day, $month];
        } else {
            return null;
        }
        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }

    private function parseNumber(string $value): ?float
    {
        $value = trim(str_replace([',', '₹', '$', ' '], '', $value));
        if ($value === '' || ! is_numeric($value)) return null;
        $number = (float) $value;
        return is_finite($number) ? $number : null;
    }

    private function platformLabel(string $platform): string
    {
        return config('qcomos.platforms.'.$platform.'.name', ucfirst($platform));
    }
}
