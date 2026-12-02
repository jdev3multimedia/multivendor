import { useEffect, useMemo, useRef, useState, type ReactNode } from 'react'
import { Avatar } from '@astryxdesign/core'
import { Theme } from '@astryxdesign/core/theme'
import { AppShell } from '@astryxdesign/core'
import { CommandPalette } from '@astryxdesign/core'
import { CommandPaletteInput } from '@astryxdesign/core/CommandPalette'
import { DropdownMenu } from '@astryxdesign/core'
import { HStack } from '@astryxdesign/core'
import { StackItem } from '@astryxdesign/core/Layout'
import { Icon } from '@astryxdesign/core'
import { IconButton } from '@astryxdesign/core'
import { Kbd } from '@astryxdesign/core'
import { Layout, LayoutContent } from '@astryxdesign/core'
import { Popover } from '@astryxdesign/core'
import { SideNav, SideNavCollapseButton, SideNavHeading, SideNavItem, SideNavSection, useSideNavCollapse } from '@astryxdesign/core/SideNav'
import { Text } from '@astryxdesign/core'
import { VStack } from '@astryxdesign/core'
import { createStaticSource } from '@astryxdesign/core/Typeahead'
import type { SearchableItem } from '@astryxdesign/core/Typeahead'
import { neutralTheme } from '@astryxdesign/theme-neutral/built'
import {
    Bell,
    Bike,
    Boxes,
    ChartColumn,
    Circle,
    CreditCard,
    Database,
    FileText,
    Flag,
    Home,
    Image,
    LayoutDashboard,
    LayoutGrid,
    List,
    LogIn,
    Mail,
    Map,
    MapPin,
    Package,
    Puzzle,
    Search,
    Settings,
    ShoppingCart,
    Smartphone,
    Store,
    Truck,
    Users,
    Wallet,
    Wifi,
    type LucideIcon,
} from 'lucide-react'
import '../../astryx-themes'

export const vendoraTheme = neutralTheme

type NavItem = { key: string; title: string; href: string; active: boolean }
type NavGroup = { label: string; items: NavItem[]; section?: string }
export type PanelNav = {
    home: { href: string; active: boolean; label?: string }
    inSettings: boolean
    groups: NavGroup[]
    settings?: { href: string; active?: boolean }
    search?: { id: string; label: string; href: string; group: string }[]
    profile: { href: string; label: string }
    user: { name: string; email: string; marketplace: string; avatar: string | null }
    logoutUrl: string
    csrf: string
    module?: { selected: string | null; context?: 'platform' | 'dispatch' | 'module'; url: string; createUrl: string | null; choices: { id: number; key: string; name: string; selected: boolean }[] } | null
}

const GLYPHS: Record<string, LucideIcon> = {
    settings: Settings,
    dashboard: Home,
    zones: Map,
    modules: LayoutGrid,
    'create-taxes': CreditCard,
    'setup-taxes': CreditCard,
    Packages: CreditCard,
    subscribers: Users,
    plans: List,
    'package-transactions': Wallet,
    billing: Settings,
    gallery: Image,
    'login-setup': LogIn,
    'app-settings': Smartphone,
    websocket: Wifi,
    'addon-activation': Puzzle,
    'notification-channels': Bell,
    'system-addons': LayoutGrid,
    'third-party': Settings,
    'email-templates': Mail,
    'social-media': FileText,
    'page-meta': FileText,
    'clean-database': Database,
    products: Package,
    'parent-orders': ShoppingCart,
    stores: Store,
    store: Store,
    crm: Users,
    ledger: Wallet,
    campaigns: Flag,
    reports: ChartColumn,
    dispatch: Truck,
    riders: Bike,
    branches: MapPin,
    stock: Boxes,
    Product: Package,
    Orders: ShoppingCart,
    Customers: Users,
    Finance: Wallet,
    Promotion: Flag,
    Stores: Store,
    Reports: ChartColumn,
    System: Settings,
    Dispatch: Truck,
}

