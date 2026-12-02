import { useMemo, useState } from 'react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Button } from '@astryxdesign/core/Button'
import { Card } from '@astryxdesign/core/Card'
import { Dialog, DialogHeader } from '@astryxdesign/core/Dialog'
import { EmptyState } from '@astryxdesign/core/EmptyState'
import { MoreMenu } from '@astryxdesign/core/MoreMenu'
import { HStack, Layout, LayoutContent, LayoutFooter, StackItem, VStack } from '@astryxdesign/core/Layout'
import { Switch } from '@astryxdesign/core/Switch'
import { Table, proportional, pixel } from '@astryxdesign/core/Table'
import type { TableColumn } from '@astryxdesign/core/Table'
import { Heading, Text } from '@astryxdesign/core/Text'
import { TextInput } from '@astryxdesign/core'
import { InputGroup, InputGroupText } from '@astryxdesign/core/InputGroup'

type TaxRow = {
    id: string
    name: string
    label: string
    option: string
    rate: string
    kind: string
    kindValue: string
    value: string
    active: boolean
    updateUrl: string
    statusUrl: string
    deleteUrl: string
}

type TaxPayload = {
    page: 'categories' | 'settings'
    csrf: string
    emptyTitle: string
    addLabel: string
    error: string | null
    canManage: boolean
    storeUrl: string
    setupUrl: string
    currency: string
    taxes: TaxRow[]
    settings: {
        vendor: boolean
        priceMode: string
        modules: { id: string; name: string; taxId: string }[]
    }
}

function TaxRateSelect({ label, name, value, onChange, taxes }: { label: string, name: string, value: string, onChange: (value: string) => void, taxes: TaxRow[] }) {
    return (
        <label className="tax-select">{label}
            <select name={name} value={value} onChange={(event) => onChange(event.target.value)}>
                <option value="">Select tax category</option>
                {taxes.map((tax) => <option key={tax.id} value={tax.id}>{tax.option}</option>)}
            </select>
        </label>
    )
}

function post(url: string, csrf: string, fields: Record<string, string>) {
    const form = document.createElement('form')
    form.method = 'POST'
    form.action = url
    const fieldsWithToken = { _token: csrf, ...fields }
    for (const [name, value] of Object.entries(fieldsWithToken)) {
        const input = document.createElement('input')
        input.type = 'hidden'
        input.name = name
        input.value = value
        form.appendChild(input)
    }
    document.body.appendChild(form)
    form.submit()
}

