<?php

use App\Http\Controllers\CommerceController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PanelContextController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TaxController;
use Illuminate\Support\Facades\Route;

Route::get('/shop/{slug}', [ShopController::class, 'show'])->name('shop.show');
Route::post('/shop/{slug}/checkout', [ShopController::class, 'checkout'])->name('shop.checkout');
Route::post('/shop/{slug}/tickets', [ShopController::class, 'ticket'])->name('shop.ticket');

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'panel.role:admin', 'panel.context:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [PanelController::class, 'dashboard'])->name('dashboard');
    Route::post('/context', [PanelContextController::class, 'switch'])->name('context');
    Route::post('/module', [PanelContextController::class, 'switchModule'])->name('module');
    Route::post('/tenants', [MarketplaceController::class, 'storeTenant'])->name('tenants.store');
    Route::post('/settings', [MarketplaceController::class, 'updateBusiness'])->name('settings.update');
    Route::post('/stores', [MarketplaceController::class, 'storeVendor'])->name('stores.store');
    Route::post('/stores/{vendor}/status', [OperationsController::class, 'updateVendorStatus'])->name('stores.status');
    Route::post('/zones', [OperationsController::class, 'storeZone'])->name('zones.store');
    Route::post('/zones/{zone}/update', [OperationsController::class, 'updateZone'])->name('zones.update');
    Route::post('/zones/{zone}/delete', [OperationsController::class, 'destroyZone'])->name('zones.delete');
    Route::post('/zones/{zone}/default', [OperationsController::class, 'defaultZone'])->name('zones.default');
    Route::post('/zones/{zone}/status', [OperationsController::class, 'statusZone'])->name('zones.status');
    Route::post('/modules/{module}/zones', [OperationsController::class, 'assignModuleZones'])->name('modules.zones');
    Route::post('/modules/{module}', [OperationsController::class, 'updateModule'])->name('modules.update');
    Route::post('/stores/{vendor}/zones', [OperationsController::class, 'assignStoreZones'])->name('stores.zones');
    Route::post('/modules', [OperationsController::class, 'toggleModule'])->name('modules.toggle');
    Route::post('/business-modules', [PanelContextController::class, 'storeModule'])->name('business-modules.store');
    Route::post('/categories', [OperationsController::class, 'storeCategory'])->name('categories.store');
    Route::post('/addresses', [RecordController::class, 'storeAddress'])->name('addresses.store');
    Route::post('/withdrawals', [RecordController::class, 'storeWithdrawal'])->name('withdrawals.store');
    Route::post('/refunds', [RecordController::class, 'storeRefund'])->name('refunds.store');
    Route::post('/product-addons', [RecordController::class, 'storeAddon'])->name('addons.store');
    Route::post('/product-variations', [RecordController::class, 'storeVariation'])->name('variations.store');
    Route::post('/branches', [OperationsController::class, 'storeBranch'])->name('branches.store');
    Route::post('/taxes', [TaxController::class, 'store'])->name('taxes.store');
    Route::post('/taxes/setup', [TaxController::class, 'updateSetup'])->name('taxes.setup');
    Route::post('/taxes/{taxTemplate}', [TaxController::class, 'destroy'])->name('taxes.destroy');
    Route::post('/taxes/{taxTemplate}/update', [TaxController::class, 'update'])->name('taxes.update');
    Route::post('/taxes/{taxTemplate}/status', [TaxController::class, 'status'])->name('taxes.status');
    Route::post('/currencies', [TaxController::class, 'storeCurrency'])->name('currencies.store');
    Route::post('/currencies/{currency}/update', [TaxController::class, 'updateCurrency'])->name('currencies.update');
    Route::post('/currencies/{currency}/status', [TaxController::class, 'currencyStatus'])->name('currencies.status');
    Route::post('/staff', [OperationsController::class, 'storeStaff'])->name('staff.store');
    Route::post('/products', [OperationsController::class, 'storeProduct'])->name('products.store');
    Route::post('/products/{product}/approve', [OperationsController::class, 'approveProduct'])->name('products.approve');
    Route::post('/stock', [CommerceController::class, 'receive'])->name('stock.receive');
    Route::post('/orders/{order}/capture', [CommerceController::class, 'capture'])->name('orders.capture');
    Route::post('/orders/{order}/cancel', [CommerceController::class, 'cancel'])->name('orders.cancel');
    Route::post('/suborders/{suborder}/fulfil', [CommerceController::class, 'advanceFulfilment'])->name('suborders.fulfil');
    Route::post('/coupons', [CommerceController::class, 'storeCoupon'])->name('coupons.store');
    Route::post('/campaigns', [CommerceController::class, 'storeCampaign'])->name('campaigns.store');
    Route::post('/campaigns/{campaign}/status', [CommerceController::class, 'campaignStatus'])->name('campaigns.status');
    Route::post('/banners', [CommerceController::class, 'storeBanner'])->name('banners.store');
    Route::post('/plans', [CommerceController::class, 'storePlan'])->name('plans.store');
    Route::post('/subscriptions', [CommerceController::class, 'subscribe'])->name('subscriptions.store');
    Route::post('/riders', [CommerceController::class, 'storeRider'])->name('riders.store');
    Route::post('/plans/{plan}/update', [CommerceController::class, 'updatePlan'])->name('plans.update');
    Route::post('/plans/{plan}/status', [CommerceController::class, 'planStatus'])->name('plans.status');
    Route::post('/plans/{plan}/delete', [CommerceController::class, 'destroyPlan'])->name('plans.delete');
    Route::post('/subscription-settings', [CommerceController::class, 'updateSubscriptionSetting'])->name('subscription-settings.update');
    Route::post('/assignments', [CommerceController::class, 'assignRider'])->name('assignments.store');
    Route::post('/tickets/{ticket}/close', [CommerceController::class, 'closeTicket'])->name('tickets.close');
    Route::post('/profile', [PanelController::class, 'updateProfile'])->name('profile.update');
    Route::post('/third-party', [PanelController::class, 'updateThirdParty'])->name('third-party.update');
    Route::post('/third-party/map-test', [PanelController::class, 'testMapKey'])->name('third-party.map-test');
    Route::post('/third-party/map-autocomplete', [PanelController::class, 'mapAutocomplete'])->name('third-party.map-autocomplete');
    Route::post('/third-party/map-place', [PanelController::class, 'mapPlace'])->name('third-party.map-place');
    Route::post('/third-party/map-test-record', [PanelController::class, 'rememberMapTest'])->name('third-party.map-test-record');
    Route::get('/{page}', [PanelController::class, 'page'])->name('page');
});

Route::middleware(['auth', 'panel.role:vendor', 'panel.context:vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/', [PanelController::class, 'dashboard'])->name('dashboard');
    Route::post('/branches', [OperationsController::class, 'storeBranch'])->name('branches.store');
    Route::post('/staff', [OperationsController::class, 'storeStaff'])->name('staff.store');
    Route::post('/products', [OperationsController::class, 'storeProduct'])->name('products.store');
    Route::post('/stock', [CommerceController::class, 'receive'])->name('stock.receive');
    Route::post('/orders/{order}/cancel', [CommerceController::class, 'cancel'])->name('orders.cancel');
    Route::post('/suborders/{suborder}/fulfil', [CommerceController::class, 'advanceFulfilment'])->name('suborders.fulfil');
    Route::post('/riders', [CommerceController::class, 'storeRider'])->name('riders.store');
    Route::post('/profile', [PanelController::class, 'updateProfile'])->name('profile.update');
    Route::get('/{page}', [PanelController::class, 'page'])->name('page');
});
