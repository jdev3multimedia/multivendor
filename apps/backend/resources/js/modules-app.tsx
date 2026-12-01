import { useRef, useState, type ReactNode } from 'react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Avatar } from '@astryxdesign/core/Avatar'
import { Badge } from '@astryxdesign/core/Badge'
import { Button } from '@astryxdesign/core/Button'
import { Card } from '@astryxdesign/core/Card'
import { CheckboxList, CheckboxListItem } from '@astryxdesign/core/CheckboxList'
import { Dialog, DialogHeader } from '@astryxdesign/core/Dialog'
import { DropdownMenu } from '@astryxdesign/core/DropdownMenu'
import { EmptyState } from '@astryxdesign/core/EmptyState'
import { Icon, registerIcons } from '@astryxdesign/core/Icon'
import { MoreMenu } from '@astryxdesign/core/MoreMenu'
import { Divider } from '@astryxdesign/core/Divider'
import { HStack, Layout, LayoutContent, LayoutFooter, LayoutHeader, StackItem, VStack } from '@astryxdesign/core/Layout'
import { RadioList, RadioListItem } from '@astryxdesign/core/RadioList'
import { Switch } from '@astryxdesign/core/Switch'
import { Table, pixel, proportional, useTableSortable, useTableSortableState } from '@astryxdesign/core/Table'
import type { TableColumn } from '@astryxdesign/core/Table'
import { Heading, Text } from '@astryxdesign/core/Text'
import { TextArea, TextInput } from '@astryxdesign/core'
import { Car, Cross, Eye, FilePenLine, Filter, Gift, LayoutGrid, ShoppingBag, Store, Utensils, type LucideIcon } from 'lucide-react'
import { VisuallyHidden } from '@astryxdesign/core/VisuallyHidden'

type ModuleRow = Record<string, unknown> & {
    id: string
    name: string
    description: string
    status: 'enabled' | 'disabled'
    statusLabel: string
    type: string
    stores: number
    storeList: { id: string; name: string }[]
    visible: boolean
    blocked: boolean
    icon: string | null
    editHref: string
    zonesUrl: string
    zoneIds: string[]
}

type ZoneChoice = { id: string; name: string }

type ModuleForm = {
    title: string
    isNew: boolean
    action: string
    cancelHref: string
    note: string | null
    name: string
    description: string
    type: string
    types: { value: string; label: string; description: string | null; icon: string | null; blocked: boolean }[]
    icon: string | null
    thumbnail: string | null
    submit: string
    visible: boolean
}

export type ModulesPayload = {
    csrf: string
    mode: 'list' | 'form'
    listHref: string
    addHref: string | null
    toggleUrl: string
    filter: string
    query: string
    error: string | null
    stats: { total: number; enabled: number; disabled: number; stores: number }
    modules: ModuleRow[]
    zones: ZoneChoice[]
    form: ModuleForm | null
}

function go(href: string) {
    window.location.href = href
}

function post(url: string, csrf: string, fields: Record<string, string | string[]>) {
    const body = new FormData()
    body.append('_token', csrf)
    for (const [name, value] of Object.entries(fields)) {
        if (Array.isArray(value)) {
            value.forEach((item) => body.append(name, item))
        } else {
            body.append(name, value)
        }
    }
    fetch(url, { method: 'POST', body, credentials: 'same-origin' }).then((response) => {
        window.location.href = response.url
    })
}

const iconProps = { size: '1em', 'aria-hidden': true as const }

registerIcons({
    shoppingBag: <ShoppingBag {...iconProps} />,
    cross: <Cross {...iconProps} />,
    store: <Store {...iconProps} />,
    utensils: <Utensils {...iconProps} />,
    gift: <Gift {...iconProps} />,
    car: <Car {...iconProps} />,
})

function FormSection({ icon, title, text, children }: { icon: LucideIcon; title: string; text: string; children: ReactNode }) {
    return (
        <div className="module-form-section">
            <HStack gap={3} vAlign="start">
                <Icon icon={icon} />
                <VStack gap={1}>
                    <Heading level={3} accessibilityLevel={2}>{title}</Heading>
                    <Text type="supporting" color="secondary">{text}</Text>
                </VStack>
            </HStack>
            <div>{children}</div>
        </div>
    )
}

