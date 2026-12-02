import { useMemo, useState } from 'react'
import { Ban, CircleCheck, CircleX, Clock, Download, Wallet } from 'lucide-react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Button } from '@astryxdesign/core/Button'
import { Card } from '@astryxdesign/core/Card'
import { DropdownMenu } from '@astryxdesign/core/DropdownMenu'
import { EmptyState } from '@astryxdesign/core/EmptyState'
import { Icon } from '@astryxdesign/core/Icon'
import { HStack, Layout, LayoutContent, StackItem, VStack } from '@astryxdesign/core/Layout'
import { Table, proportional } from '@astryxdesign/core/Table'
import type { TableColumn } from '@astryxdesign/core/Table'
import { Heading, Text } from '@astryxdesign/core/Text'
import { TextInput } from '@astryxdesign/core'

type TransactionRow = {
    id: string
    marketplace: string
    plan: string
    amount: string
    amountMinor: number
    currency: string
    date: string
    createdAt: string | null
    status: string
    statusKey: string
}

export type TransactionsPayload = {
    emptyTitle: string
    transactions: TransactionRow[]
}

const ranges = [
    ['all', 'All time'],
    ['7', 'Last 7 days'],
    ['30', 'Last 30 days'],
    ['90', 'Last 90 days'],
] as const

const statuses = [
    ['all', 'All statuses'],
    ['active', 'Active'],
    ['expiring', 'Expiring soon'],
    ['expired', 'Expired'],
    ['cancelled', 'Cancelled'],
] as const

function money(minor: number, currency: string) {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency, currencyDisplay: 'narrowSymbol' }).format(minor / 100)
}