function navGlyph(key: string) {
    const Glyph = GLYPHS[key] ?? Circle
    return <Icon icon={Glyph} />
}

const GROUP_HOME: Record<string, string> = {
    Product: 'products',
    Catalog: 'products',
    Orders: 'parent-orders',
    Vendors: 'stores',
    Operations: 'parent-orders',
    Customers: 'crm',
    Finance: 'ledger',
    Growth: 'campaigns',
    Reports: 'reports',
    Stores: 'stores',
    Store: 'store',
    Inventory: 'stock',
    Delivery: 'dispatch',
    Marketing: 'coupons',
    Promotion: 'campaigns',
    SaaS: 'modules',
    Access: 'users',
    System: 'third-party',
    Zones: 'zones',
    Modules: 'modules',
    'System tax': 'create-taxes',
    Packages: 'package-overview',
    Pages: 'social-media',
    Gallery: 'gallery',
    '3rd Party Config': 'third-party',
    Language: 'language-setup',
    Login: 'login-setup',
    Email: 'email-templates',
    'Page meta': 'page-meta',
    'App settings': 'app-settings',
    Websocket: 'websocket',
    'Addon activation': 'addon-activation',
    Channels: 'notification-channels',
    Database: 'clean-database',
    'System addons': 'system-addons',
}

const THEME_KEY = 'vendora.color-mode'

export function readThemeMode(): 'light' | 'dark' {
    try {
        return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light'
    } catch {
        return 'light'
    }
}

export function useThemeMode() {
    const [mode, setMode] = useState<'light' | 'dark'>(readThemeMode)
    useEffect(() => {
        const sync = () => {
            const next = readThemeMode()
            document.documentElement.setAttribute('data-theme', next)
            setMode(next)
        }
        sync()
        window.addEventListener('vendora-theme', sync)
        window.addEventListener('storage', sync)
        return () => {
            window.removeEventListener('vendora-theme', sync)
            window.removeEventListener('storage', sync)
        }
    }, [])
    const toggle = () => {
        const next = readThemeMode() === 'light' ? 'dark' : 'light'
        localStorage.setItem(THEME_KEY, next)
        document.documentElement.setAttribute('data-theme', next)
        window.dispatchEvent(new Event('vendora-theme'))
    }
    return { mode, toggle }
}


function visibleChildren(group: NavGroup) {
    return group.items.filter((item) => !(group.label === 'Product' && item.key === 'products') && !(group.label === 'Packages' && item.key === 'package-overview') && !(group.label === '3rd Party Config' && item.key === 'third-party') && !(group.label === 'Operations' && item.key === 'parent-orders') && !(group.label === 'Customers' && item.key === 'crm') && !(group.label === 'Finance' && item.key === 'ledger') && !(group.label === 'Growth' && item.key === 'campaigns'))
}

function GroupItems({ group }: { group: NavGroup }) {
    const home = group.items.find((item) => item.key === GROUP_HOME[group.label]) ?? group.items[0]
    const label = group.label === 'Product' ? 'Products' : group.label
    const children = visibleChildren(group)
    const nested = children.length === 1 ? [] : children
    const childActive = nested.some((item) => item.active)
    if (!home) {
        return null
    }
    return (
        <SideNavItem
            label={label}
            href={home.href}
            icon={navGlyph(GLYPHS[home.key] ? home.key : group.label)}
            isSelected={Boolean(home.active) && !childActive}
            collapsible={nested.length > 0 ? { defaultIsCollapsed: !(home.active || childActive) } : false}
        >
            {nested.map((item) => (
                <SideNavItem key={item.key} label={item.title} href={item.href} icon={navGlyph(item.key)} isSelected={item.active} />
            ))}
        </SideNavItem>
    )
}

type PageHit = SearchableItem & { href: string; group: string }