export function TaxApp({ data }: { data: TaxPayload }) {
    const mode = useThemeMode()
    const [query, setQuery] = useState('')
    const [editing, setEditing] = useState<TaxRow | null>(null)
    const [adding, setAdding] = useState(false)
    const [pendingDelete, setPendingDelete] = useState<TaxRow | null>(null)
    const [name, setName] = useState('')
    const [kind, setKind] = useState('percentage')
    const [value, setValue] = useState('')
    const settings = data.settings
    const [moduleId, setModuleId] = useState(settings.modules[0]?.id ?? '')
    const [moduleTaxes, setModuleTaxes] = useState<Record<string, string>>(Object.fromEntries(settings.modules.map((module) => [module.id, module.taxId])))
    const [vendorOn, setVendorOn] = useState(settings.vendor)
    const [priceMode, setPriceMode] = useState(settings.priceMode)
    const rows = useMemo(() => data.taxes.filter((tax) => tax.label.toLowerCase().includes(query.trim().toLowerCase())), [data.taxes, query])
    const activeTaxes = data.taxes.filter((tax) => tax.active)

    const openNew = () => {
        setEditing(null)
        setAdding(true)
        setName('')
        setKind('percentage')
        setValue('')
    }
    const openEdit = (row: TaxRow) => {
        setAdding(true)
        setEditing(row)
        setName(row.name)
        setKind(row.kindValue)
        setValue(row.value)
    }

    const columns: TableColumn<TaxRow>[] = [
        { key: 'label', header: 'Category', width: proportional(1.4), renderCell: (row) => <Text weight="medium">{row.label}</Text> },
        { key: 'kind', header: 'Rate type', width: proportional(0.8), renderCell: (row) => <Text>{row.kind}</Text> },
        { key: 'rate', header: 'Value', width: proportional(0.7), renderCell: (row) => <Text>{row.rate}</Text> },
        { key: 'active', header: 'Status', width: pixel(72), renderCell: (row) => <Switch label={`Status for ${row.label}`} isLabelHidden value={row.active} onChange={(checked) => post(row.statusUrl, data.csrf, { is_active: checked ? '1' : '0' })} /> },
        { key: 'actions', header: '', width: pixel(48), renderCell: (row) => (
            <MoreMenu label={`Actions for ${row.label}`} alignment="end" items={[
                { label: 'Edit', onClick: () => openEdit(row) },
                { label: 'Delete', onClick: () => setPendingDelete(row) },
            ]} />
        ) },
    ]

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <Dialog isOpen={pendingDelete !== null} onOpenChange={(isOpen) => { if (!isOpen) setPendingDelete(null) }} purpose="info">
                <Layout
                    header={<DialogHeader title="Delete tax" onOpenChange={() => setPendingDelete(null)} />}
                    content={
                        <LayoutContent padding={4}>
                            <Text>{pendingDelete ? `${pendingDelete.label} will be removed. This cannot be undone.` : ''}</Text>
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
            <Dialog isOpen={adding} onOpenChange={(isOpen) => { if (!isOpen) setAdding(false) }} purpose="form">
                <form method="post" action={editing ? editing.updateUrl : data.storeUrl}>
                    <input type="hidden" name="_token" value={data.csrf} />
                    <input type="hidden" name="is_active" value={editing ? (editing.active ? '1' : '0') : '1'} />
                    <input type="hidden" name="currency_code" value={data.currency} />
                    <Layout
                        header={<DialogHeader title={editing ? 'Edit category' : 'Add category'} onOpenChange={() => setAdding(false)} />}
                        content={
                            <LayoutContent padding={4}>
                                <VStack gap={3}>
                                    <TextInput label="Category" htmlName="name" isRequired value={name} onChange={setName} placeholder="Standard Tax" />
                                    <label className="tax-select">Rate type
                                        <select name="rate_kind" value={kind} onChange={(event) => setKind(event.target.value)}>
                                            <option value="percentage">Percentage</option>
                                            <option value="fixed">Fixed</option>
                                        </select>
                                    </label>
                                    {kind === 'fixed' ? (
                                        <TextInput label="Value" htmlName="amount" isRequired value={value} onChange={setValue} placeholder="10.00" />
                                    ) : (
                                        <InputGroup label="Value" isRequired>
                                            <TextInput label="Value" isLabelHidden htmlName="rate_percent" value={value} onChange={setValue} placeholder="18" />
                                            <InputGroupText>%</InputGroupText>
                                        </InputGroup>
                                    )}
                                </VStack>
                            </LayoutContent>
                        }
                        footer={
                            <LayoutFooter hasDivider padding={4}>
                                <HStack gap={2}>
                                    <StackItem size="fill" />
                                    <Button label="Cancel" variant="secondary" type="button" onClick={() => setAdding(false)} />
                                    <Button label="Save" variant="primary" type="submit" />
                                </HStack>
                            </LayoutFooter>
                        }
                    />
                </form>
            </Dialog>
            <Layout className="module-frame" height="fill" content={
                <LayoutContent role="main" padding={4}>
                    {data.error ? <Text color="accent">{data.error}</Text> : null}
                    <div className={data.page === 'settings' ? 'tax-setup' : ''}>
                        {data.page === 'categories' ? <Card padding={4}>
                            <VStack gap={3}>
                                <HStack gap={3} vAlign="center">
                                    <StackItem size="fill">
                                        <VStack gap={1}>
                                            <Heading level={2}>Tax categories</Heading>
                                            <Text type="supporting" color="secondary">Create and manage tax categories for your marketplace.</Text>
                                        </VStack>
                                    </StackItem>
                                    {data.canManage ? <Button label={data.addLabel} variant="primary" type="button" onClick={openNew} /> : null}
                                </HStack>
                                <TextInput label="Search category" isLabelHidden placeholder="Search category" startIcon="search" value={query} onChange={setQuery} width="100%" />
                                {rows.length === 0 ? <EmptyState title={data.emptyTitle} description="Add a percentage or fixed tax." /> : <Table<TaxRow> data={rows} columns={columns} idKey="id" hasHover />}
                            </VStack>
                        </Card> : null}
                        {data.page === 'settings' ? <form method="post" action={data.setupUrl}>
                            <input type="hidden" name="_token" value={data.csrf} />
                            <input type="hidden" name="vendor_calculation_enabled" value={vendorOn ? '1' : '0'} />
                            {settings.modules.map((module) => (
                                <input key={module.id} type="hidden" name={`module_tax[${module.id}]`} value={moduleTaxes[module.id] ?? ''} />
                            ))}
                            <VStack gap={4}>
                                <Heading level={2}>Setup Tax Calculation</Heading>
                                <HStack gap={2} className="tax-tabs">
                                    {settings.modules.map((module) => (
                                        <Button key={module.id} label={module.name} type="button" variant={moduleId === module.id ? 'primary' : 'secondary'} onClick={() => setModuleId(module.id)} />
                                    ))}
                                </HStack>
                                <Card padding={4}>
                                    <HStack gap={3} vAlign="center">
                                        <StackItem size="fill">
                                            <VStack gap={1}>
                                                <Text weight="medium">Allow Tax Calculation For Vendor ?</Text>
                                                <Text type="supporting" color="secondary">To active tax calculation Turn On The Status.</Text>
                                            </VStack>
                                        </StackItem>
                                        <Switch label="Status" value={vendorOn} onChange={setVendorOn} />
                                    </HStack>
                                </Card>
                                <Card padding={4}>
                                    <VStack gap={3}>
                                        <Text weight="medium">Tax calculation based on Product Price</Text>
                                        <fieldset className="tax-price">
                                            <label>
                                                <input type="radio" name="price_mode" value="inclusive" checked={priceMode === 'inclusive'} onChange={() => setPriceMode('inclusive')} />
                                                <span>
                                                    <Text weight="medium">Calculate Tax Include Product Price</Text>
                                                    <p>Calculate Tax Included. By selecting this option you will need to setup same tax rate for all types of income source.</p>
                                                </span>
                                            </label>
                                            <label>
                                                <input type="radio" name="price_mode" value="exclusive" checked={priceMode === 'exclusive'} onChange={() => setPriceMode('exclusive')} />
                                                <span>
                                                    <Text weight="medium">Calculate Tax Exclude Product Price</Text>
                                                    <p>By selecting this option you will need to setup individual tax rate for different types of income source.</p>
                                                </span>
                                            </label>
                                        </fieldset>
                                    </VStack>
                                </Card>
                                {settings.modules.length === 0 ? <Text type="supporting" color="secondary">No modules yet.</Text> : (
                                    <Card padding={4}>
                                        <div className="tax-row">
                                            <VStack gap={1}>
                                                <Text weight="medium">Tax category</Text>
                                                <Text type="supporting" color="secondary">This category applies only to the selected module.</Text>
                                            </VStack>
                                            <TaxRateSelect
                                                label="Select tax category"
                                                name={`shown-module-tax-${moduleId}`}
                                                value={moduleTaxes[moduleId] ?? ''}
                                                onChange={(value) => setModuleTaxes((current) => ({ ...current, [moduleId]: value }))}
                                                taxes={activeTaxes}
                                            />
                                        </div>
                                    </Card>
                                )}
                                <HStack gap={2}>
                                    <StackItem size="fill" />
                                    <Button label="Reset" variant="secondary" type="button" onClick={() => window.location.reload()} />
                                    <Button label="Save information" variant="primary" type="submit" />
                                </HStack>
                            </VStack>
                        </form> : null}
                    </div>
                </LayoutContent>
            } />
        </Theme>
    )
}
