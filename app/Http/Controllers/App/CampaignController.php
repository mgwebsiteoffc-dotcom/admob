<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\CampaignTarget;
use App\Models\CreativeAsset;
use App\Models\KeywordLibrary;
use App\Models\CatalogProduct;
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
        $workspaceScopes = auth()->user()->workspace_scopes ?? [];
        $query = Campaign::query();
        if ($workspaceScopes) $query->whereIn('workspace_id', $workspaceScopes);
        $status = $request->string('status')->toString();
        $type = $request->string('type')->toString();
        $search = $request->string('q')->toString();

        if ($status && $status !== 'all') $query->where('status', $status);
        if ($type && $type !== 'all') $query->where('asset_type', $type);
        if ($search) $query->where('name', 'like', '%'.$search.'%');

        return view('app.campaigns.index', [
            'campaigns' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'counts' => Campaign::query()->when($workspaceScopes, fn ($q) => $q->whereIn('workspace_id', $workspaceScopes))->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
            'types' => config('qcomos.blinkit.campaign_types'),
            'filters' => $request->only(['status', 'type', 'q']),
        ]);
    }

    public function show(Campaign $campaign): View
    {
        abort_unless(auth()->user()->canAccessWorkspace((int) $campaign->workspace_id), 404);
        return view('app.campaigns.show', [
            'campaign' => $campaign->load(['targets', 'dailyMetrics' => fn ($q) => $q->orderByDesc('date_ist')->limit(30)]),
        ]);
    }

    public function sync(): RedirectResponse
    {
        $connection = $this->connectedBlinkit();

        if (! $connection) {
            return back()->withErrors(['sync' => 'Connect your Blinkit account first.']);
        }

        try {
            $client = BlinkitClient::for($connection);
            $supportedTypes = $client->config()['assets'] ?? [];
            $supportedTypes = array_values(array_unique(array_filter($supportedTypes, 'is_string')));
            if (! $supportedTypes) return back()->withErrors(['sync' => 'Blinkit did not return any supported campaign types for this advertiser.']);
            $imported = 0;
            $seenCampaignIds = [];
            $today = now();
            $windows = [[$today->copy()->subDays(30), $today], [$today->copy(), $today->copy()->addDays(30)]];

            // The API's /config lists globally supported asset types, but search
            // rejects any type that is not enabled on this specific advertiser.
            // Probe each type separately so one disabled type cannot break all sync.
            foreach ($supportedTypes as $campaignType) {
                $typeUnavailable = false;
                foreach ($windows as [$windowStart, $windowEnd]) {
                    $page = 1;
                    do {
                        try {
                            $result = $client->searchCampaigns([
                                'from_date' => $windowStart->format('m/d/Y'),
                                'to_date' => $windowEnd->format('m/d/Y'),
                                'campaign_types' => [$campaignType],
                                'status' => ['DRAFT', 'UNDER_REVIEW', 'SCHEDULED', 'ACTIVE', 'ON_HOLD', 'COMPLETED', 'STOPPED', 'INVALID'],
                                'page_number' => $page,
                            ]);
                        } catch (\App\Services\Blinkit\BlinkitApiException $e) {
                            if ($e->isCampaignTypeNotEnabled()) {
                                $typeUnavailable = true;
                                break;
                            }
                            throw $e;
                        }

                        foreach ($result['campaigns'] ?? [] as $row) {
                            $remoteId = (int) ($row['campaign_id'] ?? 0);
                            if (! $remoteId || isset($seenCampaignIds[$remoteId])) continue;
                            $seenCampaignIds[$remoteId] = true;
                            Campaign::updateOrCreate(
                                ['workspace_id' => $connection->workspace_id, 'platform' => 'blinkit', 'external_id' => $remoteId],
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

                    if ($typeUnavailable) break;
                }
            }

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

        $stoppableQuery = Campaign::whereIn('id', $data['campaign_ids'])
            ->whereIn('status', ['ACTIVE', 'ON_HOLD', 'SCHEDULED']);
        if (!empty(auth()->user()->workspace_scopes)) $stoppableQuery->whereIn('workspace_id', auth()->user()->workspace_scopes);
        $stoppable = $stoppableQuery->get();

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
        abort_unless(auth()->user()->canAccessWorkspace((int) $source->workspace_id), 404);
        $connection = $source->platformConnection;

        if (! $connection) {
            return back()->withErrors(['repeat' => 'This campaign is no longer connected to Blinkit. Please reconnect the account.']);
        }

        try {
            $client = BlinkitClient::for($connection);
            $enabledTypes = $client->config()['assets'] ?? [];
            if (!in_array($source->asset_type, $enabledTypes, true)) return back()->withErrors(['repeat' => $source->asset_type.' is not enabled for this Blinkit advertiser. No copies were created.']);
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
            AuditLog::record('campaign.repeat', ['outcome'=>'failed_or_partial','response_summary'=>['may_have_succeeded'=>$e->writeMayHaveSucceeded,'saved_ids'=>$e->savedCampaignIds,'row_errors'=>$e->rowErrors]]);
            $message = $e->writeMayHaveSucceeded ? 'Blinkit may have processed some or all copies. Do not retry until you refresh campaigns and verify.' : 'Blinkit rejected the repeat request. Correct the campaign data before retrying.';
            if ($e->rowErrors) $message .= ' Blinkit validation: '.mb_substr((string) json_encode($e->rowErrors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 1000);
            if ($e->savedCampaignIds) $message .= ' Saved campaign IDs: '.implode(', ', $e->savedCampaignIds).'.';
            return back()->withErrors(['repeat' => $message]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['repeat' => 'The repeat result could not be confirmed. Refresh campaigns and verify before trying again.']);
        }
    }

    public function manage(): View
    {
        $connection = $this->connectedBlinkit();
        $blinkitConfig = null; $brandPages = [];
        if ($connection) {
            try { $client = BlinkitClient::for($connection); $blinkitConfig = $client->config(); $brandPages = $client->brandPages(); } catch (\Throwable $e) { report($e); }
        }
        return view('app.campaigns.manage', [
            'connection' => $connection,
            'blinkitConfig' => $blinkitConfig,
            'brandPages' => $brandPages,
            'products' => $connection ? CatalogProduct::where('workspace_id', $connection->workspace_id)->where('is_active', true)->orderBy('name')->limit(500)->get() : collect(),
            'keywords' => $connection ? KeywordLibrary::where('workspace_id', $connection->workspace_id)->where('platform', 'blinkit')->orderByDesc('is_watched')->orderBy('keyword')->limit(200)->get() : collect(),
            'assets' => CreativeAsset::where('workspace_id', $connection?->workspace_id ?? 0)->where('meta->source', 'blinkit_upload')->latest()->get(),
        ]);
    }

    public function syncCatalogue(): RedirectResponse
    {
        $connection=$this->connectedBlinkit();
        if(!$connection) return back()->withErrors(['catalogue'=>'Connect a Blinkit account first.']);
        try {
            $rows=BlinkitClient::for($connection)->catalogue(); $count=0;
            foreach($rows as $row) {
                if(empty($row['id'])) continue;
                CatalogProduct::updateOrCreate(
                    ['workspace_id'=>$connection->workspace_id,'platform'=>'blinkit','external_id'=>(int)$row['id']],
                    ['organization_id'=>$connection->organization_id,'name'=>mb_substr((string)($row['name']??('Product '.$row['id'])),0,180),'unit'=>$row['unit']??null,'brand_external_id'=>$row['brand_id']??null,'brand_name'=>$row['brand_name']??null,'is_active'=>true,'raw'=>$row]
                );
                $count++;
            }
            AuditLog::record('catalogue.sync',['outcome'=>'success','request_payload'=>['platform'=>'blinkit'],'response_summary'=>['products'=>$count]]);
            return back()->with('status',"Blinkit catalogue refreshed: {$count} products available for campaign creation.");
        } catch(\Throwable $e) { report($e); return back()->withErrors(['catalogue'=>'Could not refresh the Blinkit catalogue. Check advertiser access and try again.']); }
    }

    public function createBlinkitCampaign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campaign_name' => ['required','string','max:120'],
            'asset_type' => ['required','in:PRODUCT_LISTING,BANNER_LISTING'],
            'product_ids' => ['nullable','required_if:asset_type,PRODUCT_LISTING','string','max:2000'],
            'brand_page_id' => ['nullable','required_if:asset_type,BANNER_LISTING','integer','min:1'],
            'creative_asset_id' => ['nullable','required_if:asset_type,BANNER_LISTING','integer','min:1'],
            'campaign_start' => ['required','date','after_or_equal:today'],
            'campaign_end' => ['required','date','after_or_equal:campaign_start'],
            'city_ids' => ['nullable','string','max:500'],
            'total_budget' => ['required','numeric','min:1','max:100000000'],
            'pacing_type' => ['required','in:DAILY,NONPACED'],
            'keyword_lines' => ['nullable','required_if:asset_type,BANNER_LISTING','string','max:10000'],
        ]);
        $connection = $this->connectedBlinkit();
        if (! $connection) return back()->withErrors(['create' => 'Connect a Blinkit account first.']);
        $assetType = $data['asset_type'];
        $productIds = $assetType === 'PRODUCT_LISTING' ? $this->parsePositiveIds($data['product_ids'] ?? '', 'product_ids', 50) : [];
        $cityIds = $this->parseCityIds($data['city_ids'] ?? null, defaultAllIndia: true);
        $keywords = [];
        foreach (preg_split('/\r?\n/', $data['keyword_lines'] ?? '') as $line) {
            $parts = array_map('trim', explode('|', $line));
            if (empty($parts[0])) continue;
            $keyword = mb_substr($parts[0], 0, 120);
            $exact = isset($parts[1]) && is_numeric($parts[1]) ? (float)$parts[1] : null;
            $smart = isset($parts[2]) && is_numeric($parts[2]) ? (float)$parts[2] : null;
            $bids = [];
            if ($exact && $exact > 0) $bids[] = ['match_type'=>'EXACT','cpm'=>$exact];
            if ($smart && $smart > 0) $bids[] = ['match_type'=>'SMART','cpm'=>$smart];
            if (!$bids) return back()->withErrors(['keyword_lines' => "Enter a positive EXACT or SMART CPM for '{$keyword}'."])->withInput();
            $keywords[] = ['keyword'=>$keyword,'bids'=>$bids];
        }
        $campaignData = [];
        if ($assetType === 'PRODUCT_LISTING') {
            $campaignData['products'] = array_map(fn($id,$index)=>['id'=>$id,'is_star_product'=>$index===0,'order'=>$index+1],$productIds,array_keys($productIds));
        } else {
            $creative = CreativeAsset::where('workspace_id',$connection->workspace_id)->where('id',$data['creative_asset_id'])->where('meta->source','blinkit_upload')->whereNotNull('cdn_url')->first();
            if (!$creative || $creative->bytes > 409600) return back()->withErrors(['creative_asset_id'=>'Choose an uploaded Blinkit image no larger than 400 KB for a campaign creative.'])->withInput();
            try { $pages = BlinkitClient::for($connection)->brandPages(); } catch (\Throwable $e) { report($e); return back()->withErrors(['brand_page_id'=>'Could not verify Blinkit brand pages. No campaign write was sent.'])->withInput(); }
            $pageExists = collect($pages)->contains(fn($page) => (int)($page['id'] ?? 0) === (int)$data['brand_page_id']);
            if (!$pageExists) return back()->withErrors(['brand_page_id'=>'Select a brand page returned by Blinkit for this advertiser.'])->withInput();
            $campaignData = ['brand_page_id'=>(int)$data['brand_page_id'],'image_url'=>$creative->cdn_url];
        }
        $row = [
            'asset_type'=>$assetType, 'campaign_name'=>$data['campaign_name'],
            'campaign_start'=>\Carbon\Carbon::parse($data['campaign_start'])->format('m/d/Y'),
            'campaign_end'=>\Carbon\Carbon::parse($data['campaign_end'])->format('m/d/Y'),
            'infinite_campaign'=>false,
            'campaign_data'=>$campaignData,
            'bidding_strategy'=>['pacing_type'=>$data['pacing_type'],'total_budget'=>(float)$data['total_budget']],
            'campaign_targeting'=>['city_ids'=>$cityIds,'days_of_week'=>[0,1,2,3,4,5,6],'timeslots'=>[],'keyword_targeting'=>$keywords],
        ];
        $client = BlinkitClient::for($connection);
        try {
            $enabledTypes = $client->config()['assets'] ?? [];
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['create' => 'Could not verify campaign types enabled for this Blinkit advertiser. No write was sent.'])->withInput();
        }
        if (!in_array($assetType, $enabledTypes, true)) {
            return back()->withErrors(['create' => $assetType.' is not enabled for this Blinkit advertiser. Ask Blinkit to enable it or select a supported campaign workflow.'])->withInput();
        }
        $externalId = 0;
        try {
            $ids = $client->createCampaigns([$row]);
            $externalId = (int)($ids[0] ?? 0);
            if (!$externalId) {
                AuditLog::record('campaign.create', ['outcome'=>'unconfirmed','request_payload'=>['asset_type'=>$assetType],'response_summary'=>['reason'=>'No campaign id returned']]);
                return redirect()->route('app.campaigns.index')->withErrors(['create'=>'Blinkit returned success without a campaign ID. Refresh campaigns to verify; do not submit this campaign again until confirmed.']);
            }
            Campaign::updateOrCreate(
                ['workspace_id'=>$connection->workspace_id,'platform'=>'blinkit','external_id'=>$externalId],
                ['organization_id'=>$connection->organization_id,'platform_connection_id'=>$connection->id,'name'=>$data['campaign_name'],'asset_type'=>$assetType,'status'=>'UNDER_REVIEW','pacing_type'=>$data['pacing_type'],'budget'=>$data['total_budget'],'start_date'=>$data['campaign_start'],'end_date'=>$data['campaign_end'],'city_ids'=>$cityIds,'days_of_week'=>[0,1,2,3,4,5,6],'timeslots'=>[],'targeting'=>$row['campaign_targeting'],'raw'=>['campaign_id'=>$externalId,'campaign_type'=>$assetType,'campaign_name'=>$data['campaign_name']]
                + ($assetType === 'BANNER_LISTING' ? ['campaign_data'=>$campaignData] : []),'last_synced_at'=>now()]
            );
            foreach ($keywords as $item) {
                foreach ($item['bids'] as $bid) CampaignTarget::updateOrCreate(['campaign_id'=>Campaign::where('workspace_id',$connection->workspace_id)->where('external_id',$externalId)->value('id'),'target_type'=>'keyword','target_key'=>$item['keyword'].'|'.$bid['match_type']],['organization_id'=>$connection->organization_id,'match_type'=>$bid['match_type'],'cpm'=>$bid['cpm'],'is_active'=>true]);
                KeywordLibrary::updateOrCreate(['workspace_id'=>$connection->workspace_id,'platform'=>'blinkit','keyword'=>$item['keyword']],['organization_id'=>$connection->organization_id,'is_targeted'=>true,'snapshot_at'=>now()]);
            }
            AuditLog::record('campaign.create',['outcome'=>'success','auditable_type'=>Campaign::class,'auditable_id'=>$externalId,'request_payload'=>['asset_type'=>$assetType,'product_count'=>count($productIds),'keyword_count'=>count($keywords)]]);
            return redirect()->route('app.campaigns.index')->with('status','Blinkit accepted the '.$assetType.' campaign. Its review status will be confirmed on sync.');
        } catch (BlinkitWriteException $e) {
            AuditLog::record('campaign.create',['outcome'=>'failed_or_partial','request_payload'=>['asset_type'=>$assetType],'response_summary'=>['message'=>$e->getMessage(),'saved_ids'=>$e->savedCampaignIds,'row_errors'=>$e->rowErrors]]);
            $msg = $e->writeMayHaveSucceeded ? 'Blinkit may have processed this write. Do not resubmit yet—refresh campaigns and verify first.' : 'Blinkit rejected the campaign. Review the entered IDs, dates and bids, then correct the fields.';
            if ($e->rowErrors) $msg .= ' Blinkit validation: '.mb_substr((string) json_encode($e->rowErrors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 1200);
            elseif (!$e->writeMayHaveSucceeded && $e->getMessage()) $msg .= ' Blinkit says: '.mb_substr($e->getMessage(), 0, 500);
            if ($e->savedCampaignIds) $msg .= ' Blinkit reported saved campaign IDs: '.implode(', ',$e->savedCampaignIds).'. Verify them before taking further action.';
            return back()->withErrors(['create'=>$msg])->withInput();
        } catch (\Throwable $e) {
            report($e);
            $verifyId = $externalId ? ' Campaign ID '.$externalId.'.' : '';
            return back()->withErrors(['create'=>'Campaign result could not be confirmed. Do not submit again until you refresh campaigns and verify.'.$verifyId])->withInput();
        }
    }

    public function suggestKeywords(Request $request): RedirectResponse
    {
        $data=$request->validate(['product_ids'=>'required|string|max:2000','city_ids'=>'nullable|string|max:500']);
        $connection=$this->connectedBlinkit();
        if(!$connection) return back()->withErrors(['suggest'=>'Connect Blinkit first.']);
        $ids=$this->parsePositiveIds($data['product_ids'],'product_ids',50);
        $cities=$this->parseCityIds($data['city_ids']??null);
        try {
            $client=BlinkitClient::for($connection);
            if(!in_array('PRODUCT_LISTING',$client->config()['assets']??[],true)) return back()->withErrors(['suggest'=>'Keyword suggestions are unavailable because PRODUCT_LISTING is not enabled for this Blinkit advertiser.']);
            $result=$client->keywordSuggestions($ids,$cities);
            $rows=$result['keywords'] ?? $result['suggestions'] ?? [];
            foreach($rows as $row) {
                $word=trim((string)($row['keyword']??'')); if(!$word) continue;
                KeywordLibrary::updateOrCreate(['workspace_id'=>$connection->workspace_id,'platform'=>'blinkit','keyword'=>$word],['organization_id'=>$connection->organization_id,'searches'=>(int)($row['keyword_searches']??$row['search_volume']??$row['searches']??0),'suggested_min'=>$row['bid_range']['exact_match']['suggested_min']??$row['suggested_min']??null,'suggested_max'=>$row['bid_range']['exact_match']['suggested_max']??$row['suggested_max']??null,'min_for_boost'=>$row['bid_range']['exact_match']['min_for_boost']??null,'bid_min'=>$row['bid_range']['exact_match']['min']??null,'bid_max'=>$row['bid_range']['exact_match']['max']??null,'snapshot_at'=>now()]);
            }
            return back()->with('status',count($rows).' Blinkit keyword suggestions refreshed and saved.');
        } catch(\Throwable $e) { report($e); return back()->withErrors(['suggest'=>'Could not fetch keyword suggestions. Check product IDs and Blinkit access.']); }
    }

    public function refreshKeywordBids(Request $request): RedirectResponse
    {
        $data=$request->validate(['city_ids'=>'nullable|string|max:500']);
        $connection=$this->connectedBlinkit(); if(!$connection) return back()->withErrors(['suggest'=>'Connect Blinkit first.']);
        $watchlist=KeywordLibrary::where('workspace_id',$connection->workspace_id)->where('platform','blinkit')->where('is_watched',true)->orderBy('keyword')->get();
        if($watchlist->isEmpty()) return back()->withErrors(['suggest'=>'Watch one or more keywords first.']);
        $cities=$this->parseCityIds($data['city_ids']??null);
        try {
            $client=BlinkitClient::for($connection);
            if(!in_array('PRODUCT_LISTING',$client->config()['assets']??[],true)) return back()->withErrors(['suggest'=>'Bid guidance is unavailable because PRODUCT_LISTING is not enabled for this Blinkit advertiser.']);
            foreach($watchlist->pluck('keyword')->chunk(10) as $chunk) {
                $result=$client->keywordBidRanges($chunk->all(),$cities);
                foreach($result['keywords']??[] as $row) {
                    $range=$row['bid_range']['exact_match']??[]; $word=trim((string)($row['keyword']??'')); if(!$word)continue;
                    KeywordLibrary::where('workspace_id',$connection->workspace_id)->where('platform','blinkit')->where('keyword',$word)->update(['bid_min'=>$range['min']??null,'bid_max'=>$range['max']??null,'suggested_min'=>$range['suggested_min']??null,'suggested_max'=>$range['suggested_max']??null,'min_for_boost'=>$range['min_for_boost']??null,'searches'=>(int)($row['keyword_searches']??0),'snapshot_at'=>now()]);
                }
            }
            return back()->with('status','Blinkit bid ranges refreshed for '.$watchlist->count().' watched keywords.');
        } catch(\Throwable $e) { report($e); return back()->withErrors(['suggest'=>'Could not refresh bid guidance. One or more watched keywords may not be allowed for this advertiser.']); }
    }

    public function toggleKeyword(Request $request): RedirectResponse
    {
        $data=$request->validate(['keyword'=>'required|string|max:160','watched'=>'required|boolean']);
        $connection=$this->connectedBlinkit(); if(!$connection) return back()->withErrors(['keyword'=>'Connect Blinkit first.']);
        KeywordLibrary::updateOrCreate(['workspace_id'=>$connection->workspace_id,'platform'=>'blinkit','keyword'=>trim($data['keyword'])],['organization_id'=>$connection->organization_id,'is_watched'=>(bool)$data['watched']]);
        return back()->with('status', $data['watched'] ? 'Keyword added to your watchlist.' : 'Keyword removed from your watchlist.');
    }

    public function updateKeywords(Request $request, Campaign $campaign): RedirectResponse
    {
        $data=$request->validate(['keywords'=>'nullable|string|max:10000']);
        abort_unless(auth()->user()->canAccessWorkspace((int) $campaign->workspace_id), 404);
        abort_unless($campaign->platform==='blinkit' && in_array($campaign->asset_type,['PRODUCT_LISTING','BANNER_LISTING'],true) && $campaign->external_id,404);
        $connection=$campaign->platformConnection;
        if(!$connection || !$connection->isConnected()) return back()->withErrors(['keywords'=>'No connected Blinkit account for this campaign.']);
        $new=[];
        foreach(preg_split('/\r?\n/',$data['keywords']??'') as $line){
            $p=array_map('trim',explode('|',$line)); if(empty($p[0]))continue;
            if(str_starts_with(strtoupper($p[0]),'REMOVE:')){$removeKeyword=trim(substr($p[0],7));if($removeKeyword==='')return back()->withErrors(['keywords'=>'Enter the keyword after REMOVE:.'])->withInput();$new[]=['keyword'=>$removeKeyword,'mode'=>'REMOVE'];continue;}
            $b=[];if(isset($p[1])&&is_numeric($p[1])&&(float)$p[1]>0)$b[]=['match_type'=>'EXACT','cpm'=>(float)$p[1]];if(isset($p[2])&&is_numeric($p[2])&&(float)$p[2]>0)$b[]=['match_type'=>'SMART','cpm'=>(float)$p[2]];
            if(!$b)return back()->withErrors(['keywords'=>"A positive bid is required for {$p[0]}. Use REMOVE: keyword to remove a target."])->withInput();
            $new[]=['keyword'=>$p[0],'bids'=>$b,'mode'=>'UPSERT'];
        }
        if(!$new)return back()->withErrors(['keywords'=>'Add at least one keyword and bid.']);
        try{
            BlinkitClient::for($connection)->updateCampaigns([['campaign_id'=>(int)$campaign->external_id,'campaign_targeting'=>['keyword_targeting'=>$new]]]);
            foreach($new as $item){
                if(($item['mode']??'UPSERT')==='REMOVE') CampaignTarget::where('campaign_id',$campaign->id)->where('target_type','keyword')->whereIn('target_key',[$item['keyword'].'|EXACT',$item['keyword'].'|SMART'])->update(['is_active'=>false]);
                else foreach($item['bids'] as $bid)CampaignTarget::updateOrCreate(['campaign_id'=>$campaign->id,'target_type'=>'keyword','target_key'=>$item['keyword'].'|'.$bid['match_type']],['organization_id'=>$campaign->organization_id,'match_type'=>$bid['match_type'],'cpm'=>$bid['cpm'],'is_active'=>true]);
                if(($item['mode']??'UPSERT')!=='REMOVE') KeywordLibrary::updateOrCreate(['workspace_id'=>$campaign->workspace_id,'platform'=>'blinkit','keyword'=>$item['keyword']],['organization_id'=>$campaign->organization_id,'is_targeted'=>true,'snapshot_at'=>now()]);
            }
            AuditLog::record('campaign.keywords_updated',['outcome'=>'success','auditable_type'=>Campaign::class,'auditable_id'=>$campaign->id,'request_payload'=>['count'=>count($new)]]);
            return back()->with('status','Keyword targeting update sent to Blinkit. Background targeting may take a short time to finish.');
        }catch(BlinkitWriteException $e){AuditLog::record('campaign.keywords_updated',['outcome'=>'failed_or_partial','auditable_type'=>Campaign::class,'auditable_id'=>$campaign->id,'response_summary'=>['row_errors'=>$e->rowErrors,'may_have_succeeded'=>$e->writeMayHaveSucceeded]]);return back()->withErrors(['keywords'=>$e->writeMayHaveSucceeded?'Blinkit may have accepted this write. Do not resubmit; reload campaign targeting to verify.':'Blinkit rejected the targeting change. Correct the fields and try again.']);}
        catch(\Throwable $e){report($e);AuditLog::record('campaign.keywords_updated',['outcome'=>'local_or_unknown_failure','auditable_type'=>Campaign::class,'auditable_id'=>$campaign->id]);return back()->withErrors(['keywords'=>'The Blinkit write or local save could not be confirmed. Reload campaign targeting before you retry.']);}
    }

    public function uploadCreative(Request $request): RedirectResponse
    {
        $data=$request->validate(['asset'=>['required','image','mimes:jpg,jpeg,png,webp','max:5120','dimensions:max_width=6000,max_height=6000'],'name'=>['nullable','string','max:160']]);
        $connection=$this->connectedBlinkit();if(!$connection)return back()->withErrors(['asset'=>'Connect Blinkit first.']);
        try{
            $file=$request->file('asset');$uploaded=BlinkitClient::for($connection)->uploadAsset($file->getRealPath(),$file->getClientOriginalName());
            $cdn=$uploaded['url']??$uploaded['asset_url']??$uploaded['image_url']??($uploaded['data']['url']??$uploaded['data']['asset_url']??null);
            if(!$cdn) return back()->withErrors(['asset'=>'Blinkit upload response did not include an asset URL; no creative was saved locally.']);
            CreativeAsset::create(['organization_id'=>$connection->organization_id,'workspace_id'=>$connection->workspace_id,'name'=>$data['name']?:$file->getClientOriginalName(),'asset_type'=>$file->getMimeType(),'cdn_url'=>$cdn,'mime'=>$file->getMimeType(),'bytes'=>$file->getSize(),'status'=>'uploaded','meta'=>['source'=>'blinkit_upload']]);
            AuditLog::record('creative.upload',['outcome'=>'success','request_payload'=>['mime'=>$file->getMimeType(),'bytes'=>$file->getSize()]]);
            return back()->with('status','Creative uploaded to Blinkit and added to your asset library.');
        }catch(\Throwable $e){report($e);return back()->withErrors(['asset'=>'Creative upload failed or its result is uncertain. Check your Blinkit asset library before uploading again.']);}
    }

    private function parsePositiveIds(string $input, string $field, int $maximum): array
    {
        $tokens = array_values(array_filter(array_map('trim', preg_split('/[\\s,]+/', $input)), fn ($value) => $value !== ''));
        if (!$tokens || count($tokens) > $maximum) {
            throw \Illuminate\Validation\ValidationException::withMessages([$field => "Enter between 1 and {$maximum} IDs."]);
        }
        foreach ($tokens as $token) {
            if (!preg_match('/^\\d+$/', $token) || (int) $token < 1) {
                throw \Illuminate\Validation\ValidationException::withMessages([$field => 'IDs must be positive whole numbers separated by commas or spaces.']);
            }
        }
        return array_values(array_unique(array_map('intval', $tokens)));
    }

    private function parseCityIds(?string $input, bool $defaultAllIndia = false): array
    {
        $tokens = array_values(array_filter(array_map('trim', preg_split('/[\\s,]+/', $input ?? '')), fn ($value) => $value !== ''));
        if (!$tokens) return $defaultAllIndia ? [-1] : [];
        foreach ($tokens as $token) {
            if (!preg_match('/^-?\\d+$/', $token) || (int) $token === 0 || (int) $token < -1) {
                throw \Illuminate\Validation\ValidationException::withMessages(['city_ids' => 'Enter valid Blinkit city IDs, or -1 for All India.']);
            }
        }
        $ids = array_values(array_unique(array_map('intval', $tokens)));
        if (in_array(-1, $ids, true) && count($ids) > 1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['city_ids' => 'Use -1 by itself for All India, or select specific city IDs.']);
        }
        return $ids;
    }

    private function connectedBlinkit(): ?PlatformConnection
    {
        $query=PlatformConnection::where('platform','blinkit')->where('status','connected')->where('organization_id',app('currentOrganization')->id);
        if(empty(auth()->user()->workspace_scopes)) return $query->first();
        return $query->whereIn('workspace_id',auth()->user()->workspace_scopes)->first();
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
