<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\PlatformConnection;
use App\Services\Blinkit\BlinkitClient;
use App\Services\Blinkit\BlinkitWriteException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(Request $request): View
    {
        $query = Campaign::query();
        $status = $request->string('status')->toString();
        $type = $request->string('type')->toString();
        $search = $request->string('q')->toString();

        if ($status && $status !== 'all') $query->where('status', $status);
        if ($type && $type !== 'all') $query->where('asset_type', $type);
        if ($search) $query->where('name', 'like', '%'.$search.'%');

        return view('app.campaigns.index', [
            'campaigns' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'counts' => Campaign::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
            'types' => config('qcomos.blinkit.campaign_types'),
            'filters' => $request->only(['status', 'type', 'q']),
        ]);
    }

    public function show(Campaign $campaign): View
    {
        return view('app.campaigns.show', [
            'campaign' => $campaign->load(['targets', 'dailyMetrics' => fn ($q) => $q->orderByDesc('date_ist')->limit(30)]),
        ]);
    }

    public function sync(): RedirectResponse
    {
        $connection = PlatformConnection::where('platform', 'blinkit')->where('status', 'connected')->first();

        if (! $connection) {
            return back()->withErrors(['sync' => 'Connect your Blinkit account first.']);
        }

        try {
            $client = BlinkitClient::for($connection);
            $imported = 0;
            $page = 1;

            do {
                $result = $client->searchCampaigns([
                    'from_date' => now()->subDays(30)->format('m/d/Y'),
                    'to_date' => now()->format('m/d/Y'),
                    'campaign_types' => config('qcomos.blinkit.campaign_types'),
                    'status' => ['DRAFT', 'UNDER_REVIEW', 'SCHEDULED', 'ACTIVE', 'ON_HOLD', 'COMPLETED', 'STOPPED', 'INVALID'],
                    'page_number' => $page,
                ]);

                foreach ($result['campaigns'] ?? [] as $row) {
                    Campaign::updateOrCreate(
                        ['workspace_id' => $connection->workspace_id, 'platform' => 'blinkit', 'external_id' => $row['campaign_id']],
                        [
                            'organization_id' => $connection->organization_id,
                            'platform_connection_id' => $connection->id,
                            'name' => $row['campaign_name'],
                            'asset_type' => $row['campaign_type'],
                            'status' => $row['campaign_status'],
                            'pacing_type' => $row['pacing_type'],
                            'budget' => $row['campaign_budget'],
                            'start_date' => $this->parseDate($row['campaign_start'] ?? null),
                            'end_date' => $this->parseDate($row['campaign_end'] ?? null),
                            'city_ids' => $row['targeted_city_ids'] ?? [],
                            'days_of_week' => $row['days_of_week'] ?? [],
                            'timeslots' => $row['timeslots'] ?? [],
                            'raw' => $row,
                            'last_synced_at' => now(),
                        ]
                    );
                    $imported++;
                }

                $hasMore = $result['pagination']['has_more_entities'] ?? false;
                $page++;
            } while ($hasMore && $page <= 100);

            $connection->markSynced();
            AuditLog::record('campaign.sync', ['outcome' => 'success', 'response_summary' => ['imported' => $imported]]);

            return back()->with('status', "Campaigns refreshed. {$imported} campaigns are up to date.");
        } catch (\Throwable $e) {
            report($e);
            $connection->markError('Campaign refresh failed.');
            return back()->withErrors(['sync' => 'We could not refresh campaigns right now. Please try again in a few minutes or contact support.']);
        }
    }

    public function stop(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campaign_ids' => ['required', 'array', 'min:1', 'max:10'],
            'campaign_ids.*' => ['integer'],
        ]);

        $stoppable = Campaign::whereIn('id', $data['campaign_ids'])
            ->whereIn('status', ['ACTIVE', 'ON_HOLD', 'SCHEDULED'])->get();

        if ($stoppable->isEmpty()) {
            return back()->withErrors(['stop' => 'None of the selected campaigns can be stopped right now. Campaigns under review or still in draft cannot be stopped.']);
        }

        $connection = $stoppable->first()->platformConnection;
        if (! $connection) {
            return back()->withErrors(['stop' => 'No Blinkit connection for these campaigns.']);
        }

        try {
            BlinkitClient::for($connection)->stopCampaigns($stoppable->pluck('external_id')->all());
            Campaign::whereIn('id', $stoppable->pluck('id'))->update(['status' => 'STOPPED']);

            AuditLog::record('campaign.stop', [
                'outcome' => 'success',
                'request_payload' => ['ids' => $stoppable->pluck('external_id')->all()],
            ]);

            return back()->with('status', $stoppable->count().' campaign(s) stopped.');
        } catch (BlinkitWriteException $e) {
            AuditLog::record('campaign.stop', ['outcome' => 'failed', 'response_summary' => ['error' => $e->getMessage()]]);
            return back()->withErrors(['stop' => 'We could not stop those campaigns right now. Please check their status or contact support.']);
        }
    }

    public function repeat(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source_campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'city_ids_csv' => ['required', 'string', 'max:200'],
            'budget_scale' => ['required', 'numeric', 'min:0.1', 'max:5'],
        ]);

        $cityIds = collect(explode(',', $data['city_ids_csv']))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v !== 0)
            ->unique()
            ->values();

        if ($cityIds->isEmpty() || $cityIds->count() > 10) {
            return back()->withErrors(['repeat' => 'Enter 1–10 valid Blinkit city codes, or use -1 for All India.']);
        }

        $data['city_ids'] = $cityIds->all();
        $source = Campaign::findOrFail($data['source_campaign_id']);
        $connection = $source->platformConnection;

        if (! $connection) {
            return back()->withErrors(['repeat' => 'This campaign is no longer connected to Blinkit. Please reconnect the account.']);
        }

        try {
            $client = BlinkitClient::for($connection);
            $rows = [];

            foreach (array_unique($data['city_ids']) as $cityId) {
                $rows[] = [
                    'asset_type' => $source->asset_type,
                    'campaign_name' => $source->name.' · '.($cityId == -1 ? 'All India' : 'City '.$cityId),
                    'campaign_start' => now()->format('m/d/Y'),
                    'campaign_end' => now()->addDays(30)->format('m/d/Y'),
                    'bidding_strategy' => [
                        'pacing_type' => $source->pacing_type,
                        'total_budget' => round((float) $source->budget * (float) $data['budget_scale'], 2),
                    ],
                    'campaign_targeting' => array_merge($source->targeting ?? [], [
                        'city_ids' => [$cityId],
                        // Preserve schedules on every write (Checkout Spotlight PATCH defect).
                        'days_of_week' => $source->days_of_week ?? [0, 1, 2, 3, 4, 5, 6],
                        'timeslots' => $source->timeslots ?? [],
                    ]),
                ];
            }

            $created = 0;
            $ids = [];

            foreach (array_chunk($rows, 10) as $batch) {
                $ids = array_merge($ids, $client->createCampaigns($batch));
                $created += count($batch);
            }

            AuditLog::record('campaign.repeat', [
                'outcome' => 'success',
                'request_payload' => ['source' => $source->id, 'cities' => $data['city_ids'], 'created' => $created],
            ]);

            return redirect()->route('app.campaigns.index')
                ->with('status', "Created {$created} campaign copies.");
        } catch (BlinkitWriteException $e) {
            $saved = $e->savedCampaignIds ? ' Saved ids: '.implode(', ', $e->savedCampaignIds).'.' : '';
            return back()->withErrors(['repeat' => 'We could not complete all copies. Check your campaign list before trying again.']);
        }
    }

    private function parseDate(?string $mmddyyyy): ?string
    {
        if (! $mmddyyyy || $mmddyyyy === '12/31/9999') return null;
        try {
            return \Carbon\Carbon::createFromFormat('m/d/Y', $mmddyyyy)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
