import { memo, useEffect, useState, useRef } from 'react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Badge } from '@astryxdesign/core/Badge'
import { Button } from '@astryxdesign/core/Button'
import { Card } from '@astryxdesign/core/Card'
import { DropdownMenu } from '@astryxdesign/core/DropdownMenu'
import { EmptyState } from '@astryxdesign/core/EmptyState'
import { Icon, registerIcons } from '@astryxdesign/core/Icon'
import { MoreMenu } from '@astryxdesign/core/MoreMenu'
import { Divider } from '@astryxdesign/core/Divider'
import { HStack, Layout, LayoutContent, LayoutFooter, LayoutHeader, StackItem, VStack } from '@astryxdesign/core/Layout'
import { Switch } from '@astryxdesign/core/Switch'
import { Table, proportional, pixel, useTableSortable, useTableSortableState } from '@astryxdesign/core/Table'
import type { TableColumn } from '@astryxdesign/core/Table'
import { Heading, Text } from '@astryxdesign/core/Text'
import { TextArea, TextInput } from '@astryxdesign/core'
import { Eye, EyeOff, Filter, Minus, PenLine, Pencil, Plus, Trash2 } from 'lucide-react'

const zoneIconProps = { size: '1em', 'aria-hidden': true as const }

registerIcons({
    penLine: <PenLine {...zoneIconProps} />,
    pencil: <Pencil {...zoneIconProps} />,
    plus: <Plus {...zoneIconProps} />,
    minus: <Minus {...zoneIconProps} />,
    trash: <Trash2 {...zoneIconProps} />,
    eye: <Eye {...zoneIconProps} />,
    eyeOff: <EyeOff {...zoneIconProps} />,
})

type ZonePoint = { lat: number; lng: number }

type ZoneRow = {
    id: string
    name: string
    description: string
    status: 'active' | 'inactive'
    statusLabel: string
    color: string
    area: string
    created: string
    path: ZonePoint[]
    isDefault: boolean
    editHref: string
    statusUrl: string
    defaultUrl: string
    deleteUrl: string
}

type ZoneEditorForm = {
    title: string
    action: string
    cancelHref: string
    csrf: string
    name: string
    description: string
    active: boolean
    color: string
    colors: string[]
    path: ZonePoint[]
    area: string
    distance: string
    mapKey: string
    mapHref: string
    autocomplete: string
    place: string
    error: string | null
    others: { name: string; color: string; status?: string; path: ZonePoint[] }[]
}

export type ZonesPayload = {
    mode?: 'list' | 'form'
    csrf: string
    addHref: string
    mapHref: string
    mapKey: string
    error: string | null
    stats: { total: number; active: number; inactive: number; coverage: string; coverageLabel: string }
    zones: ZoneRow[]
    form?: ZoneEditorForm
}

function post(url: string, csrf: string, fields: Record<string, string>) {
    const body = new FormData()
    body.append('_token', csrf)
    for (const [name, value] of Object.entries(fields)) {
        body.append(name, value)
    }
    fetch(url, { method: 'POST', body, credentials: 'same-origin' }).then((response) => {
        window.location.href = response.url
    })
}

function segmentHit(a: ZonePoint, b: ZonePoint, c: ZonePoint, d: ZonePoint) {
    const rx = b.lng - a.lng
    const ry = b.lat - a.lat
    const sx = d.lng - c.lng
    const sy = d.lat - c.lat
    const den = rx * sy - ry * sx
    if (Math.abs(den) < 1e-14) {
        return null
    }
    const qx = c.lng - a.lng
    const qy = c.lat - a.lat
    const t = (qx * sy - qy * sx) / den
    const u = (qx * ry - qy * rx) / den
    if (t < -1e-8 || t > 1 + 1e-8 || u < -1e-8 || u > 1 + 1e-8) {
        return null
    }
    return { t, lat: a.lat + t * ry, lng: a.lng + t * rx }
}