function ModuleEditor({ data }: { data: ModulesPayload }) {
    const form = data.form
    const [name, setName] = useState(form?.name ?? '')
    const [description, setDescription] = useState(form?.description ?? '')
    const [type, setType] = useState(form?.type ?? '')
    const [visible, setVisible] = useState(form?.visible ?? false)
    const [iconPreview, setIconPreview] = useState(form?.icon ?? null)
    const [thumbPreview, setThumbPreview] = useState(form?.thumbnail ?? null)
    const formRef = useRef<HTMLFormElement>(null)
    const canSave = name.trim() !== '' && type !== ''
    const selectedType = form?.types.find((item) => item.value === type)
    if (!form) {
        return null
    }

    const preview = (file: File | undefined, set: (value: string | null) => void, fallback: string | null) => {
        if (!file) {
            set(fallback)
            return
        }
        set(URL.createObjectURL(file))
    }

    return (
        <form
            ref={formRef}
            className="module-editor-form"
            method="post"
            action={form.action}
            encType="multipart/form-data"
            onSubmit={(event) => {
                if (!canSave) {
                    event.preventDefault()
                }
            }}
        >
            <input type="hidden" name="_token" value={data.csrf} />
            <input type="hidden" name="visible" value={visible ? '1' : '0'} />
            <Layout
                className="module-frame"
                height="fill"
                content={
                    <LayoutContent role="main" padding={6}>
                        <VStack gap={0}>
                            <Heading level={1}>{form.title}</Heading>
                            <Divider />
                            {data.error ? <Text color="accent">{data.error}</Text> : null}
                            <FormSection icon={FilePenLine} title="Basic details" text="Define the name and description of your module.">
                                <HStack gap={6} wrap="wrap" vAlign="start">
                                    <StackItem size="fill">
                                        <VStack gap={4}>
                                            <TextInput label="Module name" htmlName="name" isRequired value={name} onChange={setName} maxLength={80} placeholder="e.g. Grocery, Restaurant, Pharmacy" />
                                            <TextArea label="Module description" htmlName="description" value={description} onChange={setDescription} rows={4} maxLength={200} htmlMaxLength={200} placeholder="Describe what this module offers..." />
                                        </VStack>
                                    </StackItem>
                                    <HStack className="module-basic-media" gap={4} vAlign="start">
                                        <ImageField label="Icon (Ratio 1:1)" name="icon" preview={iconPreview} onFile={(file) => preview(file, setIconPreview, form.icon)} />
                                        <ImageField label="Thumbnail (Ratio 16:9)" name="thumbnail" preview={thumbPreview} wide onFile={(file) => preview(file, setThumbPreview, form.thumbnail)} />
                                    </HStack>
                                </HStack>
                            </FormSection>
                            <Divider />
                            <FormSection icon={LayoutGrid} title="Module type" text="Select the category for this module.">
                                <RadioList label="Module type" isLabelHidden htmlName="type" value={type} onChange={setType} isRequired size="sm" controlClassName="module-type-grid">
                                    {form.types.map((item) => (
                                        <RadioListItem
                                            key={item.value}
                                            className="module-type-card"
                                            label={item.label}
                                            description={item.description ?? undefined}
                                            startContent={<span className="module-type-icon"><Icon icon={item.icon || 'menu'} size="sm" /></span>}
                                            value={item.value}
                                        />
                                    ))}
                                </RadioList>
                            </FormSection>
                            <Divider />
                            <FormSection icon={Eye} title="Visibility" text="Control where this module is shown.">
                                <Switch
                                    label="Visible in app"
                                    description="Show this module in the customer app"
                                    labelPosition="start"
                                    value={visible}
                                    onChange={setVisible}
                                />
                            </FormSection>
                        </VStack>
                    </LayoutContent>
                }
                footer={
                    <LayoutFooter className="module-editor-head" hasDivider padding={6}>
                        <HStack className="module-create-bar" gap={4} vAlign="center">
                            <StackItem size="fill">
                                {name.trim() !== '' ? (
                                    <HStack gap={3} vAlign="center">
                                        {iconPreview ? (
                                            <img className="module-create-preview-icon" src={iconPreview} alt="" />
                                        ) : (
                                            <span className="module-type-icon"><Icon icon={selectedType?.icon || 'menu'} size="sm" /></span>
                                        )}
                                        <VStack gap={0}>
                                            <Text weight="medium">{name.trim()}</Text>
                                            <Text type="supporting" color="secondary">{selectedType?.label || 'Choose a type'}</Text>
                                        </VStack>
                                    </HStack>
                                ) : null}
                            </StackItem>
                            <HStack gap={2}>
                                <Button label="Cancel" variant="secondary" href={form.cancelHref} />
                                <Button label={form.submit} variant="primary" type="submit" isDisabled={!canSave} />
                            </HStack>
                        </HStack>
                    </LayoutFooter>
                }
            />
        </form>
    )
}

