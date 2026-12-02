<?php

namespace App\Panels;

use App\Domain\Users\Models\User;

class PanelCatalog
{
    /**
     * @return array<string, array{title: string, group: string, panel: string, platform?: bool, needsTenant?: bool}>
     */
    public static function pages(): array
    {
        $admin = [
            ['tenants', 'Marketplaces', 'SaaS', true, false],
            ['categories', 'Categories', 'Product', false, true],
            ['product-types', 'Product types', 'Product', false, true],
            ['products', 'Products', 'Product', false, true],
            ['attributes', 'Attributes', 'Product', false, true],
            ['industry-fields', 'Industry fields', 'Product', false, true],
            ['approvals', 'Approval queue', 'Product', false, true],
            ['imports', 'Bulk import', 'Product', false, true],
            ['parent-orders', 'Parent orders', 'Orders', false, true],
            ['suborders', 'Vendor suborders', 'Orders', false, true],
            ['cancellations', 'Cancellations', 'Orders', false, true],
            ['fulfilment', 'Fulfilment', 'Orders', false, true],
            ['refunds', 'Refunds', 'Orders', false, true],
            ['withdrawals', 'Withdrawals', 'Orders', false, true],
            ['addresses', 'Addresses', 'Stores', false, true],
            ['product-addons', 'Add-ons', 'Product', false, true],
            ['product-variations', 'Variations', 'Product', false, true],
            ['applications', 'Applications', 'Stores', false, true],
            ['stores', 'Stores', 'Stores', false, true],
            ['branches', 'Branches', 'Stores', false, true],
            ['staff', 'Staff', 'Stores', false, true],
            ['verification', 'Verification', 'Stores', false, true],
            ['store-settings', 'Store configuration', 'Stores', false, true],
            ['stock', 'Branch stock', 'Inventory', false, true],
            ['reservations', 'Reservations', 'Inventory', false, true],
            ['batches', 'Batches and expiry', 'Inventory', false, true],
            ['serials', 'Serial numbers', 'Inventory', false, true],
            ['transfers', 'Stock transfers', 'Inventory', false, true],
            ['gateways', 'Gateways', 'Finance', false, true],
            ['commissions', 'Commissions', 'Finance', false, true],
            ['wallets', 'Wallets', 'Finance', false, true],
            ['invoices', 'Invoices', 'Finance', false, true],
            ['discount-funding', 'Discount funding', 'Finance', false, true],
            ['ledger', 'Ledger', 'Finance', false, true],
            ['settlements', 'Settlements', 'Finance', false, true],
            ['finance-refunds', 'Payment refunds', 'Finance', false, true],
            ['plans', 'Packages list', 'SaaS', true, false],
            ['packages', 'Vendor packages', 'SaaS', false, true],
            ['entitlements', 'Entitlements', 'SaaS', false, true],
            ['usage-limits', 'Usage limits', 'SaaS', false, true],
            ['billing', 'Billing', 'SaaS', true, false],
            ['modules', 'Modules', 'SaaS', false, true],
            ['zones', 'Zones', 'Delivery', false, true],
            ['delivery-fees', 'Delivery fees', 'Delivery', false, true],
            ['dispatch', 'Dispatch', 'Delivery', false, true],
            ['tracking', 'Tracking', 'Delivery', false, true],
            ['ads', 'Advertisements', 'Marketing', false, true],
            ['coupons', 'Coupons', 'Marketing', false, true],
            ['flash-sales', 'Flash sales', 'Marketing', false, true],
            ['campaigns', 'Campaigns', 'Marketing', false, true],
            ['crm', 'Customers', 'Marketing', false, true],
            ['loyalty', 'Loyalty and referrals', 'Marketing', false, true],
            ['reviews', 'Reviews', 'Marketing', false, true],
            ['abandoned-carts', 'Abandoned carts', 'Marketing', false, true],
            ['support', 'Support', 'Marketing', false, true],
            ['users', 'Users and roles', 'Access', false, true],
            ['reminders', 'Reminders', 'Access', false, true],
            ['providers', 'Communication providers', 'Access', false, true],
            ['api-keys', 'API keys', 'Access', false, true],
            ['reports', 'Reports', 'System', false, true],
            ['settings', 'Settings', 'System', false, true],
            ['content', 'Content', 'System', false, true],
            ['health', 'System health', 'System', true, false],
            ['audit', 'Audit log', 'System', false, true],
            ['security', 'Security', 'System', false, true],
            ['backup', 'Backup and recovery', 'System', true, false],
            ['add-module', 'Add business module', 'Modules', false, false],
            ['create-taxes', 'Create taxes', 'System tax', false, false],
            ['setup-taxes', 'Setup taxes', 'System tax', false, false],
            ['package-overview', 'Overview', 'Subscription', false, false],
            ['subscribers', 'Subscriber list', 'Subscription', false, false],
            ['package-transactions', 'Package transactions', 'Subscription', false, false],
            ['social-media', 'Social media', 'Pages', false, false],
            ['admin-landing', 'Admin landing page', 'Pages', false, false],
            ['react-landing', 'React landing page', 'Pages', false, false],
            ['flutter-landing', 'Flutter landing page', 'Pages', false, false],
            ['business-pages', 'Business pages', 'Pages', false, false],
            ['gallery', 'Gallery', 'Gallery', false, false],
            ['third-party', 'SMS gateway', 'System', false, false],
            ['firebase-notification', 'Firebase', 'System', false, false],
            ['payment-setup', 'Payment', 'System', false, false],
            ['analytics-script', 'Analytics', 'System', false, false],
            ['ai-setup', 'AI', 'System', false, false],
            ['language-setup', 'Language setup', 'System', false, false],
            ['login-setup', 'Login setup', 'System', false, false],
            ['email-templates', 'Email template', 'System', false, false],
            ['page-meta', 'Page meta data', 'System', false, false],
            ['app-settings', 'App settings', 'System', false, false],
            ['websocket', 'Websocket', 'System', false, false],
            ['addon-activation', 'Addon activation', 'System', false, false],
            ['notification-channels', 'Notification channels', 'System', false, false],
            ['clean-database', 'Clean database', 'System', false, false],
            ['system-addons', 'System addons', 'System', false, false],
        ];

        $vendor = [
            ['products', 'Products', 'Catalog', false, false],
            ['variants', 'Variants', 'Catalog', false, false],
            ['imports', 'Bulk import', 'Catalog', false, false],
            ['suborders', 'Suborders', 'Orders', false, false],
            ['fulfilment', 'Fulfilment', 'Orders', false, false],
            ['store', 'Store', 'Store', false, false],
            ['branches', 'Branches', 'Store', false, false],
            ['staff', 'Staff', 'Store', false, false],
            ['stock', 'Branch stock', 'Inventory', false, false],
            ['transfers', 'Transfers', 'Inventory', false, false],
            ['earnings', 'Earnings', 'Finance', false, false],
            ['payouts', 'Payouts', 'Finance', false, false],
            ['riders', 'Riders', 'Delivery', false, false],
            ['assignments', 'Assignments', 'Delivery', false, false],
            ['nominations', 'Campaign nominations', 'Marketing', false, false],
            ['reviews', 'Reviews', 'Marketing', false, false],
            ['subscription', 'Subscription', 'Account', false, false],
        ];

        $pages = [];
        foreach ($admin as [$key, $title, $group, $platform, $needsTenant]) {
            $pages['admin.'.$key] = [
                'key' => $key,
                'title' => $title,
                'group' => $group,
                'panel' => 'admin',
                'platform' => $platform,
                'needsTenant' => $needsTenant,
            ];
        }
        foreach ($vendor as [$key, $title, $group]) {
            $pages['vendor.'.$key] = [
                'key' => $key,
                'title' => $title,
                'group' => $group,
                'panel' => 'vendor',
                'platform' => false,
                'needsTenant' => false,
            ];
        }

        foreach (['admin', 'vendor'] as $panel) {
            $pages[$panel.'.profile'] = [
                'key' => 'profile',
                'title' => 'Profile',
                'group' => 'Account',
                'panel' => $panel,
                'platform' => false,
                'needsTenant' => false,
            ];
        }

        return $pages;
    }