function insideZone(point: ZonePoint, path: ZonePoint[]) {
    let inside = false
    for (let i = 0, j = path.length - 1; i < path.length; j = i++) {
        const a = path[i]
        const b = path[j]
        const crosses = (a.lng > point.lng) !== (b.lng > point.lng)
            && point.lat < ((b.lat - a.lat) * (point.lng - a.lng)) / (b.lng - a.lng) + a.lat
        if (crosses) {
            inside = !inside
        }
    }
    return inside
}

function hatchPaths(path: ZonePoint[]) {
    let minLat = Infinity
    let maxLat = -Infinity
    let minLng = Infinity
    let maxLng = -Infinity
    path.forEach((point) => {
        minLat = Math.min(minLat, point.lat)
        maxLat = Math.max(maxLat, point.lat)
        minLng = Math.min(minLng, point.lng)
        maxLng = Math.max(maxLng, point.lng)
    })
    const span = Math.max(maxLat - minLat, maxLng - minLng)
    const step = span / 22
    if (step <= 0) {
        return []
    }
    const lines: ZonePoint[][] = []
    const clip = (from: ZonePoint, to: ZonePoint) => {
        const hits = []
        for (let i = 0; i < path.length; i++) {
            const hit = segmentHit(from, to, path[i], path[(i + 1) % path.length])
            if (hit) {
                hits.push(hit)
            }
        }
        if (insideZone(from, path)) {
            hits.push({ t: 0, ...from })
        }
        if (insideZone(to, path)) {
            hits.push({ t: 1, ...to })
        }
        hits.sort((left, right) => left.t - right.t)
        const unique = hits.filter((hit, index) => index === 0 || Math.abs(hit.t - hits[index - 1].t) > 1e-7)
        for (let i = 0; i + 1 < unique.length; i += 2) {
            lines.push([
                { lat: unique[i].lat, lng: unique[i].lng },
                { lat: unique[i + 1].lat, lng: unique[i + 1].lng },
            ])
        }
    }
    for (let sum = minLat - maxLng; sum <= maxLat - minLng + step * 0.01; sum += step) {
        clip({ lat: minLng + sum, lng: minLng }, { lat: maxLng + sum, lng: maxLng })
    }
    for (let sum = minLat + minLng; sum <= maxLat + maxLng + step * 0.01; sum += step) {
        clip({ lat: sum - minLng, lng: minLng }, { lat: sum - maxLng, lng: maxLng })
    }
    return lines
}

function paintZones(map: GoogleMap, zones: ZoneRow[], selected: string) {
    const google = window.google
    if (!google?.maps) {
        return
    }
    const previous = map.__vendoraShapes || {}
    const markers = map.__vendoraLabels || []
    const hatches = map.__vendoraHatch || []
    markers.forEach((marker) => marker.setMap(null))
    hatches.forEach((line) => line.setMap(null))
    const shapes: Record<string, GooglePolygon> = {}
    const labels: GoogleMarker[] = []
    const nextHatch: GooglePolygon[] = []
    const bounds = new google.maps.LatLngBounds()
    let any = false
    zones.forEach((zone) => {
        if (!Array.isArray(zone.path) || zone.path.length < 3) {
            return
        }
        const path = zone.path.map((point) => ({ lat: Number(point.lat), lng: Number(point.lng) }))
        path.forEach((point) => {
            bounds.extend(point)
            any = true
        })
        if (previous[zone.id]) {
            previous[zone.id].setMap(null)
        }
        const on = zone.id === selected
        const off = zone.status !== 'active'
        const polygon = new google.maps.Polygon({
            paths: path,
            strokeColor: zone.color,
            strokeOpacity: 1,
            strokeWeight: on ? 3 : 2,
            fillColor: zone.color,
            fillOpacity: off ? 0.16 : on ? 0.35 : 0.16,
            map,
        })
        polygon.addListener('click', () => {
            map.__vendoraChoose?.(zone.id)
        })
        shapes[zone.id] = polygon
        if (off) {
            hatchPaths(path).forEach((line) => {
                nextHatch.push(new google.maps.Polyline({
                    path: line,
                    strokeColor: zone.color,
                    strokeOpacity: 1,
                    strokeWeight: 1,
                    clickable: false,
                    map,
                }))
            })
        }
        const lat = path.reduce((sum, point) => sum + point.lat, 0) / path.length
        const lng = path.reduce((sum, point) => sum + point.lng, 0) / path.length
        labels.push(new google.maps.Marker({
            position: { lat, lng },
            map,
            clickable: false,
            icon: { path: google.maps.SymbolPath.CIRCLE, scale: 0 },
            label: { text: zone.isDefault ? `${zone.name} · Default` : zone.name, color: '#202223', fontSize: '13px', fontWeight: '650' },
        }))
    })
    map.__vendoraShapes = shapes
    map.__vendoraLabels = labels
    map.__vendoraHatch = nextHatch
    if (any && !map.__vendoraFitted) {
        map.fitBounds(bounds, 40)
        map.__vendoraFitted = true
    }
}