function ImageField({ label, name, preview, wide, onFile }: { label: string; name: string; preview: string | null; wide?: boolean; onFile: (file: File | undefined) => void }) {
    const inputRef = useRef<HTMLInputElement>(null)
    const open = () => inputRef.current?.click()
    return (
        <VStack gap={2}>
            <Text weight="medium">{label}</Text>
            {preview ? (
                <VStack gap={2}>
                    <img className={wide ? 'module-thumb' : 'module-icon-preview'} src={preview} alt="" />
                    <Button label="Replace" variant="secondary" size="sm" type="button" icon={<Icon icon="upload" size="sm" />} onClick={open} />
                </VStack>
            ) : (
                <VStack gap={1}>
                    <button type="button" className={wide ? 'module-upload-drop is-wide' : 'module-upload-drop'} onClick={open}>
                        <Icon icon="upload" />
                        <span>Upload image</span>
                    </button>
                    <Text type="supporting" color="secondary">PNG, JPG or WebP · Max 2 MB</Text>
                </VStack>
            )}
            <input
                ref={inputRef}
                name={name}
                type="file"
                accept="image/jpeg,image/png,image/webp,image/gif"
                hidden
                onChange={(event) => onFile(event.target.files?.[0])}
            />
        </VStack>
    )
}

export function ModulesApp({ data }: { data: ModulesPayload }) {
    const { mode } = useThemeMode()
    const [zoneModule, setZoneModule] = useState<ModuleRow | null>(null)
    const [zoneIds, setZoneIds] = useState<string[]>([])

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            {data.mode === 'form' ? (
                <ModuleEditor data={data} />
            ) : (
                <ModuleListWithZones data={data} zoneModule={zoneModule} setZoneModule={setZoneModule} zoneIds={zoneIds} setZoneIds={setZoneIds} />
            )}
        </Theme>
    )
}

function ModuleListWithZones({
    data,
    zoneModule,
    setZoneModule,
    zoneIds,
    setZoneIds,
}: {
    data: ModulesPayload
    zoneModule: ModuleRow | null
    setZoneModule: (row: ModuleRow | null) => void
    zoneIds: string[]
    setZoneIds: (ids: string[]) => void
}) {
    return (
        <>
            <ListBody data={data} onZones={(row) => { setZoneModule(row); setZoneIds(row.zoneIds) }} />
            <Dialog isOpen={zoneModule !== null} onOpenChange={(isOpen) => { if (!isOpen) setZoneModule(null) }} purpose="form" width={440}>
                <DialogHeader title="Zones this module uses" subtitle="A module can use more than one zone. Saving here does not change the zone itself." onOpenChange={() => setZoneModule(null)} />
                <VStack gap={4} padding={4}>
                    {data.zones.length === 0 ? (
                        <Text type="supporting">No zones yet. Add a zone first.</Text>
                    ) : (
                        <CheckboxList label="Zones" value={zoneIds} onChange={setZoneIds}>
                            {data.zones.map((zone) => (
                                <CheckboxListItem key={zone.id} label={zone.name} value={zone.id} />
                            ))}
                        </CheckboxList>
                    )}
                    <HStack gap={2}>
                        <Button label="Cancel" variant="secondary" onClick={() => setZoneModule(null)} />
                        <Button
                            label="Save"
                            variant="primary"
                            isDisabled={zoneModule === null}
                            onClick={() => {
                                if (zoneModule) {
                                    post(zoneModule.zonesUrl, data.csrf, { 'zone_ids[]': zoneIds })
                                }
                            }}
                        />
                    </HStack>
                </VStack>
            </Dialog>
        </>
    )
}

