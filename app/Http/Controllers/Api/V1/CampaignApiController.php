<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(app('currentOrganization')->hasFeature('api'), 403, 'The API is available on the Scale plan and above.');

        $query = Campaign::query();

        if ($status = $request->query('status')) {
            $query->where('status', strtoupper((string) $status));
        }

        $campaigns = $query->orderByDesc('id')->paginate(min(100, (int) $request->query('per_page', 25)));

        return response()->json([
            'data' => $campaigns->map(fn (Campaign $c) => $this->serialize($c)),
            'meta' => [
                'current_page' => $campaigns->currentPage(),
                'last_page' => $campaigns->lastPage(),
                'total' => $campaigns->total(),
            ],
        ]);
    }

    public function show(Campaign $campaign): JsonResponse
    {
        abort_unless(app('currentOrganization')->hasFeature('api'), 403, 'The API is available on the Scale plan and above.');

        return response()->json(['data' => $this->serialize($campaign->load('dailyMetrics'))]);
    }

    private function serialize(Campaign $c): array
    {
        return [
            'id' => $c->id,
            'external_id' => $c->external_id,
            'name' => $c->name,
            'platform' => $c->platform,
            'type' => $c->asset_type,
            'status' => $c->status,
            'budget' => (float) $c->budget,
            'spend' => (float) $c->spend,
            'sales' => (float) $c->sales,
            'roas' => $c->roas(),
            'start_date' => $c->start_date?->toDateString(),
            'end_date' => $c->end_date?->toDateString(),
            'last_synced_at' => $c->last_synced_at?->toIso8601String(),
        ];
    }
}
