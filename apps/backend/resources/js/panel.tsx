import { createRoot, type Root } from 'react-dom/client'
import { SettingsApp, type SettingsPayload } from './settings-app'
import { ThirdPartyShell, type ThirdPartyNav } from './third-party-shell'
import { ModulesApp, type ModulesPayload } from './modules-app'
import { ZonesApp, type ZonesPayload } from './zones-app'
import { TaxApp } from './tax-app'
import { PlansApp, type PlansPayload } from './plans-app'
import { SubscribersApp, type SubscribersPayload } from './subscribers-app'
import { SubscriberListApp, type SubscriberListPayload } from './subscriber-list-app'
import { PackageTransactionsApp, type TransactionsPayload } from './package-transactions-app'
import { PackageSettingsApp, type PackageSettingsPayload } from './package-settings-app'
import { AdminShell, useThemeMode } from './panel-shell'
import { ZoneActions, ZoneMetrics } from './zone-chrome'
import { initProfilePhone, initProfilePhoto, initProfileSave } from './profile-phone'
import { useEffect, useRef, useState, type PointerEvent as ReactPointerEvent } from 'react'
import { Icon, registerIcons } from '@astryxdesign/core/Icon'
import type { IconName } from '@astryxdesign/core/Icon'
import { Car, Cross, Gift, Moon, Settings, ShoppingBag, Store, Sun, Utensils, type LucideIcon } from 'lucide-react'

type NavItem = { key: string; title: string; href: string; active: boolean }
type NavGroup = { label: string; items: NavItem[]; section?: string }
type PanelNav = {
    home: { href: string; active: boolean; label?: string }
    inSettings: boolean
    groups: NavGroup[]
    settings?: { href: string; active?: boolean }
    profile: { href: string; label: string }
    user: { name: string; email: string; marketplace: string; avatar: string | null }
    logoutUrl: string
    csrf: string
    module?: { selected: string | null; context?: 'platform' | 'dispatch' | 'module'; url: string; createUrl: string | null; createHref: string | null; choices: { id: number; key: string; name: string; type?: string; icon?: string | null; selected: boolean }[] } | null
}

const moduleIconProps = { size: '1em', 'aria-hidden': true as const }

registerIcons({
    shoppingBag: <ShoppingBag {...moduleIconProps} />,
    cross: <Cross {...moduleIconProps} />,
    store: <Store {...moduleIconProps} />,
    utensils: <Utensils {...moduleIconProps} />,
    gift: <Gift {...moduleIconProps} />,
    car: <Car {...moduleIconProps} />,
})

const MODULE_TYPE_ICON: Record<string, IconName> = {
    grocery: 'shoppingBag' as IconName,
    pharmacy: 'cross' as IconName,
    shop: 'store' as IconName,
    food: 'utensils' as IconName,
    parcel: 'gift' as IconName,
    rental: 'car' as IconName,
    ecommerce: 'store' as IconName,
    supermarket: 'store' as IconName,
}


