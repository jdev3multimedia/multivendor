<?php

namespace App\Http\Controllers;

use App\Domain\Promotions\Models\Coupon;
use App\Domain\Delivery\Models\DeliveryAssignment;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Locale\Models\Country;
use App\Domain\Locale\Models\Currency;
use App\Domain\Locale\Models\Language;
use App\Domain\Payments\Models\Commission;
use App\Domain\Payments\Models\Invoice;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Models\Settlement;
use App\Domain\Payments\Models\Wallet;
use App\Domain\Promotions\Models\Banner;
use App\Domain\Promotions\Models\Campaign;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderSuborder;
use App\Domain\Delivery\Models\Rider;
use App\Domain\Subscriptions\Models\SubscriptionPlan;
use App\Domain\Subscriptions\Models\SubscriptionSetting;
use App\Domain\Support\Models\SupportTicket;
use App\Domain\Tax\Models\TaxSetup;
use App\Domain\Tax\Models\TaxTemplate;
use App\Domain\Subscriptions\Models\TenantSubscription;
use Illuminate\Support\Facades\DB;
use App\Domain\Audit\Models\AuditEvent;
use App\Domain\Stores\Models\Branch;
use App\Domain\Modules\Models\BusinessModule;
use App\Domain\Categories\Models\Category;
use App\Domain\Products\Models\Product;
use App\Domain\Products\Models\ProductAddon;
use App\Domain\Products\Models\ProductVariation;
use App\Domain\Refunds\Models\Refund;
use App\Domain\Audit\AuditLog;
use App\Domain\Settings\Models\Setting;
use App\Domain\Settings\ThirdPartyConfig;
use App\Domain\Customers\Models\Address;
use App\Domain\Payments\Models\Withdrawal;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Tenants\Models\TenantModule;
use App\Domain\Stores\Models\Vendor;
use App\Domain\Zones\Models\Zone;
use App\Panels\PanelCatalog;
use App\Panels\PhoneSettings;
use App\Domain\Tenants\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PanelController extends Controller
{
    public function dashboard(Request $request, TenantContext $context): View|RedirectResponse
    {
        $panel = $request->routeIs('vendor.*') ? 'vendor' : 'admin';
        $tenant = $context->get();
        $user = $request->user();
        if ($panel === 'admin' && $tenant === null && $user->is_platform_admin) {
            $tenant = Tenant::defaultForAdmin();
        }

        if ($panel === 'admin' && $request->session()->get('acting_context') === 'dispatch' && $request->session()->get('acting_module_id') === null) {
            return redirect()->route('admin.page', 'dispatch');
        }

        if ($panel === 'admin' && $request->session()->get('acting_module_id') === null) {
            return redirect()->route('admin.page', 'settings');
        }

        $module = $panel === 'admin'
            ? BusinessModule::query()->find($request->session()->get('acting_module_id'))
            : null;

        $metrics = [];
        if ($panel === 'vendor' && $tenant) {
            $metrics = [
                ['label' => 'Stores', 'value' => Vendor::query()->where('tenant_id', $tenant->id)->count()],
                ['label' => 'Staff memberships', 'value' => $tenant->memberships()->count()],
            ];
        } elseif ($tenant) {
            $metrics = $this->moduleMetrics($tenant->id);
        } elseif ($user->is_platform_admin) {
            $metrics = [
                ['label' => 'Marketplaces', 'value' => Tenant::query()->count()],
                ['label' => 'Stores', 'value' => Vendor::query()->count()],
            ];
        }

        $range = (int) $request->query('range', 30);
        if (! in_array($range, [7, 30, 90], true)) {
            $range = 30;
        }

        $series = [];
        $orders = null;
        if ($tenant && $panel === 'admin') {
            $series = $this->orderSeries($tenant->id, $range);
            $orders = $this->paginateList(
                Order::query()->where('tenant_id', $tenant->id)->latest('id'),
                $request,
                ['number', 'customer_name', 'status'],
            );
        }

        return view('panels.dashboard', [
            'title' => 'Dashboard',
            'metrics' => $metrics,
            'moduleName' => $module?->name,
            'series' => $series,
            'range' => $range,
            'orders' => $orders,
            'steps' => $panel === 'admin' ? $this->moduleJourneySteps($tenant) : [],
            'navGroups' => PanelCatalog::groups($panel, $user),
        ]);
    }

    public function page(Request $request, string $page, TenantContext $context): View|StreamedResponse|RedirectResponse
    {
        $panel = $request->routeIs('vendor.*') ? 'vendor' : 'admin';
        $definition = PanelCatalog::find($panel, $page);
        if ($definition === null) {
            abort(404);
        }

        $user = $request->user();
        if ($definition['platform'] && ! $user->is_platform_admin) {
            abort(403);
        }

        $tenant = $context->get();
        $navGroups = PanelCatalog::groups($panel, $user);

        if ($panel === 'admin' && $user->is_platform_admin && $request->session()->get('acting_module_id') === null && ! in_array($page, PanelCatalog::platformPages(), true)) {
            return redirect()->route('admin.page', 'settings');
        }

        if ($definition['needsTenant'] && $tenant === null && ! in_array($page, ['zones', 'modules'], true)) {
            $tenant = Tenant::defaultForAdmin();
            if ($tenant !== null) {
                $context->set($tenant);
                $request->attributes->set('panel_tenant', $tenant);
            }
        }
        if ($tenant !== null) {
            view()->share('currentTenant', $tenant);
        }

        $data = [
            'title' => match ($page) {
                'profile' => __('profile.title'),
                'login-setup' => __('login.title'),
                default => $definition['title'],
            },
            'pageKey' => $page,
            'navGroups' => $navGroups,
            'tenants' => collect(),
            'vendors' => collect(),
        ];

        if ($page === 'tenants' && $panel === 'admin') {
            $query = Tenant::query()->withCount('vendors')->orderBy('name');
            $data['tenants'] = $this->paginateList($query, $request, ['name', 'slug']);
            $data['rows'] = $data['tenants'];

            return view('panels.pages.tenants', $data);
        }

        if ($page === 'stores' && $panel === 'admin' && $tenant) {
            $query = Vendor::query()->where('tenant_id', $tenant->id)->with('zones:id,name')->withCount('suborders')->orderBy('name');
            $data['vendors'] = $this->paginateList($query, $request, ['name', 'slug'], 'status');
            $data['rows'] = $data['vendors'];
            $data['zoneChoices'] = Zone::query()->where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name']);

            return view('panels.pages.stores', $data);
        }

        if ($page === 'store' && $panel === 'vendor') {
            return view('panels.pages.vendor-store', $data);
        }

        $config = $panel === 'admin' ? $this->configDefinition($page) : null;
        if ($config !== null) {
            $data['configTab'] = $config['tab'];
            $data['configIntro'] = $config['intro'];
            $data['configFields'] = $config['fields'];
            $data['configSaved'] = ThirdPartyConfig::get($config['tab']);

            return view('panels.pages.config', $data);
        }

        $handled = $this->handledPage($panel, $page, $tenant, $request);
        if ($handled !== null) {
            $payload = array_merge($data, $this->pageData($panel, $page, $tenant, $request));
            if ($request->query('export') === 'csv' && isset($payload['orders'])) {
                return $this->exportOrders($payload['orders']);
            }

            return view($handled, $payload);
        }

        return view('panels.module', $data);
    }

    /**
     * @return array{tab: string, intro: string, fields: list<array{0: string, 1: string, 2: string}>}|null
     */
    private function configDefinition(string $page): ?array
    {
        return match ($page) {
            'email-templates' => [
                'tab' => 'email',
                'intro' => 'Sender details for outgoing email.',
                'fields' => [
                    ['from_name', 'From name', 'text'],
                    ['from_email', 'From email', 'email'],
                    ['reply_to', 'Reply-to', 'email'],
                ],
            ],
            'page-meta' => [
                'tab' => 'page_meta',
                'intro' => 'Default title and description for public pages.',
                'fields' => [
                    ['meta_title', 'Title', 'text'],
                    ['meta_description', 'Description', 'textarea'],
                ],
            ],
            'app-settings' => [
                'tab' => 'app',
                'intro' => 'Name and support contact shown in the customer app.',
                'fields' => [
                    ['app_name', 'App name', 'text'],
                    ['support_email', 'Support email', 'email'],
                ],
            ],
            'websocket' => [
                'tab' => 'websocket',
                'intro' => 'Connection details for live updates.',
                'fields' => [
                    ['host', 'Host', 'text'],
                    ['port', 'Port', 'text'],
                    ['app_key', 'App key', 'text'],
                ],
            ],
            'notification-channels' => [
                'tab' => 'channels',
                'intro' => 'Which channels can send a notification. Use active or inactive.',
                'fields' => [
                    ['mail_status', 'Email', 'text'],
                    ['sms_status', 'SMS', 'text'],
                    ['push_status', 'Push', 'text'],
                ],
            ],
            'firebase-notification' => [
                'tab' => 'firebase',
                'intro' => 'Firebase credentials used for push notifications.',
                'fields' => [
                    ['server_key', 'Server key', 'text'],
                    ['sender_id', 'Sender id', 'text'],
                ],
            ],
            'payment-setup' => [
                'tab' => 'payment',
                'intro' => 'Gateway credentials. Charging still follows the payment ledger.',
                'fields' => [
                    ['provider', 'Provider', 'text'],
                    ['public_key', 'Public key', 'text'],
                    ['secret', 'Secret', 'password'],
                ],
            ],
            'analytics-script' => [
                'tab' => 'analytics',
                'intro' => 'Measurement id for the storefront.',
                'fields' => [
                    ['measurement_id', 'Measurement id', 'text'],
                ],
            ],
            'ai-setup' => [
                'tab' => 'ai',
                'intro' => 'Provider credentials for assistant features.',
                'fields' => [
                    ['provider', 'Provider', 'text'],
                    ['api_key', 'API key', 'password'],
                ],
            ],
            default => null,
        };
    }

    private function handledPage(string $panel, string $page, $tenant, Request $request): ?string
    {
        $map = [
            'admin.audit' => 'panels.pages.audit',
            'admin.users' => 'panels.pages.users',
            'admin.modules' => 'panels.pages.modules',
            'admin.zones' => 'panels.pages.zones',
            'admin.categories' => 'panels.pages.categories',
            'admin.create-taxes' => 'panels.pages.create-taxes',
            'admin.setup-taxes' => 'panels.pages.create-taxes',
            'admin.products' => 'panels.pages.products',
            'admin.approvals' => 'panels.pages.approvals',
            'admin.branches' => 'panels.pages.branches',
            'admin.staff' => 'panels.pages.staff',
            'admin.stock' => 'panels.pages.stock',
            'admin.refunds' => 'panels.pages.refunds',
            'admin.withdrawals' => 'panels.pages.withdrawals',
            'admin.addresses' => 'panels.pages.addresses',
            'admin.product-addons' => 'panels.pages.product-addons',
            'admin.product-variations' => 'panels.pages.product-variations',
            'admin.parent-orders' => 'panels.pages.orders',
            'admin.suborders' => 'panels.pages.orders',
            'admin.cancellations' => 'panels.pages.orders',
            'admin.coupons' => 'panels.pages.coupons',
            'admin.support' => 'panels.pages.support',
            'admin.plans' => 'panels.pages.plans',
            'admin.package-overview' => 'panels.pages.package-overview',
            'admin.subscribers' => 'panels.pages.subscribers',
            'admin.package-transactions' => 'panels.pages.package-transactions',
            'admin.billing' => 'panels.pages.billing',
            'admin.dispatch' => 'panels.pages.dispatch',
            'admin.riders' => 'panels.pages.dispatch',
            'admin.ledger' => 'panels.pages.ledger',
            'admin.crm' => 'panels.pages.customers',
            'admin.wallets' => 'panels.pages.wallets',
            'admin.commissions' => 'panels.pages.commissions',
            'admin.settlements' => 'panels.pages.settlements',
            'admin.invoices' => 'panels.pages.invoices',
            'admin.campaigns' => 'panels.pages.campaigns',
            'admin.ads' => 'panels.pages.banners',
            'admin.reports' => 'panels.pages.reports',
            'admin.health' => 'panels.pages.health',
            'admin.settings' => 'panels.pages.settings',
            'admin.profile' => 'panels.pages.profile',
            'vendor.profile' => 'panels.pages.profile',
            'admin.third-party' => 'panels.pages.third-party',
            'admin.firebase-notification' => 'panels.pages.third-party',
            'admin.payment-setup' => 'panels.pages.third-party',
            'admin.analytics-script' => 'panels.pages.third-party',
            'admin.ai-setup' => 'panels.pages.third-party',
            'admin.language-setup' => 'panels.pages.third-party',
            'admin.login-setup' => 'panels.pages.login',
            'admin.language-setup' => 'panels.pages.locale',
            'vendor.products' => 'panels.pages.products',
            'vendor.branches' => 'panels.pages.branches',
            'vendor.staff' => 'panels.pages.staff',
            'vendor.stock' => 'panels.pages.stock',
            'vendor.suborders' => 'panels.pages.orders',
            'vendor.riders' => 'panels.pages.dispatch',
        ];

        return $map[$panel.'.'.$page] ?? null;
    }

    /**
     * @return list<array{label: string, value: int, hint: string, trend: int|null}>
     */
    private function moduleMetrics(int $tenantId): array
    {
        return [
            [
                'label' => 'Orders',
                'value' => Order::query()->where('tenant_id', $tenantId)->count(),
                'hint' => 'Compared with the previous 30 days',
                'trend' => $this->orderTrend($tenantId),
            ],
            [
                'label' => 'Products',
                'value' => Product::query()->where('tenant_id', $tenantId)->count(),
                'hint' => 'Catalog items in this marketplace',
                'trend' => null,
            ],
            [
                'label' => 'Stores',
                'value' => Vendor::query()->where('tenant_id', $tenantId)->count(),
                'hint' => 'Vendors selling in this marketplace',
                'trend' => null,
            ],
            [
                'label' => 'Open orders',
                'value' => Order::query()->where('tenant_id', $tenantId)->whereNotIn('status', ['fulfilled', 'completed', 'cancelled'])->count(),
                'hint' => 'Still moving through fulfilment',
                'trend' => null,
            ],
        ];
    }

    private function orderTrend(int $tenantId): ?int
    {
        $currentStart = now()->subDays(30);
        $previousStart = now()->subDays(60);
        $current = Order::query()->where('tenant_id', $tenantId)->where('created_at', '>=', $currentStart)->count();
        $previous = Order::query()->where('tenant_id', $tenantId)->where('created_at', '>=', $previousStart)->where('created_at', '<', $currentStart)->count();
        if ($previous === 0) {
            return $current === 0 ? 0 : null;
        }

        return (int) round((($current - $previous) / $previous) * 100);
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    private function orderSeries(int $tenantId, int $days): array
    {
        $start = now()->startOfDay()->subDays($days - 1);
        $counts = Order::query()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', $start)
            ->get(['created_at'])
            ->countBy(fn (Order $order) => $order->created_at->toDateString());

        $points = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $points[] = [
                'label' => $day->format('M j'),
                'value' => (int) ($counts[$day->toDateString()] ?? 0),
            ];
        }

        return $points;
    }

    /**
     * @return list<array{number: string, title: string, detail: string, metric: string, href: string}>
     */
    private function moduleJourneySteps(?Tenant $tenant): array
    {
        $id = $tenant?->id;
        $pendingStores = $id ? Vendor::query()->where('tenant_id', $id)->where('status', 'pending')->count() : 0;
        $openOrders = $id ? Order::query()->where('tenant_id', $id)->whereNotIn('status', ['fulfilled', 'completed', 'cancelled'])->count() : 0;
        $customers = $id ? (int) Order::query()->where('tenant_id', $id)->distinct()->count('customer_email') : 0;
        $ledger = $id ? LedgerEntry::query()->where('tenant_id', $id)->count() : 0;
        $campaigns = $id ? Campaign::query()->where('tenant_id', $id)->count() : 0;

        return [
            ['number' => '1', 'title' => 'Stores', 'detail' => 'Review store applications and approve or suspend them.', 'metric' => $pendingStores.' pending', 'href' => route('admin.page', 'stores')],
            ['number' => '2', 'title' => 'Orders', 'detail' => 'Orders, refunds, and withdrawals for this module.', 'metric' => $openOrders.' open', 'href' => route('admin.page', 'parent-orders')],
            ['number' => '3', 'title' => 'Customers', 'detail' => 'Customer accounts, support tickets, and wallet balances.', 'metric' => $customers.' customers', 'href' => route('admin.page', 'crm')],
            ['number' => '4', 'title' => 'Finance', 'detail' => 'Ledger, commissions, settlements, and invoices.', 'metric' => $ledger.' ledger lines', 'href' => route('admin.page', 'ledger')],
            ['number' => '5', 'title' => 'Growth', 'detail' => 'Coupons, campaigns, and banners.', 'metric' => $campaigns.' campaigns', 'href' => route('admin.page', 'campaigns')],
            ['number' => '6', 'title' => 'Reports', 'detail' => 'Orders, stores, tickets, and paid totals by currency.', 'metric' => 'Reports', 'href' => route('admin.page', 'reports')],
        ];
    }

    private function pageData(string $panel, string $page, $tenant, Request $request): array
    {
        $vendor = $request->attributes->get('panel_vendor');
        $data = [];

        if ($page === 'settings') {
            $sections = ['business', 'payment', 'vendor', 'order', 'refund', 'deliveryman', 'customer', 'priority', 'disbursement', 'messages'];
            $section = (string) $request->query('section', 'business');
            if (! in_array($section, $sections, true)) {
                $section = 'business';
            }
            $data['settingsSection'] = $section;
            $data['businessProfile'] = $tenant ? Setting::tenantValue($tenant->id, 'business.profile') : [];
            $data['businessSettings'] = $tenant && $section !== 'business'
                ? Setting::tenantValue($tenant->id, 'business.'.$section)
                : [];
            $data['mapKey'] = ThirdPartyConfig::get('map')['map_key'] ?? null;
            $data['settingModules'] = BusinessModule::query()->orderBy('name')->get();
            $data['enabled'] = $tenant
                ? TenantModule::query()->where('tenant_id', $tenant->id)->pluck('enabled', 'business_module_id')
                : collect();
        }

        if ($page === 'audit') {
            $query = AuditEvent::query()->with('actor')->latest('id');
            if ($tenant) {
                $query->where('tenant_id', $tenant->id);
            }
            $data['events'] = $this->paginateList($query, $request, ['action', 'entity_type']);
            $data['rows'] = $data['events'];
        }

        if ($page === 'users' && $tenant) {
            $memberships = TenantMembership::query()->with('user')->where('tenant_id', $tenant->id);
            $data['memberships'] = $this->paginateMemberships($memberships, $request);
            $data['rows'] = $data['memberships'];
        }

        if ($page === 'modules') {
            $catalog = BusinessModule::query()->orderBy('name')->get();
            $moduleTenant = $tenant ?? Tenant::query()->where('status', 'active')->orderBy('name')->first();
            $enabled = $moduleTenant
                ? TenantModule::query()->where('tenant_id', $moduleTenant->id)->pluck('enabled', 'business_module_id')
                : collect();
            $filter = (string) $request->query('status', 'all');
            $data['modules'] = $catalog->values();
            $data['rows'] = $data['modules'];
            $data['enabled'] = $enabled;
            $data['moduleFilter'] = $filter;
            $data['moduleStats'] = [
                'total' => $catalog->count(),
                'enabled' => $catalog->filter(fn ($module) => (bool) ($enabled[$module->id] ?? false))->count(),
                'stores' => Vendor::query()->when($tenant, fn ($query) => $query->where('tenant_id', $tenant->id))->count(),
            ];
            $zoneQuery = Zone::query()->orderBy('name');
            if ($tenant) {
                $zoneQuery->where('tenant_id', $tenant->id);
            }
            $data['zoneChoices'] = $zoneQuery->get(['id', 'name']);
            $data['moduleZones'] = DB::table('module_zone')
                ->whereIn('zone_id', $data['zoneChoices']->pluck('id'))
                ->get(['business_module_id', 'zone_id'])
                ->groupBy('business_module_id')
                ->map(fn ($rows) => $rows->pluck('zone_id')->all())
                ->all();
            $data['moduleStores'] = DB::table('module_vendor')
                ->when($tenant, fn ($query) => $query->whereIn('vendor_id', Vendor::query()->where('tenant_id', $tenant->id)->pluck('id')))
                ->select('business_module_id', DB::raw('count(*) as stores'))
                ->groupBy('business_module_id')
                ->pluck('stores', 'business_module_id');
            $data['moduleStoreNames'] = DB::table('module_vendor')
                ->join('vendors', 'vendors.id', '=', 'module_vendor.vendor_id')
                ->when($tenant, fn ($query) => $query->where('vendors.tenant_id', $tenant->id))
                ->orderBy('vendors.name')
                ->get(['module_vendor.business_module_id', 'vendors.id', 'vendors.name'])
                ->groupBy('business_module_id')
                ->map(fn ($rows) => $rows->map(fn ($row) => ['id' => (string) $row->id, 'name' => $row->name])->values()->all())
                ->all();
            $data['moduleVendors'] = Vendor::query()
                ->when($tenant, fn ($query) => $query->where('tenant_id', $tenant->id))
                ->orderBy('name')
                ->get(['id', 'name']);
            $edit = $request->query('edit');
            $data['moduleForm'] = null;
            if ($edit === 'new') {
                abort_unless($request->user()->is_platform_admin, 403);
                $data['moduleForm'] = new BusinessModule(['type' => 'grocery']);
            } elseif (is_string($edit) && $edit !== '') {
                $data['moduleForm'] = BusinessModule::query()->with(['zones:id', 'vendors:id'])->findOrFail($edit);
                $membership = $moduleTenant
                    ? TenantModule::query()->where('tenant_id', $moduleTenant->id)->where('business_module_id', $edit)->first()
                    : null;
                $data['moduleEnabled'] = (bool) ($membership->enabled ?? false);
                $data['moduleVisible'] = (bool) ($membership->visible ?? true);
            }
        }

        if ($page === 'zones') {
            $owned = Zone::query();
            if ($tenant) {
                $owned->where('tenant_id', $tenant->id);
            }
            $data['zoneStats'] = [
                'total' => (clone $owned)->count(),
                'active' => (clone $owned)->where('status', 'active')->count(),
                'inactive' => (clone $owned)->where('status', 'inactive')->count(),
                'area' => (float) (clone $owned)->sum('area_m2'),
            ];
            $list = Zone::query()->orderBy('name');
            if ($tenant) {
                $list->where('tenant_id', $tenant->id);
            }
            $data['zoneList'] = $list->get();
            $edit = $request->query('edit');
            $data['zoneForm'] = null;
            if ($edit === 'new') {
                $data['zoneForm'] = new Zone(['status' => 'active', 'color' => Zone::COLORS[1]]);
            } elseif (is_string($edit) && $edit !== '') {
                $zoneQuery = Zone::query();
                if ($tenant) {
                    $zoneQuery->where('tenant_id', $tenant->id);
                }
                $data['zoneForm'] = $zoneQuery->findOrFail($edit);
            }
            $data['mapKey'] = ThirdPartyConfig::get('map')['map_key'] ?? null;
        }

        if (in_array($page, ['categories', 'products', 'approvals'], true) && $tenant) {
            $data['categories'] = Category::query()->where('tenant_id', $tenant->id)->orderBy('name')->get();
            if ($page === 'categories') {
                $data['rows'] = $this->paginateList(
                    Category::query()->where('tenant_id', $tenant->id)->orderBy('name'),
                    $request,
                    ['name', 'slug'],
                );
            }
        }

        if (in_array($page, ['products', 'approvals', 'branches', 'staff'], true) && $tenant) {
            $vendors = Vendor::query()->where('tenant_id', $tenant->id)->orderBy('name');
            if ($vendor) {
                $vendors->where('id', $vendor->id);
            }
            $data['storeOptions'] = $vendors->get();
            $data['branches'] = Branch::query()->where('tenant_id', $tenant->id)
                ->when($vendor, fn ($query) => $query->where('vendor_id', $vendor->id))
                ->orderBy('name')->get();
        }

        if (in_array($page, ['products', 'approvals'], true) && $tenant) {
            $products = Product::query()->with(['vendor', 'category'])->where('tenant_id', $tenant->id);
            if ($vendor) {
                $products->where('vendor_id', $vendor->id);
            }
            if ($page === 'approvals') {
                $products->where('status', 'pending');
            }
            $data['products'] = $this->paginateList($products, $request, ['name', 'sku'], $page === 'products' ? 'status' : null);
            $data['rows'] = $data['products'];
        }

        if ($page === 'branches' && $tenant) {
            $branches = Branch::query()->where('tenant_id', $tenant->id)
                ->when($vendor, fn ($query) => $query->where('vendor_id', $vendor->id))
                ->orderBy('name');
            $data['rows'] = $this->paginateList($branches, $request, ['name'], 'status');
        }

        if ($page === 'staff' && $tenant) {
            $memberships = TenantMembership::query()->with('user')
                ->where('tenant_id', $tenant->id)
                ->where('role', 'vendor')
                ->when($vendor, fn ($query) => $query->where('vendor_id', $vendor->id));
            $data['memberships'] = $this->paginateMemberships($memberships, $request);
            $data['rows'] = $data['memberships'];
        }

        if ($page === 'stock' && $tenant) {
            $stock = InventoryItem::query()->with(['product', 'branch'])->where('tenant_id', $tenant->id)
                ->when($vendor, fn ($query) => $query->whereIn('branch_id', $vendor->branches()->pluck('id')));
            $search = trim((string) $request->query('q', ''));
            if ($search !== '') {
                $stock->whereHas('product', function ($product) use ($search) {
                    $product->where('name', 'like', '%'.$search.'%')->orWhere('sku', 'like', '%'.$search.'%');
                });
            }
            $data['stock'] = $stock->paginate(10)->withQueryString();
            $data['rows'] = $data['stock'];
            $data['products'] = Product::query()->where('tenant_id', $tenant->id)->when($vendor, fn ($query) => $query->where('vendor_id', $vendor->id))->get();
            $data['branches'] = Branch::query()->where('tenant_id', $tenant->id)->when($vendor, fn ($query) => $query->where('vendor_id', $vendor->id))->get();
        }

        if (in_array($page, ['parent-orders', 'suborders', 'cancellations'], true) && $tenant) {
            if ($page === 'suborders') {
                $suborders = OrderSuborder::query()->with(['order', 'items', 'vendor'])->where('tenant_id', $tenant->id)
                    ->when($vendor, fn ($query) => $query->where('vendor_id', $vendor->id))
                    ->latest('id');
                $search = trim((string) $request->query('q', ''));
                if ($search !== '') {
                    $suborders->whereHas('order', function ($order) use ($search) {
                        $order->where('number', 'like', '%'.$search.'%')->orWhere('customer_name', 'like', '%'.$search.'%');
                    });
                }
                $data['suborders'] = $suborders->paginate(10)->withQueryString();
                $data['rows'] = $data['suborders'];
            } else {
                $orders = Order::query()->with(['payment', 'suborders.items', 'suborders.vendor'])->where('tenant_id', $tenant->id)->latest('id');
                if ($page === 'cancellations') {
                    $orders->where('status', 'cancelled');
                }
                $data['metrics'] = [
                    ['label' => 'Orders', 'value' => (clone $orders)->count()],
                    ['label' => 'Unpaid', 'value' => (clone $orders)->where('status', 'pending_payment')->count()],
                    ['label' => 'Paid', 'value' => (clone $orders)->where('status', 'paid')->count()],
                    ['label' => 'Cancelled', 'value' => (clone $orders)->where('status', 'cancelled')->count()],
                ];
                $data['orders'] = $this->paginateList($orders, $request, ['number', 'customer_name', 'customer_email'], 'status');
                $data['rows'] = $data['orders'];
            }
        }

        if ($page === 'refunds' && $tenant) {
            $data['orderOptions'] = Order::query()->where('tenant_id', $tenant->id)->latest('id')->get(['id', 'number']);
            $data['refunds'] = Refund::query()->with('order')->where('tenant_id', $tenant->id)->latest('id')->paginate(10)->withQueryString();
            $data['rows'] = $data['refunds'];
        }
        if ($page === 'withdrawals' && $tenant) {
            $data['storeOptions'] = Vendor::query()->where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name']);
            $data['withdrawals'] = Withdrawal::query()->with('vendor')->where('tenant_id', $tenant->id)->latest('id')->paginate(10)->withQueryString();
            $data['rows'] = $data['withdrawals'];
        }
        if ($page === 'addresses' && $tenant) {
            $data['addresses'] = Address::query()->where('tenant_id', $tenant->id)->latest('id')->paginate(10)->withQueryString();
            $data['rows'] = $data['addresses'];
        }
        if ($page === 'product-addons' && $tenant) {
            $data['productOptions'] = Product::query()->where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name']);
            $data['addons'] = ProductAddon::query()->with('product')->where('tenant_id', $tenant->id)->latest('id')->paginate(10)->withQueryString();
            $data['rows'] = $data['addons'];
        }
        if ($page === 'product-variations' && $tenant) {
            $data['productOptions'] = Product::query()->where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name']);
            $data['variations'] = ProductVariation::query()->with('product')->where('tenant_id', $tenant->id)->latest('id')->paginate(10)->withQueryString();
            $data['rows'] = $data['variations'];
        }
        if ($page === 'coupons' && $tenant) {
            $data['coupons'] = $this->paginateList(
                Coupon::query()->where('tenant_id', $tenant->id)->orderBy('code'),
                $request,
                ['code'],
                'funding',
            );
            $data['rows'] = $data['coupons'];
        }
        if ($page === 'support' && $tenant) {
            $data['tickets'] = $this->paginateList(
                SupportTicket::query()->where('tenant_id', $tenant->id)->latest('id'),
                $request,
                ['subject', 'requester_email'],
                'status',
            );
            $data['rows'] = $data['tickets'];
        }
        if ($page === 'plans') {
            $data['planOptions'] = SubscriptionPlan::query()->orderBy('name')->get();
            $data['plans'] = $this->paginateList(SubscriptionPlan::query()->withCount('subscriptions')->orderBy('name'), $request, ['name']);
            $data['rows'] = $data['plans'];
            $data['packageCards'] = SubscriptionPlan::query()->withCount('subscriptions')->orderBy('name')->get();
            $data['planCurrency'] = $tenant?->currency_code ?: 'INR';
            $data['subscription'] = $tenant ? TenantSubscription::query()->where('tenant_id', $tenant->id)->latest('id')->first() : null;
        }
        if (in_array($page, ['package-overview', 'subscribers', 'package-transactions'], true)) {
            $settings = SubscriptionSetting::current();
            $subscriptions = TenantSubscription::query()->with(['plan', 'tenant']);
            $data['subscriberStats'] = [
                'total' => (clone $subscriptions)->count(),
                'active' => (clone $subscriptions)->where('status', 'active')->whereNull('cancelled_at')->where(function ($query) {
                    $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
                })->count(),
                'expired' => (clone $subscriptions)->whereNotNull('ends_at')->where('ends_at', '<', now())->count(),
                'expiring' => (clone $subscriptions)->whereNull('cancelled_at')->whereBetween('ends_at', [now(), now()->addDays($settings->warning_days)])->count(),
            ];
            $earned = function ($since = null) {
                $query = TenantSubscription::query()->join('subscription_plans', 'subscription_plans.id', '=', 'tenant_subscriptions.subscription_plan_id');
                if ($since !== null) {
                    $query->where('tenant_subscriptions.created_at', '>=', $since);
                }

                return (int) $query->sum('subscription_plans.price_minor');
            };
            $data['subscriberEarnings'] = [
                'total' => $earned(),
                'month' => $earned(now()->startOfMonth()),
            ];
            $listed = TenantSubscription::query()->with(['plan', 'tenant'])->latest('id');
            $search = trim((string) $request->query('q', ''));
            if (! in_array($page, ['subscribers', 'package-transactions'], true) && $search !== '') {
                $listed->where(function ($query) use ($search) {
                    $query->whereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('plan', fn ($plan) => $plan->where('name', 'like', '%'.$search.'%'));
                });
            }
            $data['subscribers'] = in_array($page, ['subscribers', 'package-transactions'], true)
                ? (clone $listed)->get()
                : $listed->paginate(10)->withQueryString();
            $data['rows'] = $data['subscribers'];
            $data['subscriberWarningDays'] = $settings->warning_days;
            $data['overviewPlans'] = SubscriptionPlan::query()->orderBy('name')->get();
        }
        if ($page === 'billing') {
            $data['subscriptionSettings'] = SubscriptionSetting::current();
        }
        if (in_array($page, ['dispatch', 'riders'], true) && $tenant) {
            $riders = Rider::query()->where('tenant_id', $tenant->id)->when($vendor, fn ($query) => $query->where('vendor_id', $vendor->id))->orderBy('name');
            $data['riderOptions'] = (clone $riders)->get();
            $data['riders'] = $this->paginateList($riders, $request, ['name', 'phone']);
            $data['rows'] = $data['riders'];
            $data['suborders'] = OrderSuborder::query()->where('tenant_id', $tenant->id)->where('status', 'confirmed')->get();
            $data['assignments'] = DeliveryAssignment::query()->latest('id')->limit(20)->get();
        }
        if ($page === 'ledger' && $tenant) {
            $data['entries'] = $this->paginateList(
                LedgerEntry::query()->where('tenant_id', $tenant->id)->latest('id'),
                $request,
                ['account', 'direction'],
            );
            $data['rows'] = $data['entries'];
        }
        if (in_array($page, ['create-taxes', 'setup-taxes'], true)) {
            $setupTenant = $tenant ?? Tenant::defaultForAdmin();
            $data['rows'] = TaxTemplate::query()->orderBy('name')->get();
            $data['taxSetup'] = $setupTenant
                ? TaxSetup::query()->firstOrNew(['tenant_id' => $setupTenant->id])
                : new TaxSetup(['price_mode' => 'exclusive', 'apply_using' => 'category']);
            $data['taxCurrency'] = $setupTenant?->currency_code ?: 'INR';
        }

        if ($page === 'language-setup') {
            $data['countries'] = Country::query()->orderBy('name')->get();
            $data['currencies'] = Currency::query()->orderBy('code')->get();
            $data['languages'] = Language::query()->orderBy('name')->get();
        }

        if ($page === 'crm' && $tenant) {
            $customers = Order::query()
                ->where('tenant_id', $tenant->id)
                ->selectRaw('customer_email, max(customer_name) as customer_name, count(*) as orders_count')
                ->groupBy('customer_email')
                ->orderByDesc('orders_count');
            $data['customers'] = $customers->paginate($this->pageSize($request))->withQueryString();
            $data['rows'] = $data['customers'];
        }

        if ($page === 'wallets' && $tenant) {
            $data['wallets'] = Wallet::query()
                ->where('tenant_id', $tenant->id)
                ->withSum(['entries as credits_minor' => fn ($query) => $query->where('direction', 'credit')], 'amount_minor')
                ->withSum(['entries as debits_minor' => fn ($query) => $query->where('direction', 'debit')], 'amount_minor')
                ->latest('id')
                ->paginate($this->pageSize($request))
                ->withQueryString();
            $data['rows'] = $data['wallets'];
        }

        if ($page === 'commissions' && $tenant) {
            $data['commissions'] = Commission::query()
                ->with(['order', 'vendor'])
                ->where('tenant_id', $tenant->id)
                ->latest('id')
                ->paginate($this->pageSize($request))
                ->withQueryString();
            $data['rows'] = $data['commissions'];
        }

        if ($page === 'settlements' && $tenant) {
            $data['settlements'] = Settlement::query()
                ->where('tenant_id', $tenant->id)
                ->latest('id')
                ->paginate($this->pageSize($request))
                ->withQueryString();
            $data['rows'] = $data['settlements'];
        }

        if ($page === 'invoices' && $tenant) {
            $data['invoices'] = Invoice::query()
                ->with('vendor')
                ->where('tenant_id', $tenant->id)
                ->latest('id')
                ->paginate($this->pageSize($request))
                ->withQueryString();
            $data['rows'] = $data['invoices'];
        }

        if ($page === 'campaigns' && $tenant) {
            $data['currencies'] = Currency::query()->where('is_active', true)->orderBy('code')->get();
            $data['campaigns'] = Campaign::query()
                ->where('tenant_id', $tenant->id)
                ->latest('id')
                ->paginate($this->pageSize($request))
                ->withQueryString();
            $data['rows'] = $data['campaigns'];
        }

        if ($page === 'ads' && $tenant) {
            $data['banners'] = Banner::query()
                ->where('tenant_id', $tenant->id)
                ->latest('id')
                ->paginate($this->pageSize($request))
                ->withQueryString();
            $data['rows'] = $data['banners'];
        }

        if ($page === 'reports' && $tenant) {
            $paid = Order::query()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'paid')
                ->selectRaw('currency_code, sum(total_minor) as total_minor, count(*) as orders_count')
                ->groupBy('currency_code')
                ->get();
            $data['report'] = [
                'orders' => Order::query()->where('tenant_id', $tenant->id)->count(),
                'paid' => Order::query()->where('tenant_id', $tenant->id)->where('status', 'paid')->count(),
                'stores' => Vendor::query()->where('tenant_id', $tenant->id)->count(),
                'pending_stores' => Vendor::query()->where('tenant_id', $tenant->id)->where('status', 'pending')->count(),
                'open_tickets' => SupportTicket::query()->where('tenant_id', $tenant->id)->where('status', 'open')->count(),
                'campaigns' => Campaign::query()->where('tenant_id', $tenant->id)->count(),
                'paid_by_currency' => $paid,
            ];
        }

        if ($page === 'health') {
            $data['database'] = 'ok';
            try {
                DB::select('select 1 as ok');
            } catch (\Throwable) {
                $data['database'] = 'error';
            }
        }

        return $data;
    }

    private function paginateList($query, Request $request, array $columns, ?string $statusColumn = null)
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        if ($status !== '' && $statusColumn) {
            $query->where($statusColumn, $status);
        }
        if ($search !== '') {
            $query->where(function ($inner) use ($columns, $search) {
                foreach ($columns as $index => $column) {
                    $index === 0
                        ? $inner->where($column, 'like', '%'.$search.'%')
                        : $inner->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        return $query->paginate($this->pageSize($request))->withQueryString();
    }

    private function paginateMemberships($query, Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->whereHas('user', function ($user) use ($search) {
                $user->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return $query->paginate($this->pageSize($request))->withQueryString();
    }

    private function pageSize(Request $request): int
    {
        $perPage = (int) $request->query('per_page', 10);

        return in_array($perPage, [10, 20, 50], true) ? $perPage : 10;
    }

    private function exportOrders($orders): StreamedResponse
    {
        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Number', 'Date', 'Customer', 'Email', 'Total', 'Currency', 'Payment', 'Fulfilment']);
            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->number,
                    optional($order->created_at)->toDateTimeString(),
                    $order->customer_name,
                    $order->customer_email,
                    number_format($order->total_minor / 100, 2, '.', ''),
                    $order->currency_code,
                    $order->status,
                    $order->suborders->first()->status ?? '',
                ]);
            }
            fclose($handle);
        }, 'orders.csv', ['Content-Type' => 'text/csv']);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $route = $request->routeIs('vendor.*') ? 'vendor.page' : 'admin.page';

        if ($request->input('section') === 'password') {
            $data = $request->validate([
                'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/'],
            ], [
                'password.min' => __('profile.password_min'),
                'password.regex' => __('profile.password_rules'),
            ]);
            $user->password = $data['password'];
            $user->save();

            return redirect()->route($route, 'profile')->with('status', __('profile.password_updated'));
        }

        $request->merge([
            'phone' => ltrim((string) $request->input('phone', ''), '0'),
        ]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80', 'regex:/^[\p{L}\s.\'-]+$/u'],
            'last_name' => ['nullable', 'string', 'max:80', 'regex:/^[\p{L}\s.\'-]+$/u'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'country' => ['nullable', Rule::in(array_keys(PhoneSettings::rules()))],
            'phone' => ['nullable', 'regex:/^\d{'.PhoneSettings::rule((string) $request->input('country', 'IN'))['min'].','.PhoneSettings::rule((string) $request->input('country', 'IN'))['max'].'}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,webp,gif', 'max:2048'],
        ], [
            'first_name.regex' => __('profile.name_letters'),
            'last_name.regex' => __('profile.name_letters'),
            'phone.regex' => ($phoneRule = PhoneSettings::rule((string) $request->input('country', 'IN')))['min'] === $phoneRule['max']
                ? __('profile.phone_length', ['count' => $phoneRule['min']])
                : __('profile.phone_range', ['min' => $phoneRule['min'], 'max' => $phoneRule['max']]),
        ]);

        $user->name = trim($data['first_name'].' '.($data['last_name'] ?? ''));
        $user->email = $data['email'];
        $phoneRule = PhoneSettings::rule((string) ($data['country'] ?? 'IN'));
        $national = ltrim((string) ($data['phone'] ?? ''), '0');
        $user->phone = $national !== '' ? '+'.$phoneRule['code'].$national : null;
        if ($request->hasFile('avatar')) {
            $user->avatar_path = $request->file('avatar')->store('profiles/'.$user->id, 'public');
        }
        $user->save();

        return redirect()->route($route, 'profile')->with('status', __('profile.saved'));
    }

    public function updateThirdParty(Request $request): RedirectResponse
    {
        $tab = $request->string('tab')->toString();
        $allowed = ['sms', 'mail', 'map', 'social', 'recaptcha', 'firebase', 'storage', 'email', 'page_meta', 'app', 'websocket', 'channels', 'payment', 'analytics', 'ai', 'language'];
        if (! in_array($tab, $allowed, true)) {
            $tab = 'sms';
        }

        ThirdPartyConfig::put($tab, $request->except(['_token', 'tab', 'return']));
        AuditLog::record($request, 'third_party.updated', 'setting');

        $return = $request->string('return')->toString();
        $redirect = $return !== '' && PanelCatalog::find('admin', $return)
            ? redirect()->route('admin.page', $return)
            : redirect()->route('admin.page', ['page' => 'third-party', 'tab' => $tab]);

        return $redirect->with('status', $tab === 'map' ? __('third_party.map_saved') : __('third_party.saved'));
    }

    public function testMapKey(Request $request): JsonResponse
    {
        $key = trim((string) $request->input('map_key', ''));
        if ($key === '' || strlen($key) > 256) {
            return response()->json(['message' => __('third_party.map_rejected')], 422);
        }

        return response()->json([
            'geocode' => $this->guardedMapCheck(fn () => $this->googlePreview('https://maps.googleapis.com/maps/api/geocode/json', [
                'address' => 'New Delhi',
                'key' => $key,
            ], 'geocode')),
            'places' => $this->guardedMapCheck(fn () => $this->googlePlacesPreview($key)),
        ]);
    }

    public function rememberMapTest(Request $request): JsonResponse
    {
        $checks = $request->input('checks', []);
        if (! is_array($checks)) {
            return response()->json(['message' => __('third_party.map_rejected')], 422);
        }

        $clean = [];
        foreach (['map', 'polygon', 'geocode', 'places'] as $id) {
            $row = $checks[$id] ?? null;
            if (! is_array($row)) {
                continue;
            }
            $clean[$id] = [
                'ok' => (bool) ($row['ok'] ?? false),
                'message' => $this->clipMapText((string) ($row['message'] ?? '')),
                'request' => $this->redactMapKey($this->clipMapText((string) ($row['request'] ?? ''))),
                'response' => $this->redactMapKey($this->clipMapText((string) ($row['response'] ?? ''))),
            ];
        }

        $previous = $request->session()->get('third_party.map_test', []);
        $record = [
            'tested_at' => now()->toIso8601String(),
            'map_loaded_at' => ($clean['map']['ok'] ?? false)
                ? now()->toIso8601String()
                : ($previous['map_loaded_at'] ?? null),
            'checks' => $clean,
        ];
        $request->session()->put('third_party.map_test', $record);

        return response()->json([
            'tested_at' => $record['tested_at'],
            'map_loaded_at' => $record['map_loaded_at'],
        ]);
    }

    public function mapAutocomplete(Request $request): JsonResponse
    {
        $key = trim((string) $request->input('map_key', ''));
        $input = trim((string) $request->input('input', ''));
        if ($key === '' || strlen($key) > 256 || mb_strlen($input) < 2 || mb_strlen($input) > 120) {
            return response()->json(['suggestions' => []]);
        }

        try {
            $response = Http::timeout(8)->acceptJson()->withHeaders([
                'X-Goog-Api-Key' => $key,
            ])->post('https://places.googleapis.com/v1/places:autocomplete', [
                'input' => $input,
            ]);
        } catch (\Throwable) {
            return response()->json(['suggestions' => []]);
        }

        $json = $response->json();
        $suggestions = [];
        foreach (array_slice(is_array($json['suggestions'] ?? null) ? $json['suggestions'] : [], 0, 6) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $prediction = is_array($row['placePrediction'] ?? null) ? $row['placePrediction'] : null;
            if (! is_array($prediction)) {
                continue;
            }
            $label = is_array($prediction['text'] ?? null) ? (string) ($prediction['text']['text'] ?? '') : '';
            $placeId = (string) ($prediction['placeId'] ?? '');
            if ($label === '' || ! preg_match('/^[A-Za-z0-9_-]+$/', $placeId)) {
                continue;
            }
            $suggestions[] = ['label' => $label, 'place_id' => $placeId];
        }

        return response()->json(['suggestions' => $suggestions]);
    }

    public function mapPlace(Request $request): JsonResponse
    {
        $key = trim((string) $request->input('map_key', ''));
        $placeId = trim((string) $request->input('place_id', ''));
        if ($key === '' || strlen($key) > 256 || ! preg_match('/^[A-Za-z0-9_-]+$/', $placeId)) {
            return response()->json(['message' => __('third_party.map_rejected')], 422);
        }

        try {
            $response = Http::timeout(8)->acceptJson()->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'location,formattedAddress,displayName',
            ])->get('https://places.googleapis.com/v1/places/'.$placeId);
        } catch (\Throwable) {
            return response()->json(['message' => __('third_party.check_unreachable')], 502);
        }

        $json = $response->json();
        $location = is_array($json['location'] ?? null) ? $json['location'] : [];
        if (! isset($location['latitude'], $location['longitude'])) {
            return response()->json(['message' => __('third_party.check_places_fail')], 422);
        }

        $name = is_array($json['displayName'] ?? null) ? (string) ($json['displayName']['text'] ?? '') : '';

        return response()->json([
            'label' => (string) ($json['formattedAddress'] ?? $name),
            'lat' => $location['latitude'],
            'lng' => $location['longitude'],
        ]);
    }

    private function guardedMapCheck(callable $check): array
    {
        try {
            return $check();
        } catch (\Throwable $error) {
            return $this->mapCheck(false, __('third_party.check_unreachable'), '', [
                'error_message' => $error->getMessage(),
            ]);
        }
    }

    private function googlePreview(string $url, array $query, string $service): array
    {
        $request = 'GET '.$url.'?address='.rawurlencode((string) ($query['address'] ?? '')).'&key=[key]';

        try {
            $response = Http::timeout(8)->acceptJson()->get($url, $query);
        } catch (\Throwable) {
            return $this->mapCheck(false, __('third_party.check_unreachable'), $request, [
                'error_message' => __('third_party.check_unreachable'),
            ]);
        }

        $json = $response->json();
        if (! is_array($json)) {
            return $this->mapCheck(false, $this->searchFailure($service, '', ''), $request, [
                'status' => 'HTTP '.$response->status(),
            ]);
        }

        $status = (string) ($json['status'] ?? '');
        $error = (string) ($json['error_message'] ?? '');
        $result = $status === 'OK' && isset($json['results'][0]['formatted_address'])
            ? (string) $json['results'][0]['formatted_address']
            : '';
        $body = ['status' => $status];
        if ($error !== '') {
            $body['error_message'] = $error;
        }
        if ($result !== '') {
            $body['result'] = $result;
        }

        return $this->mapCheck(
            $response->successful() && $status === 'OK' && $result !== '',
            $result !== '' ? __('third_party.check_geocode_ok', ['result' => $result]) : $this->searchFailure($service, $status, $error),
            $request,
            $body,
        );
    }

    private function googlePlacesPreview(string $key): array
    {
        $request = "POST https://places.googleapis.com/v1/places:searchText\nX-Goog-Api-Key: [key]\n".json_encode(['textQuery' => 'Connaught Place, Delhi']);

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withHeaders([
                    'X-Goog-Api-Key' => $key,
                    'X-Goog-FieldMask' => 'places.displayName,places.formattedAddress,places.location',
                ])
                ->post('https://places.googleapis.com/v1/places:searchText', [
                    'textQuery' => 'Connaught Place, Delhi',
                ]);
        } catch (\Throwable) {
            return $this->mapCheck(false, __('third_party.check_unreachable'), $request, [
                'error_message' => __('third_party.check_unreachable'),
            ]);
        }

        $json = $response->json();
        if (! is_array($json)) {
            return $this->mapCheck(false, __('third_party.check_places_fail'), $request, [
                'status' => 'HTTP '.$response->status(),
            ]);
        }

        if (isset($json['error']) && is_array($json['error'])) {
            $status = (string) ($json['error']['status'] ?? 'HTTP '.$response->status());
            $error = (string) ($json['error']['message'] ?? '');

            return $this->mapCheck(false, $this->searchFailure('places', $status, $error), $request, [
                'status' => $status,
                'error_message' => $error,
            ]);
        }

        $places = [];
        foreach (array_slice(is_array($json['places'] ?? null) ? $json['places'] : [], 0, 3) as $place) {
            if (! is_array($place)) {
                continue;
            }
            $name = is_array($place['displayName'] ?? null) ? ($place['displayName']['text'] ?? null) : null;
            $address = $place['formattedAddress'] ?? null;
            $location = is_array($place['location'] ?? null) ? $place['location'] : [];
            $label = '';
            if (is_string($name) && is_string($address)) {
                $label = str_starts_with($address, $name) ? $address : $name.', '.$address;
            } elseif (is_string($name)) {
                $label = $name;
            }
            if ($label === '') {
                continue;
            }
            $places[] = [
                'name' => is_string($name) ? $name : $label,
                'address' => is_string($address) ? $address : '',
                'lat' => $location['latitude'] ?? null,
                'lng' => $location['longitude'] ?? null,
            ];
        }

        $first = $places[0]['name'] ?? '';
        $address = $places[0]['address'] ?? '';
        $summary = $address !== '' && ! str_starts_with($address, (string) $first) ? $first.', '.$address : ($address !== '' ? $address : $first);

        return $this->mapCheck($response->successful() && $first !== '', $summary !== '' ? __('third_party.check_places_ok', ['result' => $summary]) : __('third_party.check_places_fail'), $request, [
            'status' => 'OK',
            'places' => $places,
        ]);
    }

    private function searchFailure(string $service, string $status, string $error): string
    {
        $text = strtolower($status.' '.$error);
        if (str_contains($text, 'invalid')) {
            return __('third_party.map_invalid');
        }
        if ($status === 'OVER_QUERY_LIMIT' || str_contains($text, 'quota')) {
            return __('third_party.check_limit');
        }
        if ($status === 'REQUEST_DENIED' || $status === 'PERMISSION_DENIED' || str_contains($text, 'not authorized') || str_contains($text, 'not enabled')) {
            return $service === 'places' ? __('third_party.check_places_denied') : __('third_party.check_geocode_denied');
        }

        return $service === 'places' ? __('third_party.check_places_fail') : __('third_party.check_geocode_fail');
    }

    private function mapCheck(bool $ok, string $message, string $request, array $response): array
    {
        $json = json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return [
            'ok' => $ok,
            'message' => $this->redactMapKey($message),
            'request' => $this->redactMapKey($request),
            'response' => $this->redactMapKey(is_string($json) ? $json : ''),
        ];
    }

    private function redactMapKey(string $text): string
    {
        return (string) preg_replace('/AIza[0-9A-Za-z_\-]{10,}/', '[key]', $text);
    }

    private function clipMapText(string $text): string
    {
        return mb_substr($text, 0, 4000);
    }
}