function MapSearch({ disabled }: { disabled: boolean }) {
    const [value, setValue] = useState('')
    return (
        <div className="map-search">
            <TextInput id="zone-search" label="Search location" isLabelHidden placeholder="Search location" startIcon="search" value={value} onChange={setValue} isDisabled={disabled} width="100%" />
            <div className="map-suggest" id="zone-suggest" hidden />
        </div>
    )
}

const SaveZoneButton = memo(function SaveZoneButton({ disabled }: { disabled: boolean }) {
    return <Button id="zone-submit" label="Save zone" variant="primary" type="submit" isDisabled={disabled} />
})

const ZoneDrawStatus = memo(function ZoneDrawStatus({ area, distance }: { area: string; distance: string }) {
    return (
        <VStack gap={3}>
            <div className="zone-stat-cards">
                <Card padding={3}><VStack gap={0.5}><Text type="supporting" color="secondary">Area</Text><Heading level={3}><span id="zone-area">0 km²</span></Heading></VStack></Card>
                <Card padding={3}><VStack gap={0.5}><Text type="supporting" color="secondary">Points</Text><Heading level={3}><span id="zone-points">0</span></Heading></VStack></Card>
                <Card padding={3}><VStack gap={0.5}><Text type="supporting" color="secondary">Bounds</Text><Heading level={3}><span id="zone-bounds">—</span></Heading></VStack></Card>
            </div>
            <p id="zone-draw-note" hidden />
            <div id="zone-path">
                <input type="hidden" name="area_m2" id="zone-area-value" value={area} />
                <input type="hidden" name="distance_m" id="zone-distance-value" value={distance} />
            </div>
        </VStack>
    )
})