function ContentSlot() {
    const ref = useRef<HTMLDivElement>(null)
    const [fade, setFade] = useState(false)

    useEffect(() => {
        const template = document.getElementById('panel-content') as HTMLTemplateElement | null
        const frame = ref.current
        if (template && frame && frame.childNodes.length === 0) {
            frame.append(...Array.from(template.content.childNodes))
            const settingsHost = frame.querySelector('#settings-app')
            const settingsPayload = frame.querySelector('#settings-payload')
            if (settingsHost instanceof HTMLElement && settingsPayload?.textContent) {
                const settingsRoot = createRoot(settingsHost)
                settingsRoot.render(<SettingsApp data={JSON.parse(settingsPayload.textContent) as SettingsPayload} />)
                ;(settingsHost as HTMLElement & { __settingsRoot?: Root }).__settingsRoot = settingsRoot
            }
            const modulesHost = frame.querySelector('#modules-app')
            const modulesPayload = frame.querySelector('#modules-payload')
            if (modulesHost instanceof HTMLElement && modulesPayload?.textContent) {
                createRoot(modulesHost).render(<ModulesApp data={JSON.parse(modulesPayload.textContent) as ModulesPayload} />)
            }
            const thirdPartyHost = frame.querySelector('#third-party-app')
            const thirdPartyNav = frame.querySelector('#third-party-nav')
            if (thirdPartyHost instanceof HTMLElement && thirdPartyNav?.textContent) {
                createRoot(thirdPartyHost).render(<ThirdPartyShell nav={JSON.parse(thirdPartyNav.textContent) as ThirdPartyNav} />)
            }
            const taxHost = frame.querySelector('#tax-app')
            const taxPayload = frame.querySelector('#tax-payload')
            if (taxHost instanceof HTMLElement && taxPayload?.textContent) {
                createRoot(taxHost).render(<TaxApp data={JSON.parse(taxPayload.textContent)} />)
            }
            const transactionsHost = frame.querySelector('#package-transactions-app')
            const transactionsPayload = frame.querySelector('#package-transactions-payload')
            if (transactionsHost instanceof HTMLElement && transactionsPayload?.textContent) {
                createRoot(transactionsHost).render(<PackageTransactionsApp data={JSON.parse(transactionsPayload.textContent) as TransactionsPayload} />)
            }
            const packageSettingsHost = frame.querySelector('#package-settings-app')
            const packageSettingsPayload = frame.querySelector('#package-settings-payload')
            if (packageSettingsHost instanceof HTMLElement && packageSettingsPayload?.textContent) {
                createRoot(packageSettingsHost).render(<PackageSettingsApp data={JSON.parse(packageSettingsPayload.textContent) as PackageSettingsPayload} />)
            }
            const subscriberListHost = frame.querySelector('#subscriber-list-app')
            const subscriberListPayload = frame.querySelector('#subscriber-list-payload')
            if (subscriberListHost instanceof HTMLElement && subscriberListPayload?.textContent) {
                createRoot(subscriberListHost).render(<SubscriberListApp data={JSON.parse(subscriberListPayload.textContent) as SubscriberListPayload} />)
            }
            const subscribersHost = frame.querySelector('#subscribers-app')
            const subscribersPayload = frame.querySelector('#subscribers-payload')
            if (subscribersHost instanceof HTMLElement && subscribersPayload?.textContent) {
                createRoot(subscribersHost).render(<SubscribersApp data={JSON.parse(subscribersPayload.textContent) as SubscribersPayload} />)
            }
            const plansHost = frame.querySelector('#plans-app')
            const plansPayload = frame.querySelector('#plans-payload')
            if (plansHost instanceof HTMLElement && plansPayload?.textContent) {
                createRoot(plansHost).render(<PlansApp data={JSON.parse(plansPayload.textContent) as PlansPayload} />)
            }
            const zonesHost = frame.querySelector('#zones-app')
            const zonesPayload = frame.querySelector('#zones-payload')
            if (zonesHost instanceof HTMLElement && zonesPayload?.textContent) {
                createRoot(zonesHost).render(<ZonesApp data={JSON.parse(zonesPayload.textContent) as ZonesPayload} />)
            }
            const zoneActions = frame.querySelector('#zone-actions')
            const zoneActionsPayload = frame.querySelector('#zone-actions-payload')
            if (zoneActions instanceof HTMLElement && zoneActionsPayload?.textContent) {
                const data = JSON.parse(zoneActionsPayload.textContent) as { refresh: string; add: string }
                createRoot(zoneActions).render(<ZoneActions refresh={data.refresh} add={data.add} />)
            }
            const zoneMetrics = frame.querySelector('#zone-metrics')
            const zoneMetricsPayload = frame.querySelector('#zone-metrics-payload')
            if (zoneMetrics instanceof HTMLElement && zoneMetricsPayload?.textContent) {
                const data = JSON.parse(zoneMetricsPayload.textContent) as { items: { label: string; value: string }[] }
                createRoot(zoneMetrics).render(<ZoneMetrics items={data.items} />)
            }
            try {
                initProfilePhoto(frame)
                initProfilePhone(frame)
                initProfileSave(frame)
            } catch (error) {
                console.error(error)
            }
        }
        const main = frame?.querySelector('.main')
        if (!main) {
            return
        }
        const update = () => {
            setFade(main.scrollTop + main.clientHeight < main.scrollHeight - 12)
        }
        update()
        main.addEventListener('scroll', update, { passive: true })
        const observer = new ResizeObserver(update)
        observer.observe(main)
        if (main.firstElementChild) {
            observer.observe(main.firstElementChild)
        }
        return () => {
            main.removeEventListener('scroll', update)
            observer.disconnect()
        }
    }, [])

    return (
        <div className="relative min-h-0 flex-1">
            <div ref={ref} className="h-full min-h-0" />
            {fade ? <div className="content-fade" aria-hidden="true" /> : null}
        </div>
    )
}

