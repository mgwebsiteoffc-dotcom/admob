<?php

use App\Http\Controllers\App\AutomationController;
use App\Http\Controllers\App\CampaignController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\InventoryController;
use App\Http\Controllers\App\ReconciliationController;
use App\Http\Controllers\App\ProductHubController;
use App\Http\Controllers\App\ReportController;
use App\Http\Controllers\App\SalesDashboardController;
use App\Http\Controllers\App\SettingsController;
use App\Http\Controllers\App\SupportController;
use App\Http\Controllers\App\TeamController;
use App\Http\Controllers\App\MetaWhatsAppSettingsController;
use App\Http\Controllers\App\MarketplaceChannelReportController;
use App\Http\Controllers\App\RazorpayBillingController;
use App\Http\Controllers\App\WhatsAppAutomationController;
use App\Http\Controllers\SuperAdmin\RazorpaySettingsController;
use App\Http\Controllers\SuperAdmin\AiSettingsController;
use App\Http\Controllers\App\OnboardingTourController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SuperAdmin\BlogPostController;
use App\Http\Controllers\SuperAdmin\ClientController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\OperationsController;
use App\Http\Controllers\SuperAdmin\LeadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public marketing site (SEO/AEO)
|--------------------------------------------------------------------------
*/

Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('pricing', [SiteController::class, 'pricing'])->name('site.pricing');
Route::get('solutions', [SiteController::class, 'solutions'])->name('site.solutions.index');
Route::get('solutions/{slug}', [SiteController::class, 'solution'])->name('site.solutions.show');
Route::get('trust-and-security', [SiteController::class, 'trust'])->name('site.trust');
Route::get('features/{product}', [SiteController::class, 'feature'])->name('site.feature');
Route::get('faq', [SiteController::class, 'faq'])->name('site.faq');
Route::get('contact', [SiteController::class, 'contact'])->name('site.contact');
Route::post('contact', [SiteController::class, 'submitContact'])->middleware('throttle:5,1')->name('site.contact.submit');
Route::get('blog', [SiteController::class, 'blogIndex'])->name('site.blog');
Route::get('blog/{slug}', [SiteController::class, 'blogPost'])->name('site.blog.post');
Route::get('sitemap.xml', [SiteController::class, 'sitemap'])->name('site.sitemap');
Route::get('robots.txt', [SiteController::class, 'robots'])->name('site.robots');

/*
|--------------------------------------------------------------------------
| Auth
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('onboarding/tour/complete', [OnboardingTourController::class, 'complete'])->middleware(['auth', 'throttle:10,1'])->name('onboarding.complete');

/*
|--------------------------------------------------------------------------
| Impersonation (reachable while a superadmin is impersonating a tenant)
|--------------------------------------------------------------------------
*/

Route::post('impersonation/stop', [ClientController::class, 'stopImpersonation'])
    ->middleware('auth')
    ->name('impersonation.stop');

/*
|--------------------------------------------------------------------------
| Tenant application
|--------------------------------------------------------------------------
*/

