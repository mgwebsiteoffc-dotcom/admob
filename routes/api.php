<?php

use App\Http\Controllers\Api\BlinkitWebhookController;
use App\Http\Controllers\Api\MetaWhatsAppWebhookController;
use App\Http\Controllers\App\RazorpayBillingController;
use App\Http\Controllers\Api\V1\CampaignApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Platform webhooks (unauthenticated, signature-verified per source)
|--------------------------------------------------------------------------
*/

Route::post('webhooks/blinkit', [BlinkitWebhookController::class, 'receive'])->name('webhooks.blinkit');
Route::get('webhooks/meta/whatsapp', [MetaWhatsAppWebhookController::class, 'verify'])->name('webhooks.meta-whatsapp.verify');
Route::post('webhooks/meta/whatsapp', [MetaWhatsAppWebhookController::class, 'receive'])->name('webhooks.meta-whatsapp.receive');
Route::post('webhooks/razorpay', [RazorpayBillingController::class, 'webhook'])->name('webhooks.razorpay');

/*
|--------------------------------------------------------------------------
| Tenant API v1 (Sanctum token auth; Scale plan and above)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('campaigns', [CampaignApiController::class, 'index'])->name('campaigns.index');
    Route::get('campaigns/{campaign}', [CampaignApiController::class, 'show'])->name('campaigns.show');
});