function SearchPalette({ nav, isOpen, onOpenChange }: { nav: PanelNav; isOpen: boolean; onOpenChange: (isOpen: boolean) => void }) {
    const items = useMemo<PageHit[]>(
        () => [
            ...nav.groups.flatMap((section) => section.items.map((item) => ({ id: item.key, label: item.title, href: item.href, group: section.label }))),
            ...(nav.search ?? []).map((item) => ({ id: item.id, label: item.label, href: item.href, group: item.group })),
        ],
        [nav.groups, nav.search],
    )
    const source = useMemo(() => createStaticSource(items, { keywords: (item) => [item.group] }), [items])

    return (
        <CommandPalette
            isOpen={isOpen}
            onOpenChange={onOpenChange}
            label="Search"
            searchSource={source}
            input={<CommandPaletteInput placeholder="Search pages..." />}
            emptySearchText={<Text>No pages match that search.</Text>}
            emptyBootstrapText={<Text type="supporting">Find a page in {nav.user.marketplace}</Text>}
            renderItem={(item) => (
                <HStack gap={3} vAlign="center" width="100%">
                    <StackItem size="fill">
                        <Text>{item.label}</Text>
                    </StackItem>
                    {item.group === item.label ? null : <Text type="supporting">{item.group}</Text>}
                </HStack>
            )}
            onValueChange={(id) => {
                const hit = items.find((item) => item.id === id)
                if (hit) {
                    window.location.href = hit.href
                }
            }}
        />
    )
}

function NavSearch({ onSearch }: { onSearch: () => void }) {
    const { isCollapsed } = useSideNavCollapse()
    const icon = <Icon icon={Search} />
    if (isCollapsed) {
        return <SideNavItem label="Search" icon={icon} onClick={onSearch} />
    }
    return <SideNavItem label="Search" icon={icon} onClick={onSearch} endContent={<Kbd keys="mod+k" />} />
}

function NavBrand({ href }: { href: string }) {
    const { isCollapsed, toggle } = useSideNavCollapse()
    if (!isCollapsed) {
        return (
            <SideNavHeading
                heading="Vendora"
                headingHref={href}
                icon={<img className="brand-mark" src="/brand/icon-512x512.png?v=2" alt="" />}
                headerEndContent={<SideNavCollapseButton size="sm" />}
            />
        )
    }
    return (
        <button type="button" className="nav-logo-toggle" aria-label="Expand sidebar" onClick={toggle}>
            <img className="brand-mark" src="/brand/icon-512x512.png?v=2" alt="" />
            <span className="nav-logo-expand" aria-hidden="true">
                <Icon icon="chevronRight" />
            </span>
        </button>
    )
}

function ShellFooter({ nav }: { nav: PanelNav }) {
    const logout = useRef<HTMLFormElement>(null)
    const { isCollapsed } = useSideNavCollapse()
    const account = (
        <DropdownMenu
            placement="above"
            renderTrigger={(props) => (
                <button type="button" className={isCollapsed ? 'account-trigger is-collapsed' : 'account-trigger'} {...props} aria-label={nav.user.name}>
                    <Avatar name={nav.user.name} src={nav.user.avatar ?? undefined} size={32} />
                    {isCollapsed ? null : (
                        <span className="account-copy">
                            <span className="account-name">{nav.user.name}</span>
                            <span className="account-email">{nav.user.email}</span>
                        </span>
                    )}
                </button>
            )}
                    items={[
                        { id: 'profile', label: nav.profile.label, href: nav.profile.href },
                        { type: 'divider' },
                        { id: 'sign-out', label: 'Sign out', variant: 'destructive', onClick: () => logout.current?.requestSubmit() },
                    ]}
        />
    )
    const alerts = (
        <Popover
            label="Alerts"
            placement="above"
            content={
                <VStack gap={1}>
                    <Text weight="semibold">Alerts</Text>
                    <Text type="supporting">Alerts about your store and account will show here</Text>
                </VStack>
            }
        >
            <IconButton label="Alerts" variant="ghost" icon={<Icon icon={Bell} />} />
        </Popover>
    )
    return (
        <VStack gap={1}>
            {!nav.inSettings && nav.settings ? (
                <SideNavItem label="Settings" href={nav.settings.href} icon={navGlyph('settings')} isSelected={Boolean(nav.settings.active)} />
            ) : null}
            {isCollapsed ? (
                <VStack gap={1} className="account-row is-collapsed">
                    {alerts}
                    {account}
                </VStack>
            ) : (
                <HStack gap={1} vAlign="center" className="account-row">
                    {account}
                    {alerts}
                </HStack>
            )}
            <form ref={logout} method="post" action={nav.logoutUrl} hidden>
                <input type="hidden" name="_token" value={nav.csrf} />
            </form>
        </VStack>
    )
}