function ListBody({ data, onZones }: { data: ModulesPayload; onZones: (row: ModuleRow) => void }) {
    const [query, setQuery] = useState(data.query)
    const [filter, setFilter] = useState(data.filter)
    const rows = data.modules.filter((row) => {
        if (filter === 'enabled' && row.status !== 'enabled') {
            return false
        }
        if (filter === 'disabled' && row.status !== 'disabled') {
            return false
        }
        const needle = query.trim().toLowerCase()
        if (needle === '') {
            return true
        }
        return `${row.name} ${row.description} ${row.type}`.toLowerCase().includes(needle)
    })
    const { sortedData, sortConfig } = useTableSortableState<ModuleRow>({
        data: rows,
        defaultSort: [{ sortKey: 'name', direction: 'ascending' }],
        comparators: {
            statusLabel: (a, b) => a.statusLabel.localeCompare(b.statusLabel),
            stores: (a, b) => a.stores - b.stores,
        },
    })
    const sortablePlugin = useTableSortable<ModuleRow>(sortConfig)
    const [detail, setDetail] = useState<ModuleRow | null>(null)
    const openDetail = (row: ModuleRow) => setDetail((current) => current?.id === row.id ? null : row)
    const detailZones = detail ? data.zones.filter((zone) => detail.zoneIds.includes(zone.id)) : []
    const columns: TableColumn<ModuleRow>[] = [
        {
            key: 'name',
            header: 'Module',
            width: proportional(1.4),
            sortable: true,
            renderCell: (row) => (
                <button type="button" className="module-row-open" onClick={() => openDetail(row)}>
                    <HStack gap={2} vAlign="center">
                        <Avatar name={row.name} src={row.icon ?? undefined} size="sm" shape="rounded" />
                        <Text maxLines={1}>{row.name}</Text>
                    </HStack>
                </button>
            ),
        },
        {
            key: 'description',
            header: 'Description',
            width: proportional(2),
            sortable: true,
            renderCell: (row) => (
                <button type="button" className="module-row-open" onClick={() => openDetail(row)}>{row.description}</button>
            ),
        },
        {
            key: 'type',
            header: 'Type',
            width: proportional(1),
            sortable: true,
            renderCell: (row) => (
                <button type="button" className="module-row-open" onClick={() => openDetail(row)}>{row.type}</button>
            ),
        },
        { key: 'stores', header: 'Stores', width: pixel(72), sortable: true },
        {
            key: 'visible',
            header: 'Visible in app',
            width: proportional(1),
            renderCell: (row) => (
                <Switch
                    label={`Visible in app for ${row.name}`}
                    isLabelHidden
                    value={row.visible}
                    onChange={(checked) => post(data.toggleUrl, data.csrf, { business_module_id: row.id, enabled: checked ? '1' : '0' })}
                />
            ),
        },
        {
            key: 'statusLabel',
            header: 'Status',
            width: proportional(1),
            sortable: true,
            renderCell: (row) => <Badge variant={row.status === 'enabled' ? 'success' : 'error'} label={row.statusLabel} />,
        },
        {
            key: 'actions',
            header: <VisuallyHidden>Actions</VisuallyHidden>,
            width: pixel(56),
            renderCell: (row) => (
                <MoreMenu
                    label={`Actions for ${row.name}`}
                    alignment="end"
                    items={[
                        { label: 'Edit', onClick: () => go(row.editHref) },
                        { label: 'Zones', onClick: () => onZones(row) },
                    ]}
                />
            ),
        },
    ]

    return (
        <div className="module-split">
        <Layout
            className="module-frame module-list"
            height="fill"
            header={
                <LayoutHeader hasDivider padding={4}>
                    <VStack gap={3}>
                        <HStack wrap="wrap" gap={3} vAlign="center">
                            <StackItem size="fill">
                                <Heading level={1}>Modules</Heading>
                            </StackItem>
                            {data.addHref ? <Button label="Add module" variant="primary" href={data.addHref} /> : null}
                        </HStack>
                        {data.error ? <Text color="accent">{data.error}</Text> : null}
                    </VStack>
                </LayoutHeader>
            }
            content={
                <LayoutContent role="main" padding={4}>
                    <Card padding={0}>
                        <HStack className="module-toolbar" vAlign="center" gap={3}>
                            <StackItem size="fill">
                                <TextInput label="Search modules" isLabelHidden placeholder="Search" startIcon="search" value={query} onChange={setQuery} width="100%" />
                            </StackItem>
                            <DropdownMenu
                                button={{ label: 'Filter', variant: 'secondary', icon: <Icon icon={Filter} /> }}
                                hasChevron={false}
                                alignment="end"
                                items={[
                                    { label: `All ${data.stats.total}`, onClick: () => setFilter('all') },
                                    { label: `Enabled ${data.stats.enabled}`, onClick: () => setFilter('enabled') },
                                    { label: `Disabled ${data.stats.disabled}`, onClick: () => setFilter('disabled') },
                                ]}
                            />
                        </HStack>
                        {sortedData.length === 0 ? (
                            <EmptyState title="No modules match this view." description="Try another status or clear the search." />
                        ) : (
                            <Table<ModuleRow> data={sortedData} columns={columns} idKey="id" hasHover plugins={{ sortable: sortablePlugin }} />
                        )}
                    </Card>
                </LayoutContent>
            }
        />
        <aside className={detail ? 'module-detail is-open' : 'module-detail'} aria-label={detail ? `${detail.name} details` : 'Module details'} aria-hidden={detail === null}>
            <div className="module-detail-body">
                {detail ? (
                    <VStack gap={4}>
                        <HStack vAlign="center" gap={2}>
                            <StackItem size="fill">
                                <Heading level={2}>{detail.name}</Heading>
                            </StackItem>
                            <Button label="Close" variant="secondary" icon={<Icon icon="close" />} onClick={() => setDetail(null)} />
                        </HStack>
                        <HStack gap={3} vAlign="center">
                            <Avatar name={detail.name} src={detail.icon ?? undefined} size="lg" shape="rounded" />
                            <VStack gap={1}>
                                <Text type="supporting" color="secondary">{detail.type}</Text>
                                <Badge variant={detail.status === 'enabled' ? 'success' : 'error'} label={detail.statusLabel} />
                            </VStack>
                        </HStack>
                        <VStack gap={1}>
                            <Text type="supporting" color="secondary">Description</Text>
                            <Text>{detail.description || 'No description'}</Text>
                        </VStack>
                        <VStack gap={1}>
                            <Text type="supporting" color="secondary">Stores</Text>
                            {detail.storeList.length === 0 ? <Text>No stores</Text> : detail.storeList.map((store) => <Text key={store.id}>{store.name}</Text>)}
                        </VStack>
                        <VStack gap={1}>
                            <Text type="supporting" color="secondary">Zones</Text>
                            {detailZones.length === 0 ? <Text>No zones</Text> : detailZones.map((zone) => <Text key={zone.id}>{zone.name}</Text>)}
                        </VStack>
                        <Text type="supporting" color="secondary">{detail.visible ? 'Visible in the app' : 'Hidden in the app'}</Text>
                        <Button label="Edit" variant="secondary" href={detail.editHref} />
                    </VStack>
                ) : null}
            </div>
        </aside>
        </div>
    )
}