Route::prefix('app')->name('app.')->middleware(['auth', 'tenant'])->group(function () {

    Route::get('/', [ProductHubController::class, 'home'])->name('products.home');
    Route::get('products', [ProductHubController::class, 'index'])->name('products.index');
    Route::post('products/default', [ProductHubController::class, 'setDefault'])->name('products.default');
    Route::get('products/{product}', [ProductHubController::class, 'open'])->name('products.open');
    Route::middleware('subscribed')->group(function () {

        // SalesPilot
        Route::middleware('product:salespilot')->prefix('sales')->name('sales.')->group(function () {
            Route::get('/', [SalesDashboardController::class, 'index'])->name('dashboard');
            Route::get('inventory', [InventoryController::class, 'index'])->name('inventory');
            Route::get('inventory/backup', [InventoryController::class, 'backup'])->name('inventory.backup');
            Route::get('inventory/template', [InventoryController::class, 'template'])->name('inventory.template');
            Route::post('inventory/import', [InventoryController::class, 'import'])->name('inventory.import');
            Route::get('template', [SalesDashboardController::class, 'template'])->name('template');
            Route::get('backup', [SalesDashboardController::class, 'backup'])->name('backup');
            Route::post('import', [SalesDashboardController::class, 'import'])->name('import');
            Route::get('channels', [MarketplaceChannelReportController::class, 'index'])->name('channels');
            Route::get('channels/template', [MarketplaceChannelReportController::class, 'template'])->name('channels.template');
            Route::post('channels/import', [MarketplaceChannelReportController::class, 'import'])->middleware('can:manage-tenant')->name('channels.import');
            Route::get('whatsapp-automation', [WhatsAppAutomationController::class, 'index'])->name('whatsapp-automation');
            Route::post('whatsapp-automation', [WhatsAppAutomationController::class, 'save'])->middleware('can:manage-tenant')->name('whatsapp-automation.save');
            Route::post('whatsapp-automation/test', [WhatsAppAutomationController::class, 'simulate'])->middleware('can:manage-tenant')->name('whatsapp-automation.test');
            Route::patch('whatsapp-automation/{workflow}/toggle', [WhatsAppAutomationController::class, 'toggle'])->middleware('can:manage-tenant')->name('whatsapp-automation.toggle');
        });

        // Advertising (AdPilot)
        Route::middleware('product:adpilot')->group(function () {
            Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
            Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
            Route::get('campaigns/manage', [CampaignController::class, 'manage'])->name('campaigns.manage');
            Route::post('campaigns/catalogue/sync', [CampaignController::class, 'syncCatalogue'])->name('campaigns.catalogue.sync');
            Route::post('campaigns/create-blinkit', [CampaignController::class, 'createBlinkitCampaign'])->name('campaigns.create-blinkit');
            Route::post('campaigns/keywords/suggest', [CampaignController::class, 'suggestKeywords'])->name('campaigns.keywords.suggest');
            Route::post('campaigns/keywords/refresh-bids', [CampaignController::class, 'refreshKeywordBids'])->name('campaigns.keywords.refresh-bids');
            Route::post('campaigns/keywords/watch', [CampaignController::class, 'toggleKeyword'])->name('campaigns.keywords.watch');
            Route::post('campaigns/{campaign}/keywords', [CampaignController::class, 'updateKeywords'])->name('campaigns.keywords.update');
            Route::post('campaigns/creatives', [CampaignController::class, 'uploadCreative'])->name('campaigns.creatives.upload');
            Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
            Route::post('campaigns/sync', [CampaignController::class, 'sync'])->name('campaigns.sync');
            Route::post('campaigns/stop', [CampaignController::class, 'stop'])->name('campaigns.stop');
            Route::post('campaigns/repeat', [CampaignController::class, 'repeat'])->name('campaigns.repeat');

            // Automation
            Route::get('automation', [AutomationController::class, 'index'])->name('automation.index');
            Route::post('automation', [AutomationController::class, 'store'])->name('automation.store');
            Route::patch('automation/{rule}/toggle', [AutomationController::class, 'toggle'])->name('automation.toggle');
            Route::post('automation/{rule}/run', [AutomationController::class, 'runNow'])->name('automation.run');
            Route::delete('automation/{rule}', [AutomationController::class, 'destroy'])->name('automation.destroy');

        });

        // Reconciliation (ReconPilot)
        Route::middleware('product:reconpilot')->group(function () {
            Route::get('reconciliation/settlements', [ReconciliationController::class, 'settlements'])->name('reconciliation.settlements');
            Route::post('reconciliation/settlements/import', [ReconciliationController::class, 'import'])->name('reconciliation.import');
            Route::get('reconciliation/settlements/template', [ReconciliationController::class, 'downloadTemplate'])->name('reconciliation.template');
            Route::get('reconciliation/exceptions', [ReconciliationController::class, 'exceptions'])->name('reconciliation.exceptions');
            Route::post('reconciliation/exceptions/{exception}/claim', [ReconciliationController::class, 'raiseClaim'])->name('reconciliation.exceptions.claim');
            Route::get('reconciliation/claims', [ReconciliationController::class, 'claims'])->name('reconciliation.claims');
            Route::post('reconciliation/claims/{claim}/advance', [ReconciliationController::class, 'advanceClaim'])->name('reconciliation.claims.advance');
            Route::get('reconciliation/audit-packs', [ReconciliationController::class, 'auditPacks'])->name('reconciliation.audit-packs');
            Route::post('reconciliation/audit-packs', [ReconciliationController::class, 'createAuditPack'])->name('reconciliation.audit-packs.create');
            Route::get('reconciliation/managed-service', [ReconciliationController::class, 'managedService'])->name('reconciliation.managed-service');

        });

        // Reports (AdPilot)
        Route::middleware('product:adpilot')->group(function () {
            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/{report}/download', [ReportController::class, 'download'])->name('reports.download');
        });
    });

    // Team & settings stay reachable even if the subscription lapses,
    // so owners can fix billing. Mutating routes still check gates.
    Route::get('team', [TeamController::class, 'index'])->name('team.index');
    Route::post('team', [TeamController::class, 'store'])->middleware('can:manage-team')->name('team.store');
    Route::patch('team/{user}', [TeamController::class, 'update'])->middleware('can:manage-team')->name('team.update');
    Route::delete('team/{user}', [TeamController::class, 'destroy'])->middleware('can:manage-team')->name('team.destroy');

    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('settings/organization', [SettingsController::class, 'updateOrganization'])->middleware('can:manage-tenant')->name('settings.organization');
    Route::post('settings/connections/meta-whatsapp', [MetaWhatsAppSettingsController::class, 'save'])->middleware('can:manage-tenant')->name('settings.connections.meta-whatsapp');
    Route::delete('settings/connections/meta-whatsapp', [MetaWhatsAppSettingsController::class, 'disconnect'])->middleware('can:manage-tenant')->name('settings.connections.meta-whatsapp.destroy');
    Route::post('settings/workspaces', [SettingsController::class, 'storeWorkspace'])->middleware('can:manage-tenant')->name('settings.workspaces.store');
    Route::post('settings/connections/blinkit', [SettingsController::class, 'connectBlinkit'])->middleware('can:manage-tenant')->name('settings.connections.blinkit');
    Route::post('settings/connections/report-feed', [SettingsController::class, 'enableReportConnection'])->middleware('can:manage-tenant')->name('settings.connections.report');
    Route::post('settings/connections/{connection}/test', [SettingsController::class, 'testBlinkitConnection'])->middleware('can:manage-tenant')->name('settings.connections.test');
    Route::delete('settings/connections/{connection}', [SettingsController::class, 'disconnect'])->middleware('can:manage-tenant')->name('settings.connections.destroy');

    Route::get('billing', [SettingsController::class, 'billing'])->name('billing');
    Route::post('billing/plan', [SettingsController::class, 'changePlan'])->middleware('can:manage-billing')->name('billing.plan');
    Route::post('billing/razorpay/order', [RazorpayBillingController::class, 'createOrder'])->middleware('can:manage-billing')->name('billing.razorpay.order');
    Route::post('billing/razorpay/verify', [RazorpayBillingController::class, 'verify'])->middleware('can:manage-billing')->name('billing.razorpay.verify');

    Route::get('support', [SupportController::class, 'index'])->name('support.index');
    Route::post('support', [SupportController::class, 'store'])->name('support.store');
    Route::get('support/{ticket}', [SupportController::class, 'show'])->name('support.show');
    Route::post('support/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply');
});

