<?php

use App\Http\Controllers\Api\BlinkitWebhookController;
use App\Http\Controllers\Api\V1\CampaignApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Platform webhooks (unauthenticated, signature-verified per source)
|--------------------------------------------------------------------------
*/

Route::post('webhooks/blinkit', [BlinkitWebhookController::class, 'receive'])->name('webhooks.blinkit');

/*
|--------------------------------------------------------------------------
| Tenant API v1 (Sanctum token auth; Scale plan and above)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('campaigns', [CampaignApiController::class, 'index'])->name('campaigns.index');
    Route::get('campaigns/{campaign}', [CampaignApiController::class, 'show'])->name('campaigns.show');
});