    /**
     * @return array<string, array{title: string, group: string, panel: string, platform?: bool, needsTenant?: bool}>|null
     */
    public static function find(string $panel, string $key): ?array
    {
        return self::pages()[$panel.'.'.$key] ?? null;
    }

    /**
     * @return list<array{label: string, items: list<array{key: string, title: string}>}>
     */
    /**
     * Pages an admin can open before a business module is selected.
     *
     * @return list<string>
     */
    public static function platformPages(): array
    {
        return [
            'tenants', 'plans', 'packages', 'entitlements', 'usage-limits', 'billing', 'modules',
            'zones', 'delivery-fees', 'dispatch',
            'gateways', 'providers', 'api-keys',
            'settings', 'profile', 'users', 'reminders', 'content', 'health', 'audit', 'security', 'backup',
            'add-module', 'create-taxes', 'setup-taxes', 'package-overview', 'subscribers', 'package-transactions',
            'social-media', 'admin-landing', 'react-landing', 'flutter-landing', 'business-pages', 'gallery',
            'third-party', 'firebase-notification', 'payment-setup', 'analytics-script', 'ai-setup', 'language-setup', 'login-setup', 'email-templates', 'page-meta', 'app-settings',
            'websocket', 'addon-activation', 'notification-channels', 'clean-database', 'system-addons',
        ];
    }

    public static function groups(string $panel, User $user): array
    {
        $groups = [];
        foreach (self::pages() as $page) {
            if ($page['panel'] !== $panel || $page['key'] === 'profile') {
                continue;
            }
            if ($page['platform'] && ! $user->is_platform_admin) {
                continue;
            }
            $groups[$page['group']]['label'] = $page['group'];
            $groups[$page['group']]['items'][] = [
                'key' => $page['key'],
                'title' => $page['title'],
            ];
        }

        return array_values($groups);
    }
}