/*
|--------------------------------------------------------------------------
| Superadmin — manage all clients
|--------------------------------------------------------------------------
*/

Route::prefix('superadmin')->name('superadmin.')->middleware(['auth', 'superadmin'])->group(function () {

    Route::get('/', fn () => redirect()->route('superadmin.dashboard'));
    Route::get('dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

    // Public-site enquiries and editorial content
    Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
    Route::patch('leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::get('blog', [BlogPostController::class, 'index'])->name('blog.index');
    Route::get('blog/create', [BlogPostController::class, 'create'])->name('blog.create');
    Route::post('blog', [BlogPostController::class, 'store'])->name('blog.store');
    Route::get('blog/{post}/edit', [BlogPostController::class, 'edit'])->name('blog.edit');
    Route::put('blog/{post}', [BlogPostController::class, 'update'])->name('blog.update');
    Route::delete('blog/{post}', [BlogPostController::class, 'destroy'])->name('blog.destroy');

    // Client lifecycle
    Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('clients/create', [ClientController::class, 'create'])->name('clients.create');
    Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::patch('clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::delete('clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

    Route::patch('clients/{client}/plan', [ClientController::class, 'updatePlan'])->name('clients.plan');
    Route::patch('clients/{client}/entitlements', [ClientController::class, 'updateEntitlements'])->name('clients.entitlements');
    Route::post('clients/{client}/suspend', [ClientController::class, 'suspend'])->name('clients.suspend');
    Route::post('clients/{client}/reactivate', [ClientController::class, 'reactivate'])->name('clients.reactivate');
    Route::post('clients/{client}/impersonate', [ClientController::class, 'impersonate'])->name('clients.impersonate');

    Route::post('clients/{client}/users', [ClientController::class, 'storeUser'])->name('clients.users.store');
    Route::patch('clients/{client}/users/{user}/toggle', [ClientController::class, 'toggleUser'])->scopeBindings()->name('clients.users.toggle');
    Route::post('clients/{client}/workspaces', [ClientController::class, 'storeWorkspace'])->name('clients.workspaces.store');
    Route::post('clients/{client}/invoices', [ClientController::class, 'issueInvoice'])->name('clients.invoices.store');
    Route::post('clients/{client}/invoices/{invoice}/paid', [ClientController::class, 'markInvoicePaid'])->scopeBindings()->name('clients.invoices.paid');

    // Platform operations
    Route::get('audit', [OperationsController::class, 'audit'])->name('audit');
    Route::get('support', [OperationsController::class, 'support'])->name('support.index');
    Route::get('support/{ticket}', [OperationsController::class, 'showTicket'])->name('support.show');
    Route::post('support/{ticket}/reply', [OperationsController::class, 'replyTicket'])->name('support.reply');
    Route::get('announcements', [OperationsController::class, 'announcements'])->name('announcements');
    Route::post('announcements', [OperationsController::class, 'storeAnnouncement'])->name('announcements.store');
    Route::delete('announcements/{announcement}', [OperationsController::class, 'destroyAnnouncement'])->name('announcements.destroy');
    Route::get('jobs', [OperationsController::class, 'jobs'])->name('jobs');
    Route::post('jobs/{job}/retry', [OperationsController::class, 'retryJob'])->name('jobs.retry');
    Route::get('ai-settings', [AiSettingsController::class, 'edit'])->name('ai-settings');
    Route::put('ai-settings', [AiSettingsController::class, 'update'])->name('ai-settings.update');
    Route::get('billing/razorpay', [RazorpaySettingsController::class, 'edit'])->name('billing.razorpay');
    Route::put('billing/razorpay', [RazorpaySettingsController::class, 'update'])->name('billing.razorpay.update');
    Route::get('feature-flags', [OperationsController::class, 'featureFlags'])->name('feature-flags');
    Route::patch('feature-flags/{flag}', [OperationsController::class, 'toggleFlag'])->name('feature-flags.toggle');
});
