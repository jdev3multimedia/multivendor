import { CircleCheck, CircleX, Clock, Layers, Settings, Users, Wallet } from 'lucide-react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Button } from '@astryxdesign/core/Button'
import { Card } from '@astryxdesign/core/Card'
import { Icon } from '@astryxdesign/core/Icon'
import { HStack, Layout, LayoutContent, StackItem, VStack } from '@astryxdesign/core/Layout'
import { Switch } from '@astryxdesign/core/Switch'
import { Heading, Text } from '@astryxdesign/core/Text'

type PlanRow = {
    id: string
    name: string
    detail: string
    price: string
    billing: string
    active: boolean
    statusUrl: string
}

type SubscriberRow = {
    id: string
    marketplace: string
    plan: string
    amount: string
    start: string
    end: string
    status: string
}

export type SubscribersPayload = {
    csrf: string
    warningDays: number
    stats: { total: number; active: number; expiring: number; expired: number }
    plansUrl: string
    subscribersUrl: string
    transactionsUrl: string
    settingsUrl: string
    listTitle: string
    emptyTitle: string
    plans: PlanRow[]
    subscribers: SubscriberRow[]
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

function Stat({ icon, label, value, note }: { icon: typeof Users; label: string; value: number; note?: string }) {
    return (
        <Card padding={4}>
            <HStack gap={3} vAlign="center">
                <Icon icon={icon} />
                <VStack gap={0}>
                    <Text type="supporting" color="secondary">{label}</Text>
                    <Heading level={3}>{value}</Heading>
                    {note ? <Text type="supporting" color="secondary">{note}</Text> : null}
                </VStack>
            </HStack>
        </Card>
    )
}

export function SubscribersApp({ data }: { data: SubscribersPayload }) {
    const { mode } = useThemeMode()
    const rows = data.subscribers.slice(0, 5)

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <Layout className="module-frame" height="fill" content={
                <LayoutContent role="main" padding={4}>
                    <VStack gap={4}>
                        <VStack gap={1}>
                            <Heading level={2}>Overview</Heading>
                            <Text type="supporting" color="secondary">Manage packages, subscribers and payments for marketplace owners.</Text>
                        </VStack>
                        <div className="overview-stats">
                            <Stat icon={Users} label="Total subscribers" value={data.stats.total} />
                            <Stat icon={CircleCheck} label="Active" value={data.stats.active} />
                            <Stat icon={Clock} label="Expiring soon" value={data.stats.expiring} note={`In next ${data.warningDays} days`} />
                            <Stat icon={CircleX} label="Expired" value={data.stats.expired} />
                        </div>
                        <div className="overview-main">
                            <Card padding={4}>
                                <VStack gap={3}>
                                    <HStack gap={3} vAlign="center">
                                        <StackItem size="fill">
                                            <VStack gap={1}>
                                                <Text weight="medium">Packages</Text>
                                                <Text type="supporting" color="secondary">Create and manage packages.</Text>
                                            </VStack>
                                        </StackItem>
                                        <Button label="Add package" variant="primary" href={data.plansUrl} />
                                    </HStack>
                                    {data.plans.length === 0 ? <Text type="supporting" color="secondary">No packages yet.</Text> : (
                                        <table className="overview-table">
                                            <thead>
                                                <tr><th>Package</th><th>Price</th><th>Billing</th><th>Status</th></tr>
                                            </thead>
                                            <tbody>
                                                {data.plans.map((plan) => (
                                                    <tr key={plan.id}>
                                                        <td>
                                                            <div className="overview-plan">
                                                                <Text weight="medium">{plan.name}</Text>
                                                                <Text type="supporting" color="secondary">{plan.detail}</Text>
                                                            </div>
                                                        </td>
                                                        <td>{plan.price}</td>
                                                        <td>{plan.billing}</td>
                                                        <td><Switch label={`Status for ${plan.name}`} isLabelHidden value={plan.active} onChange={(checked) => post(plan.statusUrl, data.csrf, { is_active: checked ? '1' : '0' })} /></td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    )}
                                </VStack>
                            </Card>
                            <Card padding={4}>
                                <VStack gap={2}>
                                    <Text weight="medium">Quick actions</Text>
                                    <a className="overview-action" href={data.plansUrl}><Icon icon={Layers} /><span><strong>Create package</strong><small>Add a new package</small></span></a>
                                    <a className="overview-action" href={data.subscribersUrl}><Icon icon={Users} /><span><strong>Subscribers</strong><small>Open the subscriber list</small></span></a>
                                    <a className="overview-action" href={data.transactionsUrl}><Icon icon={Wallet} /><span><strong>Transactions</strong><small>Review package assignments</small></span></a>
                                    <a className="overview-action" href={data.settingsUrl}><Icon icon={Settings} /><span><strong>Package settings</strong><small>Configure trial, renewal and other options</small></span></a>
                                </VStack>
                            </Card>
                        </div>
                        <Card padding={4}>
                            <VStack gap={3}>
                                <HStack gap={3} vAlign="center">
                                    <StackItem size="fill"><Text weight="medium" id="subscriber-list">Recent subscribers</Text></StackItem>
                                    <Button label="View all" variant="secondary" href={data.subscribersUrl} />
                                </HStack>
                                {rows.length === 0 ? <Text>{data.emptyTitle}</Text> : (
                                    <table className="overview-table">
                                        <thead>
                                            <tr><th>Marketplace</th><th>Package</th><th>Amount</th><th>Start date</th><th>End date</th><th>Status</th></tr>
                                        </thead>
                                        <tbody>
                                            {rows.map((row) => (
                                                <tr key={row.id}>
                                                    <td>{row.marketplace}</td>
                                                    <td>{row.plan}</td>
                                                    <td>{row.amount}</td>
                                                    <td>{row.start}</td>
                                                    <td>{row.end}</td>
                                                    <td>{row.status}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                )}
                            </VStack>
                        </Card>
                    </VStack>
                </LayoutContent>
            } />
        </Theme>
    )
}
