<?php

use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\ApiKeyController as AdminApiKeyController;
use App\Http\Controllers\Admin\CatalogueController as AdminCatalogueController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\LogController as AdminLogController;
use App\Http\Controllers\Admin\MappingController as AdminMappingController;
use App\Http\Controllers\Admin\OnboardingController as AdminOnboardingController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OverviewController as AdminOverviewController;
use App\Http\Controllers\Admin\PricingController as AdminPricingController;
use App\Http\Controllers\Admin\ProviderController as AdminProviderController;
use App\Http\Controllers\Admin\RoutingController as AdminRoutingController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Admin\WalletController as AdminWalletController;
use App\Http\Controllers\Dashboard\AccountController;
use App\Http\Controllers\Dashboard\AnalyticsController;
use App\Http\Controllers\Dashboard\ApiKeyController;
use App\Http\Controllers\Dashboard\CatalogueController;
use App\Http\Controllers\Dashboard\DocsController;
use App\Http\Controllers\Dashboard\NotificationController;
use App\Http\Controllers\Dashboard\OnboardingController as DashboardOnboardingController;
use App\Http\Controllers\Dashboard\OverviewController;
use App\Http\Controllers\Dashboard\PlaygroundController;
use App\Http\Controllers\Dashboard\SupportController;
use App\Http\Controllers\Dashboard\TeamController;
use App\Http\Controllers\Dashboard\TransactionController;
use App\Http\Controllers\Dashboard\WalletController;
use App\Http\Controllers\Dashboard\WebhookController;
use App\Models\ApiService;
use App\Models\ApiCategory;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public marketing pages (PRD §17: home, pricing, docs)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/pricing', function () {
    $services = ApiService::where('status', 'enabled')->with('category')->orderBy('name')->get();

    return view('pricing', compact('services'));
})->name('pricing');

Route::get('/docs', function () {
    return view('docs');
})->name('docs.public');

/*
|--------------------------------------------------------------------------
| Customer dashboard (PRD §8)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->prefix('dashboard')->name('dashboard.')->group(function () {
    // Overview + catalogue + keys
    Route::get('/', [OverviewController::class, 'index'])->name('overview');
    Route::get('/catalogue', [CatalogueController::class, 'index'])->name('catalogue.index');
    Route::get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
    Route::post('/api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
    Route::delete('/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('api-keys.destroy');

    // Documentation + playground (§8.3, §8.4)
    Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
    Route::get('/playground', [PlaygroundController::class, 'index'])->name('playground.index');
    Route::post('/playground', [PlaygroundController::class, 'run'])->name('playground.run');

    // Wallet + transactions (§8.7, §8.8)
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet/add-funds', [WalletController::class, 'addFunds'])->name('wallet.addFunds');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');

    // Analytics, webhooks, team, notifications, support (§8.6, §8.9–8.11)
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/webhooks', [WebhookController::class, 'index'])->name('webhooks.index');
    Route::post('/webhooks', [WebhookController::class, 'store'])->name('webhooks.store');
    Route::put('/webhooks/{webhook}', [WebhookController::class, 'update'])->name('webhooks.update');
    Route::delete('/webhooks/{webhook}', [WebhookController::class, 'destroy'])->name('webhooks.destroy');
    Route::post('/webhooks/{webhook}/test', [WebhookController::class, 'test'])->name('webhooks.test');
    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::post('/team', [TeamController::class, 'store'])->name('team.store');
    Route::put('/team/{user}', [TeamController::class, 'update'])->name('team.update');
    Route::delete('/team/{user}', [TeamController::class, 'destroy'])->name('team.destroy');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::post('/support', [SupportController::class, 'submit'])->name('support.submit');

    // Account settings (§8.12)
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');

    // Client KYC onboarding wizard — the core product journey
    Route::get('/onboarding', [DashboardOnboardingController::class, 'index'])->name('onboarding.index');
    Route::get('/onboarding/create', [DashboardOnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('/onboarding', [DashboardOnboardingController::class, 'store'])->name('onboarding.store');
    Route::get('/onboarding/{application}/edit', [DashboardOnboardingController::class, 'edit'])->name('onboarding.edit');
    Route::put('/onboarding/{application}', [DashboardOnboardingController::class, 'update'])->name('onboarding.update');
    Route::post('/onboarding/{application}/submit', [DashboardOnboardingController::class, 'submit'])->name('onboarding.submit');
    Route::post('/onboarding/{application}/resubmit', [DashboardOnboardingController::class, 'resubmit'])->name('onboarding.resubmit');
    Route::delete('/onboarding/{application}', [DashboardOnboardingController::class, 'destroy'])->name('onboarding.destroy');
    Route::get('/onboarding/{application}/documents/{document}', [DashboardOnboardingController::class, 'download'])->name('onboarding.document');
    Route::get('/onboarding/{application}', [DashboardOnboardingController::class, 'show'])->name('onboarding.show');
});

/*
|--------------------------------------------------------------------------
| Admin console (PRD §7) — RBAC per screen
|--------------------------------------------------------------------------
| super_admin: everything. operations: providers/mappings/routing/catalogue/
| transactions/logs/analytics/notifications — NO pricing. finance: pricing,
| wallets, transactions, api keys, analytics — NO routing/provider edits.
*/

