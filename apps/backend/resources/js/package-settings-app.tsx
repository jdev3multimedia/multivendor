import { useState, type ReactNode } from 'react'
import { Bell, Calendar, Clock, RefreshCw, Settings, XCircle } from 'lucide-react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Button } from '@astryxdesign/core/Button'
import { Card } from '@astryxdesign/core/Card'
import { CheckboxInput } from '@astryxdesign/core'
import { Icon } from '@astryxdesign/core/Icon'
import { HStack, Layout, LayoutContent, StackItem, VStack } from '@astryxdesign/core/Layout'
import { Switch } from '@astryxdesign/core/Switch'
import { Heading, Text } from '@astryxdesign/core/Text'
import { TextArea, TextInput } from '@astryxdesign/core'

type Settings = {
    trial: boolean
    trialDays: number
    reminders: boolean
    remind7: boolean
    remind3: boolean
    remind1: boolean
    autoRenew: boolean
    renewalReminder: boolean
    renewalDays: number
    cancellation: boolean
    policy: string
    grace: boolean
    graceDays: number
    upgrade: boolean
    downgrade: boolean
}

export type PackageSettingsPayload = {
    csrf: string
    saveUrl: string
    error: string | null
    trialLabel: string
    trialDays: number
    settings: Settings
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

function flag(value: boolean) {
    return value ? '1' : '0'
}

function digits(value: string) {
    return Number(value.replace(/\D/g, '')) || 1
}

function SectionCard({ icon, title, note, children }: { icon: typeof Calendar; title: string; note: string; children: ReactNode }) {
    return (
        <Card padding={4}>
            <VStack gap={3}>
                <HStack gap={3} vAlign="center">
                    <span className="settings-mark"><Icon icon={icon} /></span>
                    <VStack gap={0}>
                        <Text weight="medium">{title}</Text>
                        <Text type="supporting" color="secondary">{note}</Text>
                    </VStack>
                </HStack>
                {children}
            </VStack>
        </Card>
    )
}

function DaysField({ label, suffix, value, onChange }: { label: string; suffix: string; value: number; onChange: (value: number) => void }) {
    return (
        <HStack gap={2} vAlign="center">
            <Text type="supporting">{label}</Text>
            <TextInput label={label} isLabelHidden value={String(value)} onChange={(next) => onChange(digits(next))} inputMode="numeric" width={72} />
            <span className="settings-suffix">{suffix}</span>
        </HStack>
    )
}

export function PackageSettingsApp({ data }: { data: PackageSettingsPayload }) {
    const { mode } = useThemeMode()
    const [form, setForm] = useState(data.settings)
    const set = (patch: Partial<Settings>) => setForm((current) => ({ ...current, ...patch }))
    const save = () => post(data.saveUrl, data.csrf, {
        section: 'package',
        trial_enabled: flag(form.trial),
        trial_days: String(form.trialDays),
        reminder_enabled: flag(form.reminders),
        remind_7: flag(form.remind7),
        remind_3: flag(form.remind3),
        remind_1: flag(form.remind1),
        auto_renew: flag(form.autoRenew),
        renewal_reminder_enabled: flag(form.renewalReminder),
        renewal_reminder_days: String(form.renewalDays),
        cancellation_allowed: flag(form.cancellation),
        cancellation_policy: form.policy,
        grace_enabled: flag(form.grace),
        grace_days: String(form.graceDays),
        allow_upgrade: flag(form.upgrade),
        allow_downgrade: flag(form.downgrade),
    })

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <Layout className="module-frame" height="fill" content={
                <LayoutContent role="main" padding={4}>
                    <VStack gap={4}>
                        <VStack gap={1}>
                            <Heading level={2}>Package settings</Heading>
                            <Text type="supporting" color="secondary">Configure trial, renewal, reminders and other package options. These choices are saved. No payment is collected here.</Text>
                        </VStack>
                        {data.error ? <Text color="accent">{data.error}</Text> : null}
                        <div className="settings-grid">
                            <VStack gap={4}>
                                <SectionCard icon={Calendar} title="Trial settings" note="Let a marketplace try a package before they pay.">
                                    <HStack gap={3} vAlign="end">
                                        <StackItem size="fill">
                                            <Switch label={data.trialLabel} labelPosition="start" labelSpacing="spread" width="100%" value={form.trial} onChange={(value) => set({ trial: value })} />
                                        </StackItem>
                                        <DaysField label="Trial duration" suffix="days" value={form.trialDays} onChange={(trialDays) => set({ trialDays })} />
                                    </HStack>
                                </SectionCard>
                                <SectionCard icon={RefreshCw} title="Renewal settings" note="Record how a package should continue after its period ends.">
                                    <Switch label="Auto-renewal" description="Keep the package marked for another period when the current one ends." labelPosition="start" labelSpacing="spread" width="100%" value={form.autoRenew} onChange={(value) => set({ autoRenew: value })} />
                                    <Switch label="Renewal reminder" description="Send a reminder before the package period ends." labelPosition="start" labelSpacing="spread" width="100%" value={form.renewalReminder} onChange={(value) => set({ renewalReminder: value })} />
                                    <HStack gap={3}>
                                        <StackItem size="fill" />
                                        <DaysField label="Send reminder" suffix="days before" value={form.renewalDays} onChange={(renewalDays) => set({ renewalDays })} />
                                    </HStack>
                                </SectionCard>
                                <SectionCard icon={Clock} title="Grace period" note="Keep access for a short time after the package period ends.">
                                    <Switch label="Enable grace period" labelPosition="start" labelSpacing="spread" width="100%" value={form.grace} onChange={(value) => set({ grace: value })} />
                                    <HStack gap={3}>
                                        <StackItem size="fill" />
                                        <DaysField label="Grace period duration" suffix="days" value={form.graceDays} onChange={(graceDays) => set({ graceDays })} />
                                    </HStack>
                                </SectionCard>
                            </VStack>
                            <VStack gap={4}>
                                <SectionCard icon={Bell} title="Expiry reminders" note="Notify a marketplace before a package expires.">
                                    <Switch label="Enable expiry reminders" labelPosition="start" labelSpacing="spread" width="100%" value={form.reminders} onChange={(value) => set({ reminders: value })} />
                                    <VStack gap={2}>
                                        <Text type="supporting" color="secondary">Send reminders at</Text>
                                        <CheckboxInput label="7 days before expiry" value={form.remind7} onChange={(remind7) => set({ remind7 })} />
                                        <CheckboxInput label="3 days before expiry" value={form.remind3} onChange={(remind3) => set({ remind3 })} />
                                        <CheckboxInput label="1 day before expiry" value={form.remind1} onChange={(remind1) => set({ remind1 })} />
                                    </VStack>
                                </SectionCard>
                                <SectionCard icon={XCircle} title="Cancellation settings" note="Control whether a marketplace can leave a package.">
                                    <Switch label="Allow cancellation" labelPosition="start" labelSpacing="spread" width="100%" value={form.cancellation} onChange={(value) => set({ cancellation: value })} />
                                    <TextArea label="Cancellation policy (optional)" value={form.policy} onChange={(value) => set({ policy: value })} rows={4} maxLength={500} />
                                </SectionCard>
                                <SectionCard icon={Settings} title="Other settings" note="Choose which package changes a marketplace can request.">
                                    <CheckboxInput label="Allow package upgrade" description="Change to a higher package." value={form.upgrade} onChange={(upgrade) => set({ upgrade })} />
                                    <CheckboxInput label="Allow package downgrade" description="Change to a lower package." value={form.downgrade} onChange={(downgrade) => set({ downgrade })} />
                                </SectionCard>
                            </VStack>
                        </div>
                        <HStack gap={2}>
                            <StackItem size="fill" />
                            <Button label="Reset to default" variant="secondary" type="button" onClick={() => post(data.saveUrl, data.csrf, { section: 'reset' })} />
                            <Button label="Save changes" variant="primary" type="button" onClick={save} />
                        </HStack>
                    </VStack>
                </LayoutContent>
            } />
        </Theme>
    )
}