const ZoneMapColumn = memo(function ZoneMapColumn({ form }: { form: ZoneEditorForm }) {
    const [othersOn, setOthersOn] = useState(false)
    return (
        <Card padding={4}>
            <VStack gap={3}>
                {form.mapKey === '' ? <Text type="supporting" color="secondary">Add a Map API key under <a href={form.mapHref}>Map APIs</a> before drawing a zone.</Text> : null}
                <HStack className="zone-map-toolbar" gap={3} vAlign="center">
                    <StackItem size="fill">
                        <MapSearch disabled={form.mapKey === ''} />
                    </StackItem>
                    <div className="map-type">
                        <button type="button" className="is-on" data-type="roadmap">Map</button>
                        <button type="button" data-type="hybrid">Satellite</button>
                    </div>
                </HStack>
                <div className="map-stage" id="zone-map-stage" data-key={form.mapKey} data-path={JSON.stringify(form.path)} data-color={form.color} data-autocomplete={form.autocomplete} data-place={form.place}>
                    <div id="zone-map" className="map-test" />
                </div>
                <HStack className="zone-tools" gap={2} wrap="wrap">
                    <Button id="zone-draw" label="Draw polygon" variant="secondary" type="button" icon={<Icon icon="penLine" />} />
                    <Button id="zone-edit" label="Edit points" variant="secondary" type="button" icon={<Icon icon="pencil" />} />
                    <Button id="zone-add" label="Add point" variant="secondary" type="button" icon={<Icon icon="plus" />} />
                    <Button id="zone-remove" label="Remove point" variant="secondary" type="button" icon={<Icon icon="minus" />} />
                    <Button id="zone-clear" label="Clear" variant="destructive" type="button" icon={<Icon icon="trash" />} />
                    {form.others.length > 0 ? (
                        <Button
                            label={othersOn ? 'Hide other zones' : 'Show other zones'}
                            variant={othersOn ? 'primary' : 'secondary'}
                            type="button"
                            icon={<Icon icon={othersOn ? 'eyeOff' : 'eye'} />}
                            onClick={() => {
                                const next = !othersOn
                                setOthersOn(next)
                                window.vendoraToggleOtherZones?.(next)
                            }}
                        />
                    ) : null}
                </HStack>
                {othersOn ? (
                    <div className="zone-existing">
                        {form.others.map((zone) => (
                            <span key={zone.name}><i className="zone-swatch" style={{ background: zone.color }} />{zone.name}</span>
                        ))}
                    </div>
                ) : null}
            </VStack>
            <script type="application/json" id="zone-existing-data">{JSON.stringify(form.others)}</script>
        </Card>
    )
})

function ZoneEditor({ form }: { form: ZoneEditorForm }) {
    const [name, setName] = useState(form.name)
    const [description, setDescription] = useState(form.description)
    const [active, setActive] = useState(form.active)
    const [color, setColor] = useState(form.color)
    const [custom, setCustom] = useState(form.colors.includes(form.color) ? '#ffffff' : form.color)
    const chooseColor = (next: string) => {
        setColor(next)
        window.dispatchEvent(new CustomEvent('vendora-zone-color', { detail: next }))
    }
    const customOn = !form.colors.includes(color)
    const [canSave, setCanSave] = useState(form.path.length >= 3)
    useEffect(() => {
        const onPoints = (event: Event) => setCanSave((event as CustomEvent<number>).detail >= 3)
        window.addEventListener('vendora-zone-points', onPoints)
        window.vendoraBootZoneEditor?.()
        return () => window.removeEventListener('vendora-zone-points', onPoints)
    }, [])

    return (
        <form id="zone-form" className="zone-editor-form" method="post" action={form.action}>
            <input type="hidden" name="_token" value={form.csrf} />
            <input type="hidden" name="status" value={active ? 'active' : 'inactive'} />
            <Layout
                className="zone-editor"
                height="fill"
                content={
                    <LayoutContent role="main" padding={6}>
                        <VStack gap={4}>
                            <Heading level={1}>{form.title}</Heading>
                            {form.error ? <Text color="accent">{form.error}</Text> : null}
                            <div className="zone-setup">
                                <Card padding={4}>
                                    <VStack gap={4}>
                                            <TextInput id="zone-name" label="Zone name" htmlName="name" isRequired value={name} onChange={setName} maxLength={120} placeholder="West zone" />
                                            <Switch label="Active" description="This zone can be used for delivery" labelPosition="start" value={active} onChange={setActive} />
                                            <VStack gap={2}>
                                                <Text weight="medium">Zone color</Text>
                                                <input type="hidden" name="color" value={color} />
                                                <div className="zone-colors">
                                                    {form.colors.map((item) => (
                                                        <label key={item} title={item}>
                                                            <input type="radio" checked={color === item} onChange={() => chooseColor(item)} />
                                                            <span style={{ background: item }} />
                                                        </label>
                                                    ))}
                                                    <label className={customOn ? 'zone-color-custom is-on' : 'zone-color-custom'} title="Custom color">
                                                        <input type="color" aria-label="Custom color" value={customOn ? color : custom} onChange={(event) => { setCustom(event.target.value); chooseColor(event.target.value) }} />
                                                        <span style={customOn ? { background: color } : undefined} />
                                                    </label>
                                                </div>
                                            </VStack>
                                            <TextArea id="zone-description" label="Short description" htmlName="description" value={description} onChange={setDescription} rows={4} maxLength={200} htmlMaxLength={200} placeholder="Which area this zone covers" />
                                            <span id="zone-description-count" hidden />
                                            <ZoneDrawStatus area={form.area} distance={form.distance} />
                                    </VStack>
                                </Card>
                                <ZoneMapColumn form={form} />
                            </div>
                        </VStack>
                    </LayoutContent>
                }
                footer={
                    <LayoutFooter hasDivider padding={6}>
                        <HStack gap={2}>
                            <StackItem size="fill" />
                            <Button label="Cancel" variant="secondary" href={form.cancelHref} />
                            <SaveZoneButton disabled={!canSave} />
                        </HStack>
                    </LayoutFooter>
                }
            />
        </form>
    )
}

