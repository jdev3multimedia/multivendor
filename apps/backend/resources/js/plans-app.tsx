import { useState } from 'react'
import { Filter, Plus } from 'lucide-react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Button } from '@astryxdesign/core/Button'
import { Card } from '@astryxdesign/core/Card'
import { Dialog, DialogHeader } from '@astryxdesign/core/Dialog'
import { DropdownMenu } from '@astryxdesign/core/DropdownMenu'
import { EmptyState } from '@astryxdesign/core/EmptyState'
import { Icon } from '@astryxdesign/core/Icon'
import { MoreMenu } from '@astryxdesign/core/MoreMenu'
import { HStack, Layout, LayoutContent, LayoutFooter, StackItem, VStack } from '@astryxdesign/core/Layout'
import { Switch } from '@astryxdesign/core/Switch'
import { Table, proportional, pixel } from '@astryxdesign/core/Table'
import type { TableColumn } from '@astryxdesign/core/Table'
import { Heading, Text } from '@astryxdesign/core/Text'
import { CheckboxInput, RadioList, RadioListItem, TextInput } from '@astryxdesign/core'

export type PackageRow = {
    id: string
    name: string
    description: string
    price: string
    priceInput: string
    pricing: string
    commission: string
    billing: string
    billingCycle: string
    durationDays: string
    features: string
    active: boolean
    maxVendors: string
    maxProducts: string
    maxOrders: string
    maxItems: string
    featureItems: string[]
    selfDelivery: boolean
    pos: boolean
    updateUrl: string
    statusUrl: string
    deleteUrl: string
}

export type PlansPayload = {
    csrf: string
    currency: string
    storeUrl: string
    error: string | null
    packages: PackageRow[]
}

function post(url: string, csrf: string, fields: Record<string, string>) {
    const form = document.createElement('form')
    form.method = 'POST'
    form.action = url
    for (const [name, value] of Object.entries({ _token: csrf, ...fields })) {
        const input = document.createElement('input')
        input.type = 'hidden'
        input.name = name
        input.value = value
        form.appendChild(input)
    }
    document.body.appendChild(form)
    form.submit()
}

function LimitField({ title, name, mode, value, onMode, onValue }: { title: string; name: string; mode: string; value: string; onMode: (mode: string) => void; onValue: (value: string) => void }) {
    return (
        <div className="package-limit">
            <Text weight="medium">{title}</Text>
            <RadioList label={title} isLabelHidden value={mode} onChange={onMode} orientation="horizontal">
                <RadioListItem label="Unlimited (Default)" value="unlimited" />
                <RadioListItem label="Use limit" value="limit" />
            </RadioList>
            {mode === 'limit' ? <TextInput label={title} htmlName={name} isRequired value={value} onChange={(next) => onValue(next.replace(/\D/g, ''))} inputMode="numeric" /> : null}
        </div>
    )
}

const blank = {
    name: '',
    description: '',
    price: '',
    pricing: 'fixed',
    commission: '',
    billingCycle: 'monthly',
    durationDays: '30',
    active: true,
    maxVendors: '',
    maxProducts: '',
    vendorMode: 'unlimited',
    productMode: 'unlimited',
    orderMode: 'unlimited',
    maxOrders: '',
    itemMode: 'unlimited',
    maxItems: '',
    features: [''],
    selfDelivery: false,
    pos: false,
}