function navBlocks(groups: NavGroup[]) {
    const blocks: { title?: string; groups: NavGroup[] }[] = []
    for (const group of groups) {
        const last = blocks[blocks.length - 1]
        if (last && last.title === group.section) {
            last.groups.push(group)
        } else {
            blocks.push({ title: group.section, groups: [group] })
        }
    }
    return blocks
}

export function AdminShell({ nav, children }: { nav: PanelNav; children: ReactNode }) {
    const [searchOpen, setSearchOpen] = useState(false)
    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault()
                setSearchOpen(true)
            }
        }
        window.addEventListener('keydown', onKey)
        return () => window.removeEventListener('keydown', onKey)
    }, [])
    const { mode } = useThemeMode()
    const homeLabel = nav.home.label ?? 'Home'
    const homeGlyph = homeLabel === 'Dispatch' ? <Icon icon={Truck} /> : homeLabel === 'Dashboard' || homeLabel === 'Home' ? <Icon icon={LayoutDashboard} /> : navGlyph('settings')
    const showHome = !nav.inSettings && homeLabel !== 'Platform settings'
    const blocks = navBlocks(nav.groups)
    const search = <NavSearch onSearch={() => setSearchOpen(true)} />

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <AppShell
                contentPadding={0}
                height="fill"
                variant="elevated"
                sideNav={
                    <div className="nav-always-dark">
                    <Theme theme={vendoraTheme} mode="dark">
                    <SideNav
                        collapsible={{ hasButton: false }}
                        resizable={{ autoSaveId: 'vendora-admin-nav', defaultWidth: 248, minWidth: 200, maxWidth: 360 }}
                        header={<NavBrand href={nav.home.href} />}
                        topContent={nav.inSettings ? <SideNavItem label="Settings" href={nav.home.href} icon="chevronLeft" /> : undefined}
                        footer={<ShellFooter nav={nav} />}
                    >
                        {showHome ? (
                            <SideNavSection title="Home" isHeaderHidden>
                                {search}
                                <SideNavItem label={homeLabel} href={nav.home.href} icon={homeGlyph} isSelected={nav.home.active} />
                            </SideNavSection>
                        ) : null}
                        {blocks.map((block, index) => (
                            <SideNavSection key={block.title ?? 'navigation'} title={block.title ?? 'Navigation'} isHeaderHidden={!block.title}>
                                {!showHome && index === 0 ? search : null}
                                {block.groups.map((group) => (
                                    <GroupItems key={group.label} group={group} />
                                ))}
                            </SideNavSection>
                        ))}
                        {!showHome && blocks.length === 0 ? (
                            <SideNavSection title="Search" isHeaderHidden>
                                {search}
                            </SideNavSection>
                        ) : null}
                    </SideNav>
                    </Theme>
                    </div>
                }
            >
                <Layout height="fill" padding={0}>
                    <LayoutContent padding={0} isScrollable>
                        {children}
                    </LayoutContent>
                </Layout>
            </AppShell>
            <SearchPalette nav={nav} isOpen={searchOpen} onOpenChange={setSearchOpen} />
        </Theme>
    )
}