export function ZonesApp({ data }: { data: ZonesPayload }) {
    const { mode } = useThemeMode()
    if (data.mode === 'form' && data.form) {
        return (
            <Theme theme={vendoraTheme} mode={mode}>
                <ZoneEditor form={data.form} />
            </Theme>
        )
    }
    return <ZoneList data={data} />
}

function ZoneList({ data }: { data: ZonesPayload }) {
    const { mode } = useThemeMode()
    const [query, setQuery] = useState('')
    const [filter, setFilter] = useState('all')
    const [selected, setSelected] = useState(data.zones[0]?.id ?? '')
    const [mapType, setMapType] = useState('roadmap')
    const mapNode = useRef<HTMLDivElement>(null)
    const mapRef = useRef<GoogleMap | null>(null)
    const selectedRef = useRef(selected)
    selectedRef.current = selected
    const rows = data.zones.filter((zone) => {
        if (filter === 'active' && zone.status !== 'active') {
            return false
        }
        if (filter === 'inactive' && zone.status !== 'inactive') {
            return false
        }
        const needle = query.trim().toLowerCase()
        if (needle === '') {
            return true
        }
        return `${zone.name} ${zone.description} ${zone.area}`.toLowerCase().includes(needle)
    })
    const { sortedData, sortConfig } = useTableSortableState<ZoneRow>({
        data: rows,
        defaultSort: [{ sortKey: 'name', direction: 'ascending' }],
        comparators: {
            statusLabel: (a, b) => a.statusLabel.localeCompare(b.statusLabel),
        },
    })
    const sortablePlugin = useTableSortable<ZoneRow>(sortConfig)

    useEffect(() => {
        const node = mapNode.current
        if (!node || data.mapKey === '') {
            return
        }
        let cancel = false
        const boot = () => {
            if (cancel || !mapNode.current || !window.google?.maps?.Map) {
                return
            }
            if (mapRef.current) {
                return
            }
            const map = new window.google.maps.Map(mapNode.current, {
                center: { lat: 28.6139, lng: 77.209 },
                zoom: 11,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false,
                colorScheme: window.vendoraMapColorScheme?.(),
            })
            map.__vendoraChoose = (id: string) => setSelected(id)
            mapRef.current = map
            window.vendoraTrackMap?.(map)
            paintZones(map, data.zones, selectedRef.current)
        }
        if (window.google?.maps?.Map) {
            boot()
        } else if (!document.querySelector('script[data-vendora-zone-map]')) {
            window.vendoraZoneListMap = boot
            const script = document.createElement('script')
            script.dataset.vendoraZoneMap = '1'
            script.src = `https://maps.googleapis.com/maps/api/js?v=weekly&key=${encodeURIComponent(data.mapKey)}&callback=vendoraZoneListMap`
            script.async = true
            document.head.appendChild(script)
        } else {
            const wait = window.setInterval(() => {
                if (window.google?.maps?.Map) {
                    window.clearInterval(wait)
                    boot()
                }
            }, 200)
            return () => {
                cancel = true
                window.clearInterval(wait)
            }
        }
        return () => {
            cancel = true
        }
    }, [data.mapKey])

    useEffect(() => {
        const map = mapRef.current
        if (!map) {
            return
        }
        map.__vendoraChoose = (id: string) => setSelected(id)
        paintZones(map, data.zones, selected)
    }, [data.zones, selected])

    const columns: TableColumn<ZoneRow>[] = [
        {
            key: 'name',
            header: 'Zone (Area)',
            width: proportional(1.6),
            sortable: true,
            renderCell: (row) => (
                <button type="button" className={`zone-pick${row.id === selected ? ' is-on' : ''}${row.status === 'active' ? '' : ' is-off'}`} onClick={() => setSelected(row.id)}>
                    <VStack gap={0}>
                        <HStack gap={2} vAlign="center">
                            <Text weight="medium" color={row.status === 'active' ? undefined : 'secondary'}>{row.name}</Text>
                            {row.isDefault ? <Badge variant="info" label="Default" /> : null}
                        </HStack>
                        <Text type="supporting" color="secondary">{row.area}</Text>
                    </VStack>
                </button>
            ),
        },
        {
            key: 'statusLabel',
            header: 'Status',
            width: proportional(1),
            sortable: true,
            renderCell: (row) => <Badge variant={row.status === 'active' ? 'success' : 'error'} label={row.statusLabel} />,
        },
        {
            key: 'active',
            header: <HStack gap={1} vAlign="center"><span>Active</span><Icon icon="info" size="sm" /></HStack>,
            width: pixel(96),
            renderCell: (row) => (
                <Switch
                    label={`Active status for ${row.name}`}
                    isLabelHidden
                    value={row.status === 'active'}
                    onChange={(checked) => post(row.statusUrl, data.csrf, { status: checked ? 'active' : 'inactive' })}
                />
            ),
        },
        {
            key: 'actions',
            header: 'Actions',
            width: pixel(72),
            renderCell: (row) => (
                <MoreMenu
                    label={`Actions for ${row.name}`}
                    alignment="end"
                    items={[
                        { label: 'Edit', onClick: () => { window.location.href = row.editHref } },
                        ...(row.isDefault ? [] : [{ label: 'Set as default', onClick: () => post(row.defaultUrl, data.csrf, {}) }]),
                        { label: 'Delete', onClick: () => { if (window.confirm('Delete this zone?')) post(row.deleteUrl, data.csrf, {}) } },
                    ]}
                />
            ),
        },
    ]

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <Layout
                className="module-frame"
                height="fill"
                header={
                    <LayoutHeader padding={4}>
                        <VStack gap={3}>
                            <HStack wrap="wrap" gap={3} vAlign="center">
                                <StackItem size="fill">
                                    <VStack gap={1}>
                                        <Heading level={1}>Zones</Heading>
                                        <Text type="supporting" color="secondary">Create and manage delivery zones for your marketplace.</Text>
                                    </VStack>
                                </StackItem>
                                <Button label="Add zone" variant="primary" href={data.addHref} icon={<Icon icon={Plus} />} />
                            </HStack>
                            {data.error ? <Text color="accent">{data.error}</Text> : null}
                        </VStack>
                    </LayoutHeader>
                }
                content={
                    <LayoutContent role="main" padding={4}>
                        <div className="zone-board">
                            <VStack gap={3}>
                            <div className="zone-stat-cards">
                                <Card padding={3}>
                                    <VStack gap={0.5}>
                                        <Text type="supporting" color="secondary">Active zones</Text>
                                        <Heading level={3}>{data.stats.active}</Heading>
                                    </VStack>
                                </Card>
                                <Card padding={3}>
                                    <VStack gap={0.5}>
                                        <Text type="supporting" color="secondary">Inactive zones</Text>
                                        <Heading level={3}>{data.stats.inactive}</Heading>
                                    </VStack>
                                </Card>
                                <Card padding={3}>
                                    <VStack gap={0.5}>
                                        <Text type="supporting" color="secondary">Area covered</Text>
                                        <Heading level={3}>{data.stats.coverage}</Heading>
                                    </VStack>
                                </Card>
                            </div>
                            <Card padding={0}>
                                <HStack className="module-toolbar" vAlign="center" gap={3}>
                                    <StackItem size="fill">
                                        <TextInput label="Search zones" isLabelHidden placeholder="Search" startIcon="search" value={query} onChange={setQuery} width="100%" />
                                    </StackItem>
                                    <DropdownMenu
                                        button={{ label: 'Filter', variant: 'secondary', icon: <Icon icon={Filter} /> }}
                                        hasChevron={false}
                                        alignment="end"
                                        items={[
                                            { label: `All ${data.stats.total}`, onClick: () => setFilter('all') },
                                            { label: `Active ${data.stats.active}`, onClick: () => setFilter('active') },
                                            { label: `Inactive ${data.stats.inactive}`, onClick: () => setFilter('inactive') },
                                        ]}
                                    />
                                </HStack>
                                {data.zones.length === 0 ? (
                                    <EmptyState title="No zones yet" description="Draw a delivery area on the map to add your first zone." />
                                ) : sortedData.length === 0 ? (
                                    <EmptyState title="No zones match this view." description="Try another status or clear the search." />
                                ) : (
                                    <Table<ZoneRow> data={sortedData} columns={columns} idKey="id" hasHover plugins={{ sortable: sortablePlugin }} />
                                )}
                            </Card>
                            </VStack>
                            <div className="map-stage">
                                <div className="zone-map-count">{data.zones.length} {data.zones.length === 1 ? 'zone' : 'zones'}</div>
                                <div className="map-type">
                                    <button type="button" className={mapType === 'roadmap' ? 'is-on' : ''} onClick={() => { setMapType('roadmap'); mapRef.current?.setMapTypeId('roadmap') }}>Map</button>
                                    <button type="button" className={mapType === 'hybrid' ? 'is-on' : ''} onClick={() => { setMapType('hybrid'); mapRef.current?.setMapTypeId('hybrid') }}>Satellite</button>
                                </div>
                                {data.mapKey === '' ? (
                                    <p className="zone-draw-note">Add a Map API key under <a href={data.mapHref}>Map APIs</a> to see zones on the map.</p>
                                ) : (
                                    <div ref={mapNode} className="map-test" />
                                )}
                            </div>
                        </div>
                    </LayoutContent>
                }
            />
        </Theme>
    )
}

type GooglePolygon = { setMap: (map: GoogleMap | null) => void; addListener: (name: string, fn: () => void) => void }
type GoogleMarker = { setMap: (map: GoogleMap | null) => void }
type GoogleMap = {
    fitBounds: (bounds: object, padding: number) => void
    setMapTypeId: (type: string) => void
    __vendoraShapes?: Record<string, GooglePolygon>
    __vendoraLabels?: GoogleMarker[]
    __vendoraHatch?: GooglePolygon[]
    __vendoraFitted?: boolean
    __vendoraChoose?: (id: string) => void
}

declare global {
    interface Window {
        google?: {
            maps: {
                Map: new (node: HTMLElement, options: object) => GoogleMap
                Polygon: new (options: object) => GooglePolygon
                Polyline: new (options: object) => GooglePolygon
                Marker: new (options: object) => GoogleMarker
                LatLngBounds: new () => { extend: (point: ZonePoint) => void }
                SymbolPath: { CIRCLE: object }
            }
        }
        vendoraTrackMap?: (map: GoogleMap) => void
        vendoraMapColorScheme?: () => string
        vendoraZoneListMap?: () => void
        vendoraBootZoneEditor?: () => void
        vendoraToggleOtherZones?: (show: boolean) => void
    }
}