export function PlansApp({ data }: { data: PlansPayload }) {
    const { mode } = useThemeMode()
    const [editing, setEditing] = useState<PackageRow | null>(null)
    const [open, setOpen] = useState(false)
    const [query, setQuery] = useState('')
    const [filter, setFilter] = useState('all')
    const [pendingDelete, setPendingDelete] = useState<PackageRow | null>(null)
    const [form, setForm] = useState(blank)
    const set = (patch: Partial<typeof blank>) => setForm((current) => ({ ...current, ...patch }))

    const openNew = () => {
        setEditing(null)
        setForm(blank)
        setOpen(true)
    }
    const openEdit = (row: PackageRow) => {
        setEditing(row)
        setForm({
            name: row.name,
            description: row.description,
            price: row.pricing === 'commission' ? '' : row.priceInput,
            pricing: row.pricing,
            commission: row.commission,
            billingCycle: row.billingCycle,
            durationDays: row.durationDays,
            active: row.active,
            maxVendors: row.maxVendors,
            maxProducts: row.maxProducts,
            vendorMode: row.maxVendors === '' ? 'unlimited' : 'limit',
            productMode: row.maxProducts === '' ? 'unlimited' : 'limit',
            orderMode: row.maxOrders === '' ? 'unlimited' : 'limit',
            maxOrders: row.maxOrders,
            itemMode: row.maxItems === '' ? 'unlimited' : 'limit',
            maxItems: row.maxItems,
            features: row.featureItems.length > 0 ? row.featureItems : [''],
            selfDelivery: row.selfDelivery,
            pos: row.pos,
        })
        setOpen(true)
    }

    const activeCount = data.packages.filter((row) => row.active).length
    const rows = data.packages.filter((row) => {
        if (filter === 'active' && !row.active) {
            return false
        }
        if (filter === 'inactive' && row.active) {
            return false
        }
        const needle = query.trim().toLowerCase()
        if (needle === '') {
            return true
        }
        return `${row.name} ${row.description} ${row.price} ${row.billing} ${row.features}`.toLowerCase().includes(needle)
    })

    const columns: TableColumn<PackageRow>[] = [
        { key: 'name', header: 'Package', width: proportional(1.3), renderCell: (row) => (
            <VStack gap={0}>
                <Text weight="medium">{row.name}</Text>
                {row.description ? <Text type="supporting" color="secondary">{row.description}</Text> : null}
            </VStack>
        ) },
        { key: 'price', header: 'Price', width: proportional(0.7), renderCell: (row) => <Text>{row.price}</Text> },
        { key: 'billing', header: 'Duration', width: proportional(0.7), renderCell: (row) => <Text>{row.billing}</Text> },
        { key: 'features', header: 'Features', width: proportional(1.6), renderCell: (row) => <Text>{row.features}</Text> },
        { key: 'active', header: 'Status', width: pixel(72), renderCell: (row) => (
            <Switch label={`Status for ${row.name}`} isLabelHidden value={row.active} onChange={(checked) => post(row.statusUrl, data.csrf, { is_active: checked ? '1' : '0' })} />
        ) },
        { key: 'actions', header: '', width: pixel(48), renderCell: (row) => (
            <MoreMenu label={`Actions for ${row.name}`} alignment="end" items={[
                { label: 'Edit', onClick: () => openEdit(row) },
                { label: 'Delete', variant: 'destructive', onClick: () => setPendingDelete(row) },
            ]} />
        ) },
    ]

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <Dialog isOpen={pendingDelete !== null} onOpenChange={(isOpen) => { if (!isOpen) setPendingDelete(null) }} purpose="info">
                <Layout
                    header={<DialogHeader title="Delete package" onOpenChange={() => setPendingDelete(null)} />}
                    content={
                        <LayoutContent padding={4}>
                            <Text>{pendingDelete ? `${pendingDelete.name} will be removed. This cannot be undone.` : ''}</Text>
                        </LayoutContent>
                    }
                    footer={
                        <LayoutFooter hasDivider padding={4}>
                            <HStack gap={2}>
                                <StackItem size="fill" />
                                <Button label="Cancel" variant="secondary" type="button" onClick={() => setPendingDelete(null)} />
                                <Button label="Delete" variant="destructive" type="button" onClick={() => { if (pendingDelete) post(pendingDelete.deleteUrl, data.csrf, {}) }} />
                            </HStack>
                        </LayoutFooter>
                    }
                />
            </Dialog>
            <Layout className="module-frame" height="fill" content={
                <LayoutContent role="main" padding={4}>
                    {open ? (
                        <form method="post" action={editing ? editing.updateUrl : data.storeUrl}>
                            <input type="hidden" name="_token" value={data.csrf} />
                            <input type="hidden" name="currency_code" value={data.currency} />
                            <input type="hidden" name="is_active" value={form.active ? '1' : '0'} />
                            <input type="hidden" name="pricing_type" value={form.pricing} />
                            <input type="hidden" name="self_delivery" value={form.selfDelivery ? '1' : '0'} />
                            <input type="hidden" name="pos_enabled" value={form.pos ? '1' : '0'} />
                            <VStack gap={4}>
                                <VStack gap={1}>
                                    <Heading level={2}>{editing ? 'Edit package' : 'Add package'}</Heading>
                                    <Text type="supporting" color="secondary">Set the price, duration, limits, and features for this package.</Text>
                                </VStack>
                                <VStack gap={3}>
                                    <Card padding={4}>
                                        <VStack gap={3}>
                                            <VStack gap={0}>
                                                <Text weight="medium">Details</Text>
                                                <Text type="supporting" color="secondary">Name and description shown on the package.</Text>
                                            </VStack>
                                            <HStack gap={3} vAlign="end">
                                                <StackItem size="fill">
                                                    <TextInput label="Package name" htmlName="name" isRequired value={form.name} onChange={(value) => set({ name: value })} />
                                                </StackItem>
                                                <VStack gap={1}>
                                                    <Text weight="medium">Status</Text>
                                                    <HStack gap={2} vAlign="center">
                                                        <Switch label="Active" isLabelHidden value={form.active} onChange={(value) => set({ active: value })} />
                                                        <Text>Active</Text>
                                                    </HStack>
                                                </VStack>
                                            </HStack>
                                            <TextInput label="Short description" htmlName="description" value={form.description} onChange={(value) => set({ description: value })} />
                                        </VStack>
                                    </Card>
                                    <Card padding={4}>
                                        <VStack gap={3}>
                                            <VStack gap={0}>
                                                <Text weight="medium">Price</Text>
                                                <Text type="supporting" color="secondary">Charge a fixed amount, or a percent of sales.</Text>
                                            </VStack>
                                            <div className="package-pricing">
                                                <RadioList label="Package price" isLabelHidden value={form.pricing} onChange={(pricing) => set({ pricing })} orientation="horizontal">
                                                    <RadioListItem label="Fixed amount" value="fixed" />
                                                    <RadioListItem label="Sales commission" value="commission" />
                                                </RadioList>
                                            </div>
                                            {form.pricing === 'commission' ? (
                                                <VStack gap={2}>
                                                    <TextInput label="Commission percent" htmlName="commission_percent" isRequired value={form.commission} onChange={(value) => set({ commission: value })} placeholder="10.00" inputMode="decimal" />
                                                    <Text type="supporting" color="secondary">No expiry date. The package stays active until the marketplace opts out.</Text>
                                                </VStack>
                                            ) : (
                                                <div className="package-price">
                                                    <TextInput label="Price" htmlName="price" isRequired value={form.price} onChange={(value) => set({ price: value })} placeholder="79.00" />
                                                    <TextInput label="Duration in days" htmlName="duration_days" isRequired value={form.durationDays} onChange={(value) => set({ durationDays: value.replace(/\D/g, '') })} inputMode="numeric" />
                                                </div>
                                            )}
                                        </VStack>
                                    </Card>
                                    <Card padding={4}>
                                        <VStack gap={3}>
                                            <VStack gap={0}>
                                                <Text weight="medium">Limits</Text>
                                                <Text type="supporting" color="secondary">Unlimited is the default. Choose Use limit to set a number.</Text>
                                            </VStack>
                                            <div className="package-limits">
                                                <LimitField title="Maximum vendors" name="max_vendors" mode={form.vendorMode} value={form.maxVendors} onMode={(vendorMode) => set({ vendorMode })} onValue={(maxVendors) => set({ maxVendors })} />
                                                <LimitField title="Maximum products" name="max_products" mode={form.productMode} value={form.maxProducts} onMode={(productMode) => set({ productMode })} onValue={(maxProducts) => set({ maxProducts })} />
                                                <LimitField title="Maximum order limit" name="max_orders" mode={form.orderMode} value={form.maxOrders} onMode={(orderMode) => set({ orderMode })} onValue={(maxOrders) => set({ maxOrders })} />
                                                <LimitField title="Maximum item limit" name="max_items" mode={form.itemMode} value={form.maxItems} onMode={(itemMode) => set({ itemMode })} onValue={(maxItems) => set({ maxItems })} />
                                            </div>
                                        </VStack>
                                    </Card>
                                    <div className="package-form">
                                        <Card padding={4}>
                                            <VStack gap={3}>
                                                <VStack gap={0}>
                                                    <Text weight="medium">Included options</Text>
                                                    <Text type="supporting" color="secondary">Turn these on when the package includes them.</Text>
                                                </VStack>
                                                <VStack className="package-options" gap={2}>
                                                    <CheckboxInput label="Self delivery" value={form.selfDelivery} onChange={(selfDelivery) => set({ selfDelivery })} />
                                                    <CheckboxInput label="POS" value={form.pos} onChange={(pos) => set({ pos })} />
                                                </VStack>
                                            </VStack>
                                        </Card>
                                        <Card padding={4}>
                                            <VStack gap={3}>
                                                <VStack gap={0}>
                                                    <Text weight="medium">Features</Text>
                                                    <Text type="supporting" color="secondary">Add the feature names shown for this package.</Text>
                                                </VStack>
                                                {form.features.map((feature, index) => (
                                                    <HStack key={index} gap={2} vAlign="end">
                                                        <StackItem size="fill">
                                                            <TextInput label={index === 0 ? 'Feature' : `Feature ${index + 1}`} htmlName="features[]" value={feature} onChange={(value) => set({ features: form.features.map((item, itemIndex) => itemIndex === index ? value : item) })} placeholder="Feature name" />
                                                        </StackItem>
                                                        <Button label="Remove" variant="secondary" type="button" onClick={() => set({ features: form.features.filter((_, itemIndex) => itemIndex !== index) })} />
                                                    </HStack>
                                                ))}
                                                <HStack>
                                                    <Button label="Add more" variant="secondary" type="button" icon={<Icon icon={Plus} />} onClick={() => set({ features: [...form.features, ''] })} />
                                                </HStack>
                                            </VStack>
                                        </Card>
                                    </div>
                                </VStack>
                                <HStack gap={2}>
                                    <StackItem size="fill" />
                                    <Button label="Cancel" variant="secondary" type="button" onClick={() => setOpen(false)} />
                                    <Button label="Save package" variant="primary" type="submit" />
                                </HStack>
                            </VStack>
                        </form>
                    ) : (
                        <VStack gap={3}>
                            {data.error ? <Text color="accent">{data.error}</Text> : null}
                            <HStack gap={3} vAlign="center">
                                <StackItem size="fill">
                                    <VStack gap={1}>
                                        <Heading level={2}>Packages list</Heading>
                                        <Text type="supporting" color="secondary">Create and manage packages for marketplace owners.</Text>
                                    </VStack>
                                </StackItem>
                                <Button label="Add package" variant="primary" type="button" onClick={openNew} />
                            </HStack>
                            <Card padding={0}>
                                <HStack className="module-toolbar" vAlign="center" gap={3}>
                                    <StackItem size="fill">
                                        <TextInput label="Search packages" isLabelHidden placeholder="Search" startIcon="search" value={query} onChange={setQuery} width="100%" />
                                    </StackItem>
                                    <DropdownMenu
                                        button={{ label: 'Filter', variant: 'secondary', icon: <Icon icon={Filter} /> }}
                                        hasChevron={false}
                                        alignment="end"
                                        items={[
                                            { label: `All ${data.packages.length}`, onClick: () => setFilter('all') },
                                            { label: `Active ${activeCount}`, onClick: () => setFilter('active') },
                                            { label: `Inactive ${data.packages.length - activeCount}`, onClick: () => setFilter('inactive') },
                                        ]}
                                    />
                                </HStack>
                                {data.packages.length === 0 ? (
                                    <EmptyState title="No packages yet" description="Add a package with a price, billing cycle, and limits." />
                                ) : rows.length === 0 ? (
                                    <EmptyState title="No packages match this view." description="Try another status or clear the search." />
                                ) : (
                                    <Table<PackageRow> data={rows} columns={columns} idKey="id" hasHover />
                                )}
                            </Card>
                        </VStack>
                    )}
                </LayoutContent>
            } />
        </Theme>
    )
}