export function PackageTransactionsApp({ data }: { data: TransactionsPayload }) {
    const { mode } = useThemeMode()
    const [query, setQuery] = useState('')
    const [range, setRange] = useState<(typeof ranges)[number][0]>('all')
    const [status, setStatus] = useState<(typeof statuses)[number][0]>('all')
    const [pageSize, setPageSize] = useState(10)
    const [page, setPage] = useState(1)
    const filtered = useMemo(() => {
        const cutoff = range === 'all' ? null : Date.now() - Number(range) * 24 * 60 * 60 * 1000
        const needle = query.trim().toLowerCase()
        return data.transactions.filter((row) => {
            if (status !== 'all' && row.statusKey !== status) {
                return false
            }
            if (cutoff !== null && (!row.createdAt || Date.parse(row.createdAt) < cutoff)) {
                return false
            }
            if (needle === '') {
                return true
            }
            return `${row.id} ${row.marketplace} ${row.plan} ${row.amount}`.toLowerCase().includes(needle)
        })
    }, [data.transactions, query, range, status])
    const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize))
    const currentPage = Math.min(page, pageCount)
    const start = (currentPage - 1) * pageSize
    const rows = filtered.slice(start, start + pageSize)
    const currencies = [...new Set(filtered.map((row) => row.currency))]
    const total = filtered.length === 0 ? money(0, 'INR') : currencies.length === 1 ? money(filtered.reduce((sum, row) => sum + row.amountMinor, 0), currencies[0]) : '—'
    const count = (key: string) => filtered.filter((row) => row.statusKey === key).length
    const columns: TableColumn<TransactionRow>[] = [
        { key: 'id', header: 'Transaction', width: proportional(0.7), renderCell: (row) => <Text weight="medium">{row.id}</Text> },
        { key: 'marketplace', header: 'Marketplace', width: proportional(1.2), renderCell: (row) => <Text>{row.marketplace}</Text> },
        { key: 'plan', header: 'Package', width: proportional(1), renderCell: (row) => <Text>{row.plan}</Text> },
        { key: 'amount', header: 'Amount', width: proportional(0.8), renderCell: (row) => <Text>{row.amount}</Text> },
        { key: 'date', header: 'Date', width: proportional(1.2), renderCell: (row) => <Text>{row.date}</Text> },
        { key: 'status', header: 'Status', width: proportional(0.8), renderCell: (row) => <Text>{row.status}</Text> },
    ]
    const exportRows = () => {
        const header = ['Transaction', 'Marketplace', 'Package', 'Amount', 'Date', 'Status']
        const body = filtered.map((row) => [row.id, row.marketplace, row.plan, row.amount, row.date, row.status])
        const csv = [header, ...body].map((line) => line.map((value) => `"${value.replaceAll('"', '""')}"`).join(',')).join('\n')
        const link = document.createElement('a')
        link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }))
        link.download = 'package-transactions.csv'
        link.click()
    }

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <Layout className="module-frame" height="fill" content={
                <LayoutContent role="main" padding={4}>
                    <VStack gap={3}>
                        <HStack gap={3} vAlign="center">
                            <StackItem size="fill">
                                <VStack gap={1}>
                                    <Heading level={2}>Transactions</Heading>
                                    <Text type="supporting" color="secondary">Package assignments. The amount is the package price.</Text>
                                </VStack>
                            </StackItem>
                            <Button label="Export" variant="secondary" type="button" icon={<Icon icon={Download} />} onClick={exportRows} />
                        </HStack>
                        <div className="overview-stats">
                            <Stat icon={Wallet} label="Package value" value={total} />
                            <Stat icon={CircleCheck} label="Active" value={String(count('active'))} />
                            <Stat icon={Clock} label="Expiring soon" value={String(count('expiring'))} />
                            <Stat icon={CircleX} label="Expired" value={String(count('expired'))} />
                            <Stat icon={Ban} label="Cancelled" value={String(count('cancelled'))} />
                        </div>
                        <Card padding={0}>
                            <HStack className="module-toolbar" vAlign="center" gap={3}>
                                <StackItem size="fill">
                                    <TextInput label="Search transactions" isLabelHidden placeholder="Search by marketplace or transaction" startIcon="search" value={query} onChange={(value) => { setQuery(value); setPage(1) }} width="100%" />
                                </StackItem>
                                <DropdownMenu
                                    button={{ label: ranges.find(([key]) => key === range)?.[1] ?? 'All time', variant: 'secondary' }}
                                    hasChevron
                                    alignment="end"
                                    items={ranges.map(([key, label]) => ({ label, onClick: () => { setRange(key); setPage(1) } }))}
                                />
                                <DropdownMenu
                                    button={{ label: statuses.find(([key]) => key === status)?.[1] ?? 'All statuses', variant: 'secondary' }}
                                    hasChevron
                                    alignment="end"
                                    items={statuses.map(([key, label]) => ({ label, onClick: () => { setStatus(key); setPage(1) } }))}
                                />
                            </HStack>
                            {filtered.length === 0 ? (
                                <EmptyState title={data.emptyTitle} description="A row appears when a marketplace is assigned to a package." />
                            ) : (
                                <Table<TransactionRow> data={rows} columns={columns} idKey="id" hasHover />
                            )}
                            <HStack className="module-toolbar" vAlign="center" gap={3}>
                                <StackItem size="fill">
                                    <Text type="supporting" color="secondary">{filtered.length === 0 ? 'Showing 0 transactions' : `Showing ${start + 1}–${start + rows.length} of ${filtered.length} transactions`}</Text>
                                </StackItem>
                                <DropdownMenu
                                    button={{ label: `${pageSize} per page`, variant: 'secondary' }}
                                    hasChevron
                                    alignment="end"
                                    items={[5, 10, 25].map((size) => ({ label: `${size} per page`, onClick: () => { setPageSize(size); setPage(1) } }))}
                                />
                                <Button label="Previous" variant="secondary" type="button" isDisabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)} />
                                <Text>{currentPage}</Text>
                                <Button label="Next" variant="secondary" type="button" isDisabled={currentPage >= pageCount} onClick={() => setPage(currentPage + 1)} />
                            </HStack>
                        </Card>
                    </VStack>
                </LayoutContent>
            } />
        </Theme>
    )
}

function Stat({ icon, label, value }: { icon: typeof Wallet; label: string; value: string }) {
    return (
        <Card padding={4}>
            <HStack gap={3} vAlign="center">
                <Icon icon={icon} />
                <VStack gap={0}>
                    <Text type="supporting" color="secondary">{label}</Text>
                    <Heading level={3}>{value}</Heading>
                </VStack>
            </HStack>
        </Card>
    )
}
