<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Vendora' }} · Vendora</title>
    <script>
        try {
            var vendoraMode = localStorage.getItem('vendora.color-mode')
            if (vendoraMode === 'dark' || vendoraMode === 'light') document.documentElement.setAttribute('data-theme', vendoraMode)
        } catch (error) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('brand/favicon-mark.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-mark.png') }}?v=2">
    <link rel="manifest" href="{{ asset('brand/site.webmanifest') }}">
    <link rel="stylesheet" href="{{ asset('admin.css') }}?v=205">
    @vite(['resources/css/app.css', 'resources/js/panel.tsx'])
    <script>
        window.vendoraMapIsDark = function () {
            try {
                var stored = localStorage.getItem('vendora.color-mode')
                if (stored === 'dark' || stored === 'light') return stored === 'dark'
            } catch (error) {}
            return document.documentElement.getAttribute('data-theme') === 'dark'
        }
        window.vendoraMapColorScheme = function () {
            if (!window.google || !google.maps || !google.maps.ColorScheme) return undefined
            return window.vendoraMapIsDark() ? google.maps.ColorScheme.DARK : google.maps.ColorScheme.LIGHT
        }
        window.vendoraApplyMapTheme = function () {
            var scheme = window.vendoraMapColorScheme()
            if (!scheme) return
            ;(window.vendoraMaps || []).forEach(function (item) {
                if (!item || !item.setOptions) return
                item.setOptions({ colorScheme: scheme })
                if (item.getMapTypeId) item.setMapTypeId(item.getMapTypeId())
            })
        }
        window.vendoraTrackMap = function (map) {
            window.vendoraMaps = window.vendoraMaps || []
            window.vendoraMaps.push(map)
            window.vendoraApplyMapTheme()
            if (window.vendoraMapThemeBound) return
            window.vendoraMapThemeBound = true
            window.addEventListener('vendora-theme', window.vendoraApplyMapTheme)
        }
        window.vendoraNavScroller = function (nav) {
            var best = null
            var bestOverflow = 0
            ;[nav.parentElement].concat(Array.prototype.slice.call(nav.querySelectorAll('*'))).forEach(function (el) {
                if (!el) return
                var overflowY = getComputedStyle(el).overflowY
                var overflow = el.scrollHeight - el.clientHeight
                if ((overflowY === 'auto' || overflowY === 'scroll') && overflow > bestOverflow) {
                    best = el
                    bestOverflow = overflow
                }
            })
            return best
        }
        window.vendoraNavScroll = function () {
            var nav = document.querySelector('.nav-always-dark')
            if (!nav) return
            var panel = window.vendoraNavScroller(nav)
            var thumb = document.querySelector('.nav-scroll-thumb')
            if (!thumb) {
                thumb = document.createElement('div')
                thumb.className = 'nav-scroll-thumb'
                document.body.appendChild(thumb)
            }
            var hovering = nav.matches(':hover') || (panel && panel.matches(':hover'))
            if (!panel || !hovering) {
                thumb.style.display = 'none'
                return
            }
            var overflow = panel.scrollHeight - panel.clientHeight
            var box = panel.getBoundingClientRect()
            var height = Math.max(28, box.height * (panel.clientHeight / panel.scrollHeight))
            var travel = Math.max(0, box.height - height)
            var top = box.top + (overflow > 0 ? (panel.scrollTop / overflow) * travel : 0)
            thumb.style.display = 'block'
            thumb.style.height = height + 'px'
            thumb.style.top = top + 'px'
            thumb.style.left = (box.right - 8) + 'px'
        }
        document.addEventListener('mouseover', window.vendoraNavScroll)
        document.addEventListener('mouseout', window.vendoraNavScroll)
        document.addEventListener('scroll', window.vendoraNavScroll, true)
        window.addEventListener('resize', window.vendoraNavScroll)
    </script>