Route::middleware(['auth', 'role:super_admin|operations_manager|finance_manager'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminOverviewController::class, 'index'])->name('overview');

        // Customers (§7.7) — all staff
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{organisation}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{organisation}', [CustomerController::class, 'update'])->name('customers.update');

        // Transactions + logs + analytics + notifications (§7.10–7.14) — all staff
        Route::get('/transactions', [AdminTransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transactions/{transaction}/refund', [AdminTransactionController::class, 'refund'])->name('transactions.refund');
        Route::get('/logs', [AdminLogController::class, 'index'])->name('logs.index');
        Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
    });

// Providers, catalogue, mapping, routing (§7.2–7.5): super_admin + operations
Route::middleware(['auth', 'role:super_admin|operations_manager'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Client onboarding review queue
        Route::get('/onboarding', [AdminOnboardingController::class, 'index'])->name('onboarding.index');
        Route::get('/onboarding/{application}/documents/{document}', [AdminOnboardingController::class, 'download'])->name('onboarding.document');
        Route::post('/onboarding/{application}/status', [AdminOnboardingController::class, 'updateStatus'])->name('onboarding.status');
        Route::get('/onboarding/{application}', [AdminOnboardingController::class, 'show'])->name('onboarding.show');

        Route::get('/providers', [AdminProviderController::class, 'index'])->name('providers.index');
        Route::put('/providers/{provider}', [AdminProviderController::class, 'update'])->name('providers.update');
        Route::post('/providers/{provider}/test', [AdminProviderController::class, 'test'])->name('providers.test');
        Route::get('/catalogue', [AdminCatalogueController::class, 'index'])->name('catalogue.index');
        Route::put('/catalogue/{apiService}', [AdminCatalogueController::class, 'update'])->name('catalogue.update');
        Route::get('/mappings', [AdminMappingController::class, 'index'])->name('mappings.index');
        Route::put('/mappings/{mapping}', [AdminMappingController::class, 'update'])->name('mappings.update');
        Route::post('/mappings/{mapping}/toggle', [AdminMappingController::class, 'toggle'])->name('mappings.toggle');
        Route::get('/routing', [AdminRoutingController::class, 'index'])->name('routing.index');
        Route::put('/routing/{serviceId}', [AdminRoutingController::class, 'update'])->name('routing.update');
    });

// Credential vault: super_admin only (PRD §2A / §11)
Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/providers/{provider}/credentials', [AdminProviderController::class, 'credentials'])->name('providers.credentials');
    });

// Pricing (§7.6): super_admin + finance_manager — operations never sees margins
Route::middleware(['auth', 'role:super_admin|finance_manager'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/pricing', [AdminPricingController::class, 'index'])->name('pricing.index');
        Route::post('/pricing', [AdminPricingController::class, 'store'])->name('pricing.store');
        Route::delete('/pricing/{rule}', [AdminPricingController::class, 'destroy'])->name('pricing.destroy');
        Route::post('/pricing/preview', [AdminPricingController::class, 'preview'])->name('pricing.preview');
    });

// Wallets + API keys (§7.8–7.9): super_admin + finance_manager
Route::middleware(['auth', 'role:super_admin|finance_manager'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/wallets', [AdminWalletController::class, 'index'])->name('wallet.index');
        Route::post('/wallets/{organisation}/adjust', [AdminWalletController::class, 'adjust'])->name('wallet.adjust');
        Route::get('/api-keys', [AdminApiKeyController::class, 'index'])->name('api-keys.index');
        Route::post('/api-keys/{apiKey}/revoke', [AdminApiKeyController::class, 'revoke'])->name('api-keys.revoke');
    });

// Team + settings (§7.14–7.15): super_admin only
Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/team', [AdminTeamController::class, 'index'])->name('team.index');
        Route::post('/team', [AdminTeamController::class, 'store'])->name('team.store');
        Route::put('/team/{user}/role', [AdminTeamController::class, 'updateRole'])->name('team.update-role');
        Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    });
