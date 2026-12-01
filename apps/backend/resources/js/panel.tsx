import { createRoot, type Root } from 'react-dom/client'
import { SettingsApp, type SettingsPayload } from './settings-app'
import { ThirdPartyShell, type ThirdPartyNav } from './third-party-shell'
import { ModulesApp, type ModulesPayload } from './modules-app'
import { ZonesApp, type ZonesPayload } from './zones-app'
import { AdminShell } from './panel-shell'
import { ZoneActions, ZoneMetrics } from './zone-chrome'
import { initProfilePhone, initProfilePhoto, initProfileSave } from './profile-phone'
import { useEffect, useRef, useState, type PointerEvent as ReactPointerEvent } from 'react'
import { Icon } from '@astryxdesign/core'
import type { IconName } from '@astryxdesign/core/Icon'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog'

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
    module?: { selected: string | null; context?: 'platform' | 'dispatch' | 'module'; url: string; createUrl: string | null; choices: { id: number; key: string; name: string; selected: boolean }[] } | null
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

const MODULE_COPY: Record<string, { icon: IconName; detail: string }> = {
    ecommerce: { icon: 'check', detail: 'Manage products, orders, and stores' },
    food: { icon: 'menu', detail: 'Manage restaurants, menus, and orders' },
    grocery: { icon: 'copy', detail: 'Manage groceries, inventory, and orders' },
}

function SwitchRow({
    icon,
    title,
    detail,
    selected,
    action,
    moduleId,
    context,
    csrf,
}: {
    icon: IconName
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
                className={`flex w-full cursor-pointer items-center gap-3 rounded-xl border px-3 py-2.5 text-left transition-colors ${selected ? 'border-foreground bg-muted hover:bg-neutral-200' : 'border-border bg-background hover:border-neutral-400 hover:bg-accent'}`}
            >
                <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-background text-foreground">
                    <Icon icon={icon} />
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

function ModuleDock({ nav }: { nav: PanelNav }) {
    const [open, setOpen] = useState(false)
    const [adding, setAdding] = useState(false)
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
    const selectedIcon: IconName = inDispatch ? 'chevronRight' : selectedChoice ? (MODULE_COPY[selectedChoice.key]?.icon ?? 'viewColumns') : 'wrench'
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
                    <span className="flex size-10 shrink-0 items-center justify-center">
                        <Icon icon={selectedIcon} />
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
                <div className={`absolute z-40 w-80 rounded-2xl border bg-popover p-3 text-popover-foreground shadow-xl ${onLeft ? 'left-full ml-3' : 'right-full mr-3'} ${openUp ? 'bottom-0' : 'top-0'}`}>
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
                            icon="wrench"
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
                            const copy = MODULE_COPY[choice.key] ?? { icon: 'viewColumns' as const, detail: 'Open this module' }
                            return (
                                <SwitchRow
                                    key={choice.id}
                                    icon={copy.icon}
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
                        {nav.module.createUrl ? (
                            <button
                                type="button"
                                className="flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed text-sm font-medium transition-colors hover:border-foreground hover:bg-accent"
                                onClick={() => setAdding(true)}
                            >
                                <Icon icon="upload" />
                                Add module
                            </button>
                        ) : null}
                    </div>
                </div>
            ) : null}
            <Dialog open={adding} onOpenChange={setAdding}>
                <DialogContent className="sm:max-w-md">
                    <DialogTitle>Add module</DialogTitle>
                    <DialogDescription>Create a business module. You can switch to it after it is saved.</DialogDescription>
                    {nav.module.createUrl ? (
                        <form method="post" action={nav.module.createUrl} className="flex flex-col gap-3">
                            <input type="hidden" name="_token" value={nav.csrf} />
                            <label className="text-sm font-medium" htmlFor="module-name">Name
                                <Input id="module-name" name="name" required placeholder="Bakery" className="mt-1" autoFocus />
                            </label>
                            <div className="flex justify-end gap-2">
                                <Button type="button" variant="outline" onClick={() => setAdding(false)}>Cancel</Button>
                                <Button type="submit">Add module</Button>
                            </div>
                        </form>
                    ) : null}
                </DialogContent>
            </Dialog>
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
