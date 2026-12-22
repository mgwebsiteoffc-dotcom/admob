<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\InventorySnapshot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryController extends Controller
{
    private const MAX_ROWS = 50000;

    public function index(Request $request): View
    {
        $snapshotDates = InventorySnapshot::query()
            ->select('snapshot_date')
            ->distinct()
            ->orderByDesc('snapshot_date')
            ->pluck('snapshot_date');

        $selectedDate = $request->query('snapshot_date');
        if (! $selectedDate && $snapshotDates->isNotEmpty()) {
            $selectedDate = (string) $snapshotDates->first();
        }

        $query = InventorySnapshot::query();
        if ($selectedDate && $selectedDate !== 'all') {
            $query->whereDate('snapshot_date', $selectedDate);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('product_name', 'like', '%'.$search.'%')
                    ->orWhere('sku_code', 'like', '%'.$search.'%')
                    ->orWhere('city_name', 'like', '%'.$search.'%');
            });
        }

        return view('app.sales.inventory', [
            'records' => $query->orderBy('city_name')->orderBy('product_name')->paginate(100)->withQueryString(),
            'snapshotDates' => $snapshotDates,
            'selectedDate' => $selectedDate,
            'search' => $search,
            'rowCount' => (clone $query)->count(),
        ]);
    }

    public function backup(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['sku_code', 'product_name', 'city_name', 'available_qty', 'snapshot_date']);

            foreach (InventorySnapshot::query()->orderBy('snapshot_date')->orderBy('city_name')->orderBy('sku_code')->cursor() as $record) {
                fputcsv($output, [
                    $record->sku_code,
                    $record->product_name,
                    $record->city_name,
                    $record->available_qty,
                    $record->snapshot_date->format('Y-m-d'),
                ]);
            }

            fclose($output);
        }, 'inventory-backup-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['sku_code', 'product_name', 'city_name', 'available_qty', 'snapshot_date']);
            fputcsv($output, ['SKU-1001', 'Example product', 'Ghaziabad', '42', now()->toDateString()]);
            fclose($output);
        }, 'inventory-snapshot-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
            'mode' => ['required', 'in:dates,append'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->withErrors(['file' => 'We could not read this inventory file. Save it as CSV and try again.']);
        }

        $headerRow = fgetcsv($handle);
        if (! is_array($headerRow) || $headerRow === []) {
            fclose($handle);
            return back()->withErrors(['file' => 'This inventory file appears to be empty.']);
        }

        $aliases = [
            'sku' => 'sku_code', 'sku_id' => 'sku_code', 'product_id' => 'sku_code',
            'product' => 'product_name', 'item_name' => 'product_name', 'item' => 'product_name',
            'city' => 'city_name', 'quantity' => 'available_qty', 'qty' => 'available_qty',
            'available_units' => 'available_qty', 'inventory' => 'available_qty',
            'date' => 'snapshot_date', 'date_snapshot' => 'snapshot_date',
        ];
        $headers = array_map(function ($value) use ($aliases) {
            $name = strtolower(trim((string) $value, "\xEF\xBB\xBF \t\n\r\0\x0B"));
            $name = preg_replace('/[^a-z0-9]+/', '_', $name);
            return $aliases[$name] ?? $name;
        }, $headerRow);

        if (count($headers) !== count(array_unique($headers))) {
            fclose($handle);
            return back()->withErrors(['file' => 'This file contains duplicate column names. Use the inventory template.']);
        }

        $required = ['sku_code', 'product_name', 'city_name', 'available_qty', 'snapshot_date'];
        if ($missing = array_diff($required, $headers)) {
            fclose($handle);
            return back()->withErrors(['file' => 'Required columns: sku_code, product_name, city_name, available_qty, snapshot_date.']);
        }

        $organizationId = app('currentOrganization')->id;
        $fileName = substr($request->file('file')->getClientOriginalName(), 0, 180);
        $rows = [];
        $dates = [];
        $seen = [];
        $rowNumber = 1;

        while (($line = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (count(array_filter($line, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }
            if (count($line) !== count($headers)) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has missing or extra columns."]);
            }
            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                return back()->withErrors(['file' => 'This upload exceeds 50,000 rows. Split it into smaller files.']);
            }

            $row = array_combine($headers, $line);
            $snapshotDate = $this->parseDate((string) ($row['snapshot_date'] ?? ''));
            $quantity = $this->parseQuantity($row['available_qty'] ?? '');
            $sku = trim((string) ($row['sku_code'] ?? ''));
            $product = trim((string) ($row['product_name'] ?? ''));
            $city = trim((string) ($row['city_name'] ?? ''));

            if (! $snapshotDate) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has an invalid snapshot date. Use YYYY-MM-DD or M/D/YYYY."]);
            }
            if ($quantity === null) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has an invalid available quantity. Use a number greater than or equal to zero."]);
            }
            if ($sku === '' || $product === '' || $city === '') {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} needs SKU, product name and city."]);
            }
            if (mb_strlen($sku) > 120 || mb_strlen($product) > 190 || mb_strlen($city) > 120) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has a SKU, product name or city longer than the supported limit."]);
            }

            $key = $snapshotDate.'|'.mb_strtolower($sku).'|'.mb_strtolower($city);
            if (isset($seen[$key])) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} duplicates the same SKU, city and snapshot date in this file."]);
            }
            $seen[$key] = true;
            $dates[$snapshotDate] = true;
            $rows[] = [
                'organization_id' => $organizationId,
                'snapshot_date' => $snapshotDate,
                'sku_code' => mb_substr($sku, 0, 120),
                'product_name' => mb_substr($product, 0, 190),
                'city_name' => mb_substr($city, 0, 120),
                'available_qty' => $quantity,
                'source_file' => $fileName,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        fclose($handle);

        if ($rows === []) {
            return back()->withErrors(['file' => 'No valid inventory rows were found.']);
        }

        DB::transaction(function () use ($data, $organizationId, $rows, $dates) {
            if ($data['mode'] === 'dates') {
                InventorySnapshot::withoutGlobalScopes()
                    ->where('organization_id', $organizationId)
                    ->whereIn('snapshot_date', array_keys($dates))
                    ->delete();
            }

            foreach (array_chunk($rows, 1000) as $chunk) {
                InventorySnapshot::withoutGlobalScopes()->insert($chunk);
            }
        });

        AuditLog::record('inventory.snapshot_imported', [
            'outcome' => 'success',
            'response_summary' => ['rows' => count($rows), 'snapshot_dates' => count($dates), 'mode' => $data['mode']],
        ]);

        return redirect()->route('app.sales.inventory')
            ->with('status', number_format(count($rows)).' inventory rows saved to this organization.');
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $parts)) {
            $year = (int) $parts[1];
            $month = (int) $parts[2];
            $day = (int) $parts[3];
        } elseif (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $parts)) {
            $year = (int) $parts[3];
            $month = (int) $parts[1];
            $day = (int) $parts[2];
        } else {
            return null;
        }

        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }

    private function parseQuantity(mixed $value): ?float
    {
        $value = trim(str_replace([',', ' '], '', (string) $value));
        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        $quantity = (float) $value;
        return is_finite($quantity) && $quantity >= 0 && $quantity < 1_000_000_000_000 ? $quantity : null;
    }
}
