<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SalesRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesDashboardController extends Controller
{
    private const MAX_ROWS = 50000;

    public function index(): View
    {
        $records = SalesRecord::query()
            ->orderBy('sale_date')
            ->get(['id', 'sale_date', 'item_name', 'city_name', 'category', 'qty_sold', 'sales_value'])
            ->map(fn (SalesRecord $record) => [
                'id' => (int) $record->id,
                'date' => $record->sale_date->format('Y-m-d'),
                'item' => $record->item_name,
                'city' => $record->city_name,
                'category' => $record->category ?? 'Uncategorised',
                'qty' => (float) $record->qty_sold,
                'value' => (float) $record->sales_value,
            ])
            ->all();

        return view('app.sales.dashboard', [
            'records' => $records,
            'recordCount' => count($records),
        ]);
    }

    public function backup(): StreamedResponse
    {
        $filename = 'salespilot-backup-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['item_name', 'city_name', 'category', 'date', 'qty_sold', 'mrp']);

            foreach (SalesRecord::query()->orderBy('sale_date')->orderBy('id')->cursor() as $record) {
                fputcsv($output, [
                    $record->item_name,
                    $record->city_name,
                    $record->category,
                    $record->sale_date->format('Y-m-d'),
                    $record->qty_sold,
                    $record->sales_value,
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['item_name', 'city_name', 'category', 'date', 'qty_sold', 'mrp']);
            fputcsv($output, ['Example product', 'Mumbai', 'Snacks', '12/01/2026', '24', '4800.00']);
            fclose($output);
        }, 'salespilot-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
            'mode' => ['required', 'in:dates,append,replace'],
        ]);

        if ($data['mode'] === 'replace' && ! $request->user()->can('manage-tenant')) {
            abort(403, 'Only an organization owner or admin can replace all saved sales records.');
        }

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->withErrors(['file' => 'We could not read that file. Please try saving it as CSV and upload again.']);
        }

        $headerRow = fgetcsv($handle);
        if (! is_array($headerRow) || $headerRow === []) {
            fclose($handle);
            return back()->withErrors(['file' => 'This file appears to be empty.']);
        }

        $aliases = [
            'item' => 'item_name', 'product' => 'item_name', 'product_name' => 'item_name',
            'city' => 'city_name', 'category_name' => 'category', 'sale_date' => 'date',
            'quantity' => 'qty_sold', 'qty' => 'qty_sold', 'sales_value' => 'mrp', 'value' => 'mrp',
        ];
        $headers = array_map(function ($value) use ($aliases) {
            $name = strtolower(trim((string) $value, "\xEF\xBB\xBF \t\n\r\0\x0B"));
            $name = preg_replace('/[^a-z0-9]+/', '_', $name);
            return $aliases[$name] ?? $name;
        }, $headerRow);

        if (count($headers) !== count(array_unique($headers))) {
            fclose($handle);
            return back()->withErrors(['file' => 'This file contains duplicate column names. Please use the sample template.']);
        }

        $required = ['item_name', 'city_name', 'category', 'date', 'qty_sold', 'mrp'];
        $missing = array_diff($required, $headers);
        if ($missing) {
            fclose($handle);
            return back()->withErrors(['file' => 'The file needs these columns: item_name, city_name, category, date, qty_sold and mrp. Download the sample template below.']);
        }

        $organizationId = app('currentOrganization')->id;
        $rows = [];
        $dates = [];
        $rowNumber = 1;
        $fileName = substr($request->file('file')->getClientOriginalName(), 0, 180);

        while (($line = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (count(array_filter($line, fn ($value) => trim((string) $value) !== '')) === 0) continue;
            if (count($line) !== count($headers)) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has missing or extra columns. Check the CSV template and upload again."]);
            }
            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                return back()->withErrors(['file' => 'This upload exceeds 50,000 rows. Split it into smaller files and upload them one at a time.']);
            }

            $row = array_combine($headers, $line);
            $saleDate = $this->parseDate((string) ($row['date'] ?? ''));
            if (! $saleDate) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has an invalid date. Use M/D/YYYY, for example 12/1/2026."]);
            }

            $quantity = $this->number($row['qty_sold'] ?? '');
            $salesValue = $this->number($row['mrp'] ?? '');
            if ($quantity === null || $salesValue === null) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has a non-numeric quantity or sales value."]);
            }

            $item = trim((string) ($row['item_name'] ?? ''));
            $city = trim((string) ($row['city_name'] ?? ''));
            if ($item === '' || $city === '') {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} needs both a product name and city."]);
            }

            $rows[] = [
                'organization_id' => $organizationId,
                'sale_date' => $saleDate,
                'item_name' => mb_substr($item, 0, 190),
                'city_name' => mb_substr($city, 0, 120),
                'category' => mb_substr(trim((string) ($row['category'] ?? '')) ?: 'Uncategorised', 0, 120),
                'qty_sold' => $quantity,
                'sales_value' => $salesValue,
                'source_file' => $fileName,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $dates[$saleDate] = true;
        }
        fclose($handle);

        if ($rows === []) {
            return back()->withErrors(['file' => 'No valid sales rows were found in this file.']);
        }

        DB::transaction(function () use ($data, $organizationId, $rows, $dates) {
            $query = SalesRecord::withoutGlobalScopes()->where('organization_id', $organizationId);
            if ($data['mode'] === 'replace') {
                $query->delete();
            } elseif ($data['mode'] === 'dates') {
                $query->whereIn('sale_date', array_keys($dates))->delete();
            }

            foreach (array_chunk($rows, 1000) as $chunk) {
                SalesRecord::withoutGlobalScopes()->insert($chunk);
            }
        });

        AuditLog::record('salespilot.imported', [
            'outcome' => 'success',
            'response_summary' => [
                'rows' => count($rows),
                'dates' => count($dates),
                'mode' => $data['mode'],
            ],
        ]);

        return redirect()->route('app.sales.dashboard')
            ->with('status', number_format(count($rows)).' sales rows added to SalesPilot.');
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        $patterns = [
            '/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', // M/D/YYYY or MM/DD/YYYY
            '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', // YYYY-MM-DD
            '/^(\d{1,2})-(\d{1,2})-(\d{4})$/', // D-M-YYYY
        ];

        foreach ($patterns as $index => $pattern) {
            if (! preg_match($pattern, $value, $parts)) continue;
            [$year, $month, $day] = match ($index) {
                0 => [(int) $parts[3], (int) $parts[1], (int) $parts[2]],
                1 => [(int) $parts[1], (int) $parts[2], (int) $parts[3]],
                default => [(int) $parts[3], (int) $parts[2], (int) $parts[1]],
            };

            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        return null;
    }

    private function number(mixed $value): ?float
    {
        $value = trim(str_replace([',', '₹', '$', ' '], '', (string) $value));
        if ($value === '' || ! is_numeric($value)) return null;

        $number = (float) $value;
        return is_finite($number) && abs($number) < 1_000_000_000_000 ? $number : null;
    }
}