const MODULE_COPY: Record<string, { detail: string }> = {
    ecommerce: { detail: 'Manage products, orders, and stores' },
    food: { detail: 'Manage restaurants, menus, and orders' },
    grocery: { detail: 'Manage groceries, inventory, and orders' },
    pharmacy: { detail: 'Manage healthcare and medicines' },
    supermarket: { detail: 'Manage groceries, inventory, and orders' },
}

function moduleIcon(choice: { key: string; type?: string }): IconName {
    return MODULE_TYPE_ICON[choice.type ?? ''] ?? MODULE_TYPE_ICON[choice.key] ?? ('viewColumns' as IconName)
}

function SwitchRow({
    icon,
    iconUrl,
    title,
    detail,
    selected,
    action,
    moduleId,
    context,
    csrf,
}: {
    icon: IconName | LucideIcon
    iconUrl?: string | null
    title: string
    detail: string
    selected: boolean
    action: string
    moduleId?: number
    context?: string
    csrf: string
}) {
    return (
        <form method="post" action={action}>
            <input type="hidden" name="_token" value={csrf} />
            {moduleId ? <input type="hidden" name="business_module_id" value={moduleId} /> : null}
            {context ? <input type="hidden" name="panel_context" value={context} /> : null}
            <button
                type="submit"
                className={`flex w-full cursor-pointer items-center gap-3 rounded-xl border px-3 py-2.5 text-left transition-colors ${selected ? 'border-foreground bg-muted hover:bg-accent' : 'border-border bg-background hover:bg-accent'}`}
            >
                <span className="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-background text-foreground">
                    {iconUrl ? <img src={iconUrl} alt="" className="size-9 object-cover" /> : <Icon icon={icon} />}
                </span>
                <span className="min-w-0 flex-1">
                    <span className="block text-sm font-medium">{title}</span>
                    <span className="block truncate text-xs text-muted-foreground">{detail}</span>
                </span>
                {selected ? <Icon icon="check" /> : null}
            </button>
        </form>
    )
}

type DockPlace = { side: 'left' | 'right'; top: number }

const DOCK_KEY = 'vendora.moduleDock'

function loadDock(): DockPlace {
    try {
        const raw = localStorage.getItem(DOCK_KEY)
        if (raw) {
            const parsed = JSON.parse(raw) as DockPlace
            if ((parsed.side === 'left' || parsed.side === 'right') && Number.isFinite(parsed.top)) {
                return { side: parsed.side, top: parsed.top }
            }
        }
    } catch {
        /* keep the default place */
    }
    return { side: 'right', top: 96 }
}

function clampDockTop(top: number) {
    const max = Math.max(8, window.innerHeight - 48)
    return Math.min(max, Math.max(8, top))
}

function sidebarEdge() {
    const box = document.querySelector('.astryx-side-nav')
    if (!box) {
        return 0
    }
    return Math.round(box.getBoundingClientRect().right)
}

function ThemeToggle() {
    const { mode, toggle } = useThemeMode()
    const dark = mode === 'dark'
    return (
        <button
            type="button"
            aria-label={dark ? 'Switch to light mode' : 'Switch to dark mode'}
            aria-pressed={dark}
            className="flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border bg-background text-foreground transition-colors hover:bg-accent"
            onClick={toggle}
        >
            <Icon icon={dark ? Sun : Moon} />
        </button>
    )
}