</head>
<body>
    <div id="top-loader" class="top-loader" aria-hidden="true"></div>
    @php
        $pageKey = request()->route('page');
        $dispatchPages = ['dispatch', 'riders', 'tracking'];
        if ($panel === 'admin') {
            if (in_array($pageKey, $dispatchPages, true)) {
                session(['acting_context' => 'dispatch']);
                session()->forget('acting_module_id');
            } elseif ($pageKey && session('acting_context') === 'dispatch') {
                session()->forget('acting_context');
            }
        }
        $home = $panel === 'vendor' ? route('vendor.dashboard') : route('admin.dashboard');
        $moduleId = session('acting_module_id');
        $inModule = $panel === 'admin' && $moduleId;
        $inDispatch = $panel === 'admin' && session('acting_context') === 'dispatch' && ! $inModule;
        $platformKeys = array_flip(\App\Panels\PanelCatalog::platformPages());
        $available = [];
        foreach ($navGroups as $group) {
            foreach ($group['items'] as $item) {
                $available[$item['key']] = $item;
            }
        }
        $groups = [];
        if ($panel === 'admin' && $inModule) {
            $moduleNav = [
                ['parent-orders', 'Orders', 'Orders'],
                ['refunds', 'Order refunds', 'Orders'],
                ['withdrawals', 'Withdrawals', 'Orders'],
                ['crm', 'Customers', 'Customers'],
                ['support', 'Support', 'Customers'],
                ['wallets', 'Wallets', 'Customers'],
                ['ledger', 'Ledger', 'Finance'],
                ['commissions', 'Commissions', 'Finance'],
                ['settlements', 'Settlements', 'Finance'],
                ['invoices', 'Invoices', 'Finance'],
                ['campaigns', 'Campaigns', 'Promotion'],
                ['coupons', 'Coupons', 'Promotion'],
                ['flash-sales', 'Flash sales', 'Promotion'],
                ['ads', 'Advertisements', 'Promotion'],
                ['categories', 'Categories', 'Product'],
                ['attributes', 'Attributes', 'Product'],
                ['products', 'Product setup', 'Product'],
                ['product-addons', 'Add-ons', 'Product'],
                ['product-variations', 'Variations', 'Product'],
                ['applications', 'New stores', 'Stores'],
                ['stores', 'Stores', 'Stores'],
                ['addresses', 'Addresses', 'Stores'],
                ['imports', 'Bulk import', 'Stores'],
                ['reports', 'Reports', 'Reports'],
            ];
            $buckets = [];
            foreach ($moduleNav as [$key, $title, $group]) {
                if (! isset($available[$key])) {
                    continue;
                }
                $buckets[$group][] = [
                    'key' => $key,
                    'title' => $title,
                    'href' => route('admin.page', $key),
                    'active' => $pageKey === $key,
                ];
            }
            foreach (['Orders', 'Customers', 'Finance', 'Promotion', 'Product', 'Stores', 'Reports'] as $label) {
                if (! empty($buckets[$label])) {
                    $groups[] = ['label' => $label, 'items' => $buckets[$label]];
                }
            }
        } elseif ($panel === 'admin' && ! $inDispatch) {
            $platformNav = [
                ['', 'Zones', [['zones', 'Zones']]],
                ['', 'Modules', [['modules', 'Modules']]],
                ['', 'System tax', [['create-taxes', 'Create taxes'], ['setup-taxes', 'Setup taxes']]],
                ['', 'Packages', [
                    ['package-overview', 'Overview'],
                    ['plans', 'List'],
                    ['subscribers', 'Subscribers'],
                    ['package-transactions', 'Transactions'],
                    ['billing', 'Settings'],
                ]],
                ['', 'Pages', [
                    ['social-media', 'Social'],
                    ['admin-landing', 'Admin'],
                    ['react-landing', 'React'],
                    ['flutter-landing', 'Flutter'],
                    ['business-pages', 'Business'],
                ]],
                ['', 'Gallery', [['gallery', 'Gallery']]],
                ['System management', 'Login', [['login-setup', 'Login']]],
                ['System management', 'Email', [['email-templates', 'Email']]],
                ['System management', 'Page meta', [['page-meta', 'Page meta']]],
                ['System management', 'App settings', [['app-settings', 'App settings']]],
                ['System management', 'Websocket', [['websocket', 'Websocket']]],
                ['System management', 'Addon activation', [['addon-activation', 'Addon activation']]],
                ['System management', 'Channels', [['notification-channels', 'Channels']]],
                ['System management', 'Database', [['clean-database', 'Database']]],
                ['System management', 'System addons', [['system-addons', 'System addons']]],
                ['System management', '3rd Party Config', [
                    ['third-party', '3rd Party'],
                ]],
            ];
            foreach ($platformNav as [$section, $label, $items]) {
                $rows = [];
                foreach ($items as [$key, $title]) {
                    if (! isset($available[$key])) {
                        continue;
                    }
                    $rows[] = [
                        'key' => $key,
                        'title' => $title,
                        'href' => route('admin.page', $key),
                        'active' => $pageKey === $key,
                    ];
                }
                if ($rows !== []) {
                    $groups[] = ['label' => $label, 'section' => $section, 'items' => $rows];
                }
            }
        }
        foreach ($panel === 'admin' ? [] : $navGroups as $group) {
            $rows = [];
            foreach ($group['items'] as $item) {
                if ($item['key'] === 'settings') {
                    continue;
                }
                if ($panel === 'admin' && ! $inModule && ! isset($platformKeys[$item['key']])) {
                    continue;
                }
                if ($panel === 'admin' && $inModule && isset($platformKeys[$item['key']])) {
                    continue;
                }
                $rows[] = [
                    'key' => $item['key'],
                    'title' => $item['title'],
                    'href' => route($panel.'.page', $item['key']),
                    'active' => $pageKey === $item['key'],
                ];
            }
            if ($rows !== []) {
                $groups[] = ['label' => $group['label'], 'items' => $rows];
            }
        }
        $moduleChoices = [];
        $selectedModule = null;
        if ($panel === 'admin') {
            $selectedModule = $moduleId ? \App\Domain\Modules\Models\BusinessModule::query()->find($moduleId) : null;
            foreach (\App\Domain\Modules\Models\BusinessModule::query()->orderBy('name')->get() as $moduleOption) {
                $moduleChoices[] = [
                    'id' => $moduleOption->id,
                    'key' => $moduleOption->key,
                    'name' => $moduleOption->name,
                    'type' => $moduleOption->type,
                    'icon' => $moduleOption->icon_path ? asset('storage/'.$moduleOption->icon_path) : null,
                    'selected' => $selectedModule && $selectedModule->id === $moduleOption->id,
                ];
            }
        }
        $panelNav = [
            'home' => [
                'href' => $inDispatch ? route('admin.page', 'dispatch') : ($panel === 'admin' && ! $inModule ? route('admin.page', 'settings') : $home),
                'active' => $inDispatch ? in_array($pageKey, ['dispatch', 'riders', 'tracking'], true) : request()->routeIs($panel.'.dashboard'),
                'label' => $panel === 'admin' ? ($inDispatch ? 'Dispatch' : ($inModule ? 'Dashboard' : 'Platform settings')) : 'Home',
            ],
            'inSettings' => false,
            'groups' => $groups,
            'settings' => isset($available['settings']) ? ['href' => route('admin.page', 'settings'), 'active' => $pageKey === 'settings'] : null,
            'search' => array_merge(
                isset($available['third-party']) ? [
                    ['id' => 'third-party:sms', 'label' => 'SMS Module', 'href' => route('admin.page', ['page' => 'third-party', 'tab' => 'sms']), 'group' => '3rd Party'],
                    ['id' => 'third-party:mail', 'label' => 'Mail Config', 'href' => route('admin.page', ['page' => 'third-party', 'tab' => 'mail']), 'group' => '3rd Party'],
                    ['id' => 'third-party:map', 'label' => 'Map APIs', 'href' => route('admin.page', ['page' => 'third-party', 'tab' => 'map']), 'group' => '3rd Party'],
                    ['id' => 'third-party:social', 'label' => 'Social Logins', 'href' => route('admin.page', ['page' => 'third-party', 'tab' => 'social']), 'group' => '3rd Party'],
                    ['id' => 'third-party:recaptcha', 'label' => 'Recaptcha', 'href' => route('admin.page', ['page' => 'third-party', 'tab' => 'recaptcha']), 'group' => '3rd Party'],
                    ['id' => 'third-party:firebase', 'label' => 'Firebase OTP', 'href' => route('admin.page', ['page' => 'third-party', 'tab' => 'firebase']), 'group' => '3rd Party'],
                    ['id' => 'third-party:storage', 'label' => 'Storage Connection', 'href' => route('admin.page', ['page' => 'third-party', 'tab' => 'storage']), 'group' => '3rd Party'],
                ] : [],
                isset($available['settings']) ? [
                    ['id' => 'settings:business', 'label' => 'Business Info', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'business']), 'group' => 'Settings'],
                    ['id' => 'settings:payment', 'label' => 'Payment', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'payment']), 'group' => 'Settings'],
                    ['id' => 'settings:vendor', 'label' => 'Vendor', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'vendor']), 'group' => 'Settings'],
                    ['id' => 'settings:order', 'label' => 'Order', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'order']), 'group' => 'Settings'],
                    ['id' => 'settings:refund', 'label' => 'Refund', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'refund']), 'group' => 'Settings'],
                    ['id' => 'settings:deliveryman', 'label' => 'Deliveryman', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'deliveryman']), 'group' => 'Settings'],
                    ['id' => 'settings:customer', 'label' => 'Customer', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'customer']), 'group' => 'Settings'],
                    ['id' => 'settings:priority', 'label' => 'Priority Setup', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'priority']), 'group' => 'Settings'],
                    ['id' => 'settings:disbursement', 'label' => 'Disbursement', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'disbursement']), 'group' => 'Settings'],
                    ['id' => 'settings:messages', 'label' => 'Automated Message', 'href' => route('admin.page', ['page' => 'settings', 'section' => 'messages']), 'group' => 'Settings'],
                ] : [],
            ),
            'profile' => [
                'href' => route($panel === 'vendor' ? 'vendor.page' : 'admin.page', 'profile'),
                'label' => __('profile.title'),
            ],
            'user' => [
                'name' => auth()->user()->name,
                'email' => auth()->user()->email,
                'avatar' => auth()->user()->avatar_path ? asset('storage/'.auth()->user()->avatar_path) : null,
                'marketplace' => $panel === 'vendor' ? $currentVendor->name : 'Vendora',
            ],
            'logoutUrl' => route('logout'),
            'csrf' => csrf_token(),
            'module' => $panel === 'admin' ? [
                'selected' => $inDispatch ? 'Dispatch' : $selectedModule?->name,
                'context' => $inDispatch ? 'dispatch' : ($selectedModule ? 'module' : 'platform'),
                'url' => route('admin.module'),
                'createUrl' => auth()->user()->is_platform_admin ? route('admin.business-modules.store') : null,
                'createHref' => auth()->user()->is_platform_admin ? route('admin.page', ['page' => 'modules', 'edit' => 'new']) : null,
                'choices' => $moduleChoices,
            ] : null,
        ];
    @endphp
    <div id="panel-root"></div>
    <script type="application/json" id="panel-nav">@json($panelNav)</script>
    <template id="panel-content">
        <main class="main">
            @yield('content')
        </main>
    </template>
</body>
</html>
