import { useState } from 'react'
import { Filter } from 'lucide-react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Card } from '@astryxdesign/core/Card'
import { DropdownMenu } from '@astryxdesign/core/DropdownMenu'
import { EmptyState } from '@astryxdesign/core/EmptyState'
import { Icon } from '@astryxdesign/core/Icon'
import { HStack, Layout, LayoutContent, StackItem, VStack } from '@astryxdesign/core/Layout'
import { Table, proportional } from '@astryxdesign/core/Table'
import type { TableColumn } from '@astryxdesign/core/Table'
import { Heading, Text } from '@astryxdesign/core/Text'
import { TextInput } from '@astryxdesign/core'

type SubscriberRow = {
    id: string
    marketplace: string
    plan: string
    price: string
    expires: string
    trial: string
    status: string
    statusKey: string
}

export type SubscriberListPayload = {
    listTitle: string
    emptyTitle: string
    subscribers: SubscriberRow[]
}

const filters = [
    ['all', 'All'],
    ['active', 'Active'],
    ['expiring', 'Expiring soon'],
    ['expired', 'Expired'],
    ['cancelled', 'Cancelled'],
] as const

export function SubscriberListApp({ data }: { data: SubscriberListPayload }) {
    const { mode } = useThemeMode()
    const [query, setQuery] = useState('')
    const [filter, setFilter] = useState<(typeof filters)[number][0]>('all')
    const counts = Object.fromEntries(filters.map(([key]) => [key, key === 'all' ? data.subscribers.length : data.subscribers.filter((row) => row.statusKey === key).length]))
    const rows = data.subscribers.filter((row) => {
        if (filter !== 'all' && row.statusKey !== filter) {
            return false
        }
        const needle = query.trim().toLowerCase()
        if (needle === '') {
            return true
        }
        return `${row.marketplace} ${row.plan} ${row.price} ${row.status}`.toLowerCase().includes(needle)
    })
    const columns: TableColumn<SubscriberRow>[] = [
        { key: 'marketplace', header: 'Marketplace', width: proportional(1.2), renderCell: (row) => <Text weight="medium">{row.marketplace}</Text> },
        { key: 'plan', header: 'Package', width: proportional(1), renderCell: (row) => <Text>{row.plan}</Text> },
        { key: 'price', header: 'Price', width: proportional(0.8), renderCell: (row) => <Text>{row.price}</Text> },
        { key: 'expires', header: 'Expires', width: proportional(0.8), renderCell: (row) => <Text>{row.expires}</Text> },
        { key: 'trial', header: 'Trial', width: proportional(0.5), renderCell: (row) => <Text>{row.trial}</Text> },
        { key: 'status', header: 'Status', width: proportional(0.8), renderCell: (row) => <Text>{row.status}</Text> },
    ]

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <Layout className="module-frame" height="fill" content={
                <LayoutContent role="main" padding={4}>
                    <VStack gap={3}>
                        <VStack gap={1}>
                            <Heading level={2}>{data.listTitle}</Heading>
                            <Text type="supporting" color="secondary">Marketplaces assigned to a package.</Text>
                        </VStack>
                        <Card padding={0}>
                            <HStack className="module-toolbar" vAlign="center" gap={3}>
                                <StackItem size="fill">
                                    <TextInput label="Search subscribers" isLabelHidden placeholder="Search" startIcon="search" value={query} onChange={setQuery} width="100%" />
                                </StackItem>
                                <DropdownMenu
                                    button={{ label: 'Filter', variant: 'secondary', icon: <Icon icon={Filter} /> }}
                                    hasChevron={false}
                                    alignment="end"
                                    items={filters.map(([key, label]) => ({ label: `${label} ${counts[key]}`, onClick: () => setFilter(key) }))}
                                />
                            </HStack>
                            {data.subscribers.length === 0 ? (
                                <EmptyState title={data.emptyTitle} description="Assign a marketplace to a package to see it here." />
                            ) : rows.length === 0 ? (
                                <EmptyState title="No subscribers match this view." description="Try another status or clear the search." />
                            ) : (
                                <Table<SubscriberRow> data={rows} columns={columns} idKey="id" hasHover />
                            )}
                        </Card>
                    </VStack>
                </LayoutContent>
            } />
        </Theme>
    )
}