function ModuleDock({ nav }: { nav: PanelNav }) {
    const [open, setOpen] = useState(false)
    const [place, setPlace] = useState<DockPlace>(loadDock)
    const [edge, setEdge] = useState(0)
    const dock = useRef<HTMLDivElement>(null)

    useEffect(() => {
        const sync = () => setEdge(sidebarEdge())
        sync()
        const box = document.querySelector('[data-slot="sidebar-container"]')
        const observer = box ? new ResizeObserver(sync) : null
        if (box && observer) {
            observer.observe(box)
        }
        window.addEventListener('resize', sync)
        return () => {
            observer?.disconnect()
            window.removeEventListener('resize', sync)
        }
    }, [])

    const onGripDown = (event: ReactPointerEvent<HTMLSpanElement>) => {
        event.preventDefault()
        event.stopPropagation()
        const startX = event.clientX
        const startY = event.clientY
        const origin = place.top
        setOpen(false)
        try {
            event.currentTarget.setPointerCapture(event.pointerId)
        } catch {
            /* window listeners still follow the pointer */
        }

        const move = (ev: PointerEvent) => {
            const side = ev.clientX < window.innerWidth / 2 ? 'left' : 'right'
            setPlace({ side, top: clampDockTop(origin + (ev.clientY - startY)) })
        }
        const up = (ev: PointerEvent) => {
            window.removeEventListener('pointermove', move)
            window.removeEventListener('pointerup', up)
            const moved = Math.abs(ev.clientX - startX) > 3 || Math.abs(ev.clientY - startY) > 3
            if (!moved) {
                return
            }
            setPlace((current) => {
                const next = { side: current.side, top: clampDockTop(current.top) }
                localStorage.setItem(DOCK_KEY, JSON.stringify(next))
                return next
            })
        }
        window.addEventListener('pointermove', move)
        window.addEventListener('pointerup', up)
    }

    useEffect(() => {
        if (!open) {
            return
        }
        const onPointer = (event: MouseEvent) => {
            const target = event.target as HTMLElement
            if (target.closest('[data-slot="dialog-content"]')) {
                return
            }
            if (dock.current && !dock.current.contains(target)) {
                setOpen(false)
            }
        }
        document.addEventListener('mousedown', onPointer)
        return () => document.removeEventListener('mousedown', onPointer)
    }, [open])

    if (!nav.module) {
        return null
    }
    const inDispatch = nav.module.context === 'dispatch'
    const selectedChoice = nav.module.choices.find((choice) => choice.selected)
    const selectedIcon: IconName | LucideIcon = inDispatch ? 'chevronRight' : selectedChoice ? moduleIcon(selectedChoice) : Settings
    const selectedLabel = inDispatch ? 'Dispatch' : nav.module.selected ?? 'Platform'

    const onLeft = place.side === 'left'
    const openUp = place.top > window.innerHeight * 0.55

    return (
        <div
            ref={dock}
            className={`group fixed z-40 ${onLeft ? '' : 'right-0'}`}
            style={onLeft ? { top: place.top, left: edge } : { top: place.top }}
        >
            {open ? (
                <button
                    type="button"
                    aria-label="Close quick switch"
                    className="fixed inset-0 z-30 cursor-default border-0 bg-black/15 backdrop-blur-[2px]"
                    onClick={() => setOpen(false)}
                />
            ) : null}
            <div className={`relative z-40 flex items-center overflow-hidden bg-neutral-950 shadow-md transition-opacity duration-300 ease-out hover:opacity-100 ${onLeft ? 'rounded-r-xl' : 'rounded-l-xl'} ${open ? 'opacity-100' : 'opacity-45'}`} style={{ color: '#fff' }}>
                <button type="button" className="flex cursor-pointer items-center" style={{ color: '#fff', cursor: 'pointer' }} onClick={() => setOpen((value) => !value)} aria-label={selectedLabel}>
                    <span className="flex size-10 shrink-0 items-center justify-center overflow-hidden">
                        {selectedChoice?.icon && !inDispatch ? <img src={selectedChoice.icon} alt="" className="size-6 rounded object-cover" /> : <Icon icon={selectedIcon} />}
                    </span>
                    <span className={`overflow-hidden text-xs font-medium whitespace-nowrap transition-all duration-300 ease-out ${open ? 'max-w-28 pr-1 opacity-100' : 'max-w-0 opacity-0 group-hover:max-w-28 group-hover:pr-1 group-hover:opacity-100'}`} style={{ color: '#fff' }}>
                        {selectedLabel}
                    </span>
                </button>
                <span
                    role="button"
                    aria-label="Drag to move"
                    tabIndex={0}
                    className={`flex h-10 shrink-0 cursor-grab items-center justify-center overflow-hidden touch-none transition-all duration-300 ease-out active:cursor-grabbing ${open ? 'w-6 opacity-100' : 'w-0 opacity-0 group-hover:w-6 group-hover:opacity-100'}`}
                    onPointerDown={onGripDown}
                >
                    <Icon icon="menu" />
                </span>
            </div>
            {open ? (
                <div className={`module-dock absolute z-40 w-80 rounded-2xl border bg-popover p-3 text-popover-foreground shadow-xl ${onLeft ? 'left-full ml-3' : 'right-full mr-3'} ${openUp ? 'bottom-0' : 'top-0'}`}>
                    <div className="flex items-start gap-3 px-1">
                        <span className="flex size-9 items-center justify-center rounded-lg bg-muted text-foreground">
                            <Icon icon="info" />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-sm font-semibold">Quick switch</p>
                            <p className="text-xs text-muted-foreground">Switch to platform settings, dispatch, or a module</p>
                        </div>
                        <button type="button" className="rounded-md p-1 text-muted-foreground hover:bg-accent" aria-label="Close" onClick={() => setOpen(false)}>
                            <Icon icon="close" />
                        </button>
                    </div>
                    <div className="mt-3 flex max-h-80 flex-col gap-2 overflow-auto">
                        <div className="flex flex-col gap-2 rounded-xl bg-muted p-2">
                        <SwitchRow
                            icon={Settings}
                            title="Platform settings"
                            detail="Manage global platform configuration"
                            selected={!inDispatch && !nav.module.selected}
                            action={nav.module.url}
                            csrf={nav.csrf}
                        />
                        <SwitchRow
                            icon="chevronRight"
                            title="Dispatch management"
                            detail="Open the dispatch panel"
                            selected={inDispatch}
                            action={nav.module.url}
                            context="dispatch"
                            csrf={nav.csrf}
                        />
                        {nav.module.choices.map((choice) => {
                            const copy = MODULE_COPY[choice.key] ?? { detail: 'Open this module' }
                            return (
                                <SwitchRow
                                    key={choice.id}
                                    icon={moduleIcon(choice)}
                                    iconUrl={choice.icon}
                                    title={choice.name}
                                    detail={copy.detail}
                                    selected={choice.selected}
                                    action={nav.module?.url ?? ''}
                                    moduleId={choice.id}
                                    csrf={nav.csrf}
                                />
                            )
                        })}
                        </div>
                        <div className="flex items-center gap-2">
                            {nav.module.createHref ? (
                                <a
                                    href={nav.module.createHref}
                                    className="flex h-11 min-w-0 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed text-sm font-medium transition-colors hover:border-foreground hover:bg-accent"
                                >
                                    <Icon icon="upload" />
                                    Add module
                                </a>
                            ) : <span className="flex-1" />}
                            <ThemeToggle />
                        </div>
                    </div>
                </div>
            ) : null}
        </div>
    )
}

function PanelApp({ nav }: { nav: PanelNav }) {
    return (
        <>
            <AdminShell nav={nav}>
                <ContentSlot />
            </AdminShell>
            <ModuleDock nav={nav} />
        </>
    )
}

const root = document.getElementById('panel-root')
const payload = document.getElementById('panel-nav')

const loader = document.getElementById('top-loader')
if (loader) {
    window.setTimeout(() => loader.classList.add('is-done'), 280)
}

if (root && payload?.textContent) {
    createRoot(root).render(<PanelApp nav={JSON.parse(payload.textContent) as PanelNav} />)
}
