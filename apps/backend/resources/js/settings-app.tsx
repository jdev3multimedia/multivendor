import { Children, Fragment, useState, type ReactNode } from 'react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Button } from '@astryxdesign/core'
import { CheckboxInput } from '@astryxdesign/core'
import { Divider } from '@astryxdesign/core/Divider'
import { Grid } from '@astryxdesign/core/Grid'
import { useMediaQuery } from '@astryxdesign/core/hooks'
import { Layout, LayoutContent, LayoutHeader, LayoutPanel, HStack, StackItem, VStack } from '@astryxdesign/core/Layout'
import { List, ListItem } from '@astryxdesign/core/List'
import { Switch } from '@astryxdesign/core/Switch'
import { FileInput } from '@astryxdesign/core'
import { RadioList, RadioListItem } from '@astryxdesign/core'
import { Tab, TabList } from '@astryxdesign/core/TabList'
import { Heading, Text } from '@astryxdesign/core/Text'
import { TextArea } from '@astryxdesign/core'
import { TextInput } from '@astryxdesign/core'
import { Typeahead } from '@astryxdesign/core/Typeahead'
import type { SearchableItem, SearchSource } from '@astryxdesign/core/Typeahead'

export type SettingsPayload = {
    action: string
    csrf: string
    section: string
    currency: string
    available: boolean
    error: string | null
    tabs: { key: string; label: string; href: string }[]
    labels: string[]
    tenant: {
        name: string
        contact_email: string
        phone: string
        country: string
        address: string
        timezone: string
        currency_code: string
        maintenance: boolean
    }
    profile: Record<string, unknown>
    saved: Record<string, unknown>
    old: Record<string, unknown>
    logo: string | null
    favicon: string | null
    modules: { id: number; name: string }[]
    reasons: { text?: string; audience?: string; active?: boolean }[]
}

function money(minor: unknown): string {
    if (minor === null || minor === undefined || minor === '') {
        return ''
    }

    return (Number(minor) / 100).toFixed(2)
}

function text(value: unknown, fallback = ''): string {
    if (value === null || value === undefined) {
        return fallback
    }

    return String(value)
}

function flag(source: Record<string, unknown>, key: string, fallback = false): boolean {
    const value = source[key]
    if (value === undefined || value === null || value === '') {
        return fallback
    }

    return value === true || value === 1 || value === '1' || value === 'on' || value === 'true'
}

function post(data: SettingsPayload, fields: Record<string, string | boolean | string[]>, files: Record<string, File | null> = {}) {
    const body = new FormData()
    body.append('_token', data.csrf)
    body.append('section', data.section)
    for (const [name, value] of Object.entries(fields)) {
        if (typeof value === 'boolean') {
            if (value) {
                body.append(name, '1')
            }
        } else if (Array.isArray(value)) {
            value.forEach((item) => body.append(name, item))
        } else if (value !== '') {
            body.append(name, value)
        }
    }
    for (const [name, file] of Object.entries(files)) {
        if (file) {
            body.append(name, file)
        }
    }
    fetch(data.action, { method: 'POST', body, credentials: 'same-origin' }).then((response) => {
        window.location.href = response.url
    })
}

function Section({ title, note, children }: { number?: string; title: string; note?: string; children: ReactNode }) {
    return (
        <Grid columns={{ minWidth: 320, max: 3 }} gap={10}>
            <VStack gap={1}>
                <Heading level={3} accessibilityLevel={2}>{title}</Heading>
                {note ? <Text type="supporting" color="secondary">{note}</Text> : null}
            </VStack>
            <VStack gap={4}>{children}</VStack>
        </Grid>
    )
}

function Pair({ children }: { children: ReactNode }) {
    return <>{children}</>
}

function FormBody({ onSave, children }: { onSave: () => void; children: ReactNode }) {
    const items = Children.toArray(children).filter(Boolean)
    return (
        <VStack gap={4}>
            {items.map((child, index) => (
                <Fragment key={index}>
                    {index > 0 ? <Divider /> : null}
                    {child}
                </Fragment>
            ))}
            <HStack>
                <Button label="Save" variant="primary" onClick={onSave} />
            </HStack>
        </VStack>
    )
}

function BusinessForm({ data }: { data: SettingsPayload }) {
    const profile = data.profile
    const old = data.old
    const chargeType = text(old.additional_charge_type, text(profile.additional_charge_type, 'fixed'))
    const chargeMinor = chargeType === 'percent' ? profile.additional_charge_percent : profile.additional_charge_minor
    const [fields, setFields] = useState({
        name: text(old.name, data.tenant.name),
        contact_email: text(old.contact_email, data.tenant.contact_email),
        phone: text(old.phone, data.tenant.phone),
        country: text(old.country, data.tenant.country),
        address: text(old.address, data.tenant.address),
        latitude: text(old.latitude, text(profile.latitude)),
        longitude: text(old.longitude, text(profile.longitude)),
        timezone: text(old.timezone, data.tenant.timezone),
        currency_code: text(old.currency_code, data.tenant.currency_code),
        time_format: text(old.time_format, text(profile.time_format, '12')),
        symbol_position: text(old.symbol_position, text(profile.symbol_position, 'before')),
        decimal_places: text(old.decimal_places, text(profile.decimal_places, '2')),
        business_model: text(old.business_model, text(profile.business_model, 'commission')),
        commission_percent: text(old.commission_percent, money(profile.commission_percent)),
        delivery_commission_percent: text(old.delivery_commission_percent, money(profile.delivery_commission_percent)),
        additional_charge_name: text(old.additional_charge_name, text(profile.additional_charge_name)),
        additional_charge_type: chargeType,
        additional_charge_amount: text(old.additional_charge_amount, money(chargeMinor)),
    })
    const [maintenance, setMaintenance] = useState(flag(old, 'maintenance', data.tenant.maintenance))
    const [commissionOnDelivery, setCommissionOnDelivery] = useState(flag({ ...profile, ...old }, 'commission_on_delivery'))
    const [logo, setLogo] = useState<File | null>(null)
    const [favicon, setFavicon] = useState<File | null>(null)
    const set = (key: keyof typeof fields) => (value: string) => setFields((current) => ({ ...current, [key]: value }))

    const save = () => post(data, { ...fields, maintenance, commission_on_delivery: commissionOnDelivery }, { logo, favicon })

    return (
        <FormBody onSave={save}>
            <Section title="Maintenance mode" note="Turn this on to pause the storefront until you turn it off.">
                <Switch label="Maintenance mode" value={maintenance} onChange={setMaintenance} />
            </Section>
            <Section title="Basic information" note="Business name, contact, and regional settings for this multivendor marketplace.">
                <Pair>
                    <TextInput label="Business name" value={fields.name} onChange={set('name')} placeholder="Enter business name" isRequired />
                    <TextInput label="Email" type="email" value={fields.contact_email} onChange={set('contact_email')} placeholder="Enter business email" />
                </Pair>
                <Pair>
                    <TextInput label="Phone" value={fields.phone} onChange={set('phone')} placeholder="Enter phone number" />
                    <TextInput label="Country" value={fields.country} onChange={set('country')} placeholder="Select country" />
                </Pair>
                <TextArea label="Address" value={fields.address} onChange={set('address')} placeholder="Enter full address" rows={2} />
                <Pair>
                    <TextInput label="Latitude" value={fields.latitude} onChange={set('latitude')} placeholder="e.g., 23.8103" inputMode="decimal" />
                    <TextInput label="Longitude" value={fields.longitude} onChange={set('longitude')} placeholder="e.g., 90.4125" inputMode="decimal" />
                </Pair>
                <Pair>
                    <TextInput label="Timezone" value={fields.timezone} onChange={set('timezone')} />
                    <TextInput label="Currency" value={fields.currency_code} onChange={set('currency_code')} />
                </Pair>
                <RadioList label="Time format" value={fields.time_format} onChange={set('time_format')} orientation="horizontal">
                    <RadioListItem label="12 hours" value="12" />
                    <RadioListItem label="24 hours" value="24" />
                </RadioList>
                <RadioList label="Currency symbol" value={fields.symbol_position} onChange={set('symbol_position')} orientation="horizontal">
                    <RadioListItem label="Before the amount" value="before" />
                    <RadioListItem label="After the amount" value="after" />
                </RadioList>
                <TextInput label="Decimal places" value={fields.decimal_places} onChange={set('decimal_places')} inputMode="numeric" />
            </Section>
            <Section number="2" title="Upload logo">
                {data.logo ? <Text type="supporting">Image attached</Text> : <Text type="supporting">No image attached</Text>}
                <FileInput label="Upload image" value={logo} onChange={setLogo} accept="image/jpeg,image/png,image/webp,image/gif" />
            </Section>
            <Section number="3" title="Favicon">
                {data.favicon ? <Text type="supporting">Image attached</Text> : <Text type="supporting">No image attached</Text>}
                <FileInput label="Upload image" value={favicon} onChange={setFavicon} accept="image/jpeg,image/png,image/webp,image/gif" />
            </Section>
            <Section number="4" title="Business model" note="Commission is the multivendor default. These values are stored as preferences.">
                <RadioList label="Model" value={fields.business_model} onChange={set('business_model')} orientation="horizontal">
                    <RadioListItem label="Commission" value="commission" />
                    <RadioListItem label="Subscription" value="subscription" />
                </RadioList>
                <Pair>
                    <TextInput label="Commission percent" value={fields.commission_percent} onChange={set('commission_percent')} inputMode="decimal" />
                    <TextInput label="Delivery commission percent" value={fields.delivery_commission_percent} onChange={set('delivery_commission_percent')} inputMode="decimal" />
                </Pair>
                <CheckboxInput label="Commission on delivery" value={commissionOnDelivery} onChange={setCommissionOnDelivery} />
            </Section>
            <Section number="5" title="Additional charge">
                <TextInput label="Charge name" value={fields.additional_charge_name} onChange={set('additional_charge_name')} />
                <RadioList label="Charge type" value={fields.additional_charge_type} onChange={set('additional_charge_type')} orientation="horizontal">
                    <RadioListItem label="Fixed" value="fixed" />
                    <RadioListItem label="Percent" value="percent" />
                </RadioList>
                <TextInput label="Amount" value={fields.additional_charge_amount} onChange={set('additional_charge_amount')} inputMode="decimal" />
            </Section>
        </FormBody>
    )
}

function Checks({ items, values, onChange }: { items: { name: string; label: string; description?: string }[]; values: Record<string, boolean>; onChange: (name: string, value: boolean) => void }) {
    return (
        <VStack gap={1}>
            {items.map((item) => (
                <CheckboxInput key={item.name} label={item.label} description={item.description} value={values[item.name] ?? false} onChange={(checked) => onChange(item.name, checked)} />
            ))}
        </VStack>
    )
}

function PreferenceForm({ data }: { data: SettingsPayload }) {
    const saved = { ...data.saved, ...data.old }
    const initialFlags: Record<string, boolean> = {}
    const initialText: Record<string, string> = {}
    const readFlag = (key: string, fallback = false) => {
        initialFlags[key] = flag(saved, key, fallback)
    }
    const readText = (key: string, value: string) => {
        initialText[key] = text(saved[key], value)
    }

    if (data.section === 'payment') {
        ;['cod_enabled', 'digital_enabled', 'offline_enabled', 'combined_enabled'].forEach((key) => readFlag(key))
    }
    if (data.section === 'vendor') {
        ;['can_cancel', 'gallery', 'can_edit_products', 'can_reply_review', 'product_approval', 'cash_overflow'].forEach((key) => readFlag(key))
        readFlag('registration_open', true)
        readText('approval', 'manual')
        readText('cash_max', money(data.saved.cash_max_minor))
        readText('cash_min', money(data.saved.cash_min_minor))
    }
    if (data.section === 'order') {
        readFlag('home_delivery', true)
        readFlag('takeaway')
        readFlag('scheduled')
        readFlag('notify_admin', true)
        readFlag('packaging_enabled')
        readFlag('prescription')
        readFlag('delivery_verification')
        readText('schedule_hours', '1')
        readText('notify_type', 'firebase')
        readText('free_delivery', 'threshold')
        readText('free_delivery_over', money(data.saved.free_delivery_over_minor))
        readText('confirm_by', 'store')
    }
    if (data.section === 'refund') {
        readFlag('requests_enabled', true)
    }
    if (data.section === 'deliveryman') {
        readFlag('store_riders', true)
        ;['self_registration', 'can_cancel', 'tips', 'show_earnings', 'photo_required', 'cash_suspend'].forEach((key) => readFlag(key))
        readText('max_orders', '2')
        readText('cash_max', money(data.saved.cash_max_minor))
        readText('cash_min', money(data.saved.cash_min_minor))
        readText('loyalty_points', text(data.saved.loyalty_points, '0'))
        readText('referral_reward', money(data.saved.referral_reward_minor))
    }
    if (data.section === 'customer') {
        readFlag('guest_checkout', true)
        ;['registration_required', 'food_preference', 'wallet_enabled', 'wallet_refund', 'wallet_add_fund'].forEach((key) => readFlag(key))
        readText('loyalty_points', text(data.saved.loyalty_points, '0'))
        readText('referral_reward', money(data.saved.referral_reward_minor))
        readText('referral_discount', money(data.saved.referral_discount_percent))
        readText('referral_days', text(data.saved.referral_days, '0'))
    }
    if (data.section === 'priority') {
        ;['system_default', 'nearby_default', 'recommended_default', 'offers_default'].forEach((key) => readFlag(key, true))
        ;['system_custom', 'nearby_custom', 'recommended_custom', 'offers_custom'].forEach((key) => readFlag(key))
    }
    if (data.section === 'disbursement') {
        readText('request_type', 'manual')
        readText('vendor_cadence', 'daily')
        readText('vendor_time', '')
        readText('vendor_minimum', money(data.saved.vendor_minimum_minor))
        readText('vendor_days', text(data.saved.vendor_days, '7'))
        readText('rider_cadence', 'weekly')
        readText('rider_time', '')
        readText('rider_minimum', money(data.saved.rider_minimum_minor))
        readText('rider_days', text(data.saved.rider_days, '7'))
    }

    const [flags, setFlags] = useState(initialFlags)
    const [texts, setTexts] = useState(initialText)
    const [modules, setModules] = useState<string[]>(
        (Array.isArray(data.saved.packaging_modules) ? data.saved.packaging_modules : []).map((id) => String(id)),
    )
    const toggle = (name: string, value: boolean) => setFlags((current) => ({ ...current, [name]: value }))
    const write = (name: string) => (value: string) => setTexts((current) => ({ ...current, [name]: value }))
    const save = () => post(data, { ...texts, ...flags, ...(data.section === 'order' ? { 'packaging_modules[]': modules } : {}) })

    return (
        <FormBody onSave={save}>
            {data.section === 'payment' ? (
                <>
                    <Section number="1" title="Payment options" note="Record which methods this marketplace offers. Charging still follows the payment ledger.">
                        <Checks
                            values={flags}
                            onChange={toggle}
                            items={[
                                { name: 'cod_enabled', label: 'Cash on delivery', description: 'Customers pay when the order arrives.' },
                                { name: 'digital_enabled', label: 'Digital payment', description: 'Customers pay through a configured gateway. Gateway keys stay on Payment setup.' },
                                { name: 'offline_enabled', label: 'Offline payment', description: 'Customers pay outside the system and the admin confirms it.' },
                            ]}
                        />
                    </Section>
                    <Section number="2" title="Combined payment">
                        <CheckboxInput label="Allow combined payment" description="Stored only when the customer wallet is on and at least one method above is on." value={flags.combined_enabled ?? false} onChange={(value) => toggle('combined_enabled', value)} />
                    </Section>
                </>
            ) : null}
            {data.section === 'vendor' ? (
                <>
                    <Section number="1" title="General setup" note="How vendors operate in this marketplace.">
                        <Checks values={flags} onChange={toggle} items={[
                            { name: 'can_cancel', label: 'Vendor can cancel an order' },
                            { name: 'registration_open', label: 'Vendor self registration' },
                            { name: 'gallery', label: 'Product gallery' },
                            { name: 'can_edit_products', label: 'Vendor can edit any product' },
                            { name: 'can_reply_review', label: 'Vendor can reply to a review' },
                        ]} />
                        <RadioList label="Store approval" value={texts.approval ?? 'manual'} onChange={write('approval')} orientation="horizontal">
                            <RadioListItem label="Manual" value="manual" />
                            <RadioListItem label="Automatic" value="automatic" />
                        </RadioList>
                        <CheckboxInput label="Products need approval before they show" value={flags.product_approval ?? false} onChange={(value) => toggle('product_approval', value)} />
                    </Section>
                    <Section number="2" title="Cash in hand" note="Limits to store. This screen does not collect cash.">
                        <CheckboxInput label="Cash in hand overflow" value={flags.cash_overflow ?? false} onChange={(value) => toggle('cash_overflow', value)} />
                        <Pair>
                            <TextInput label={`Maximum to hold (${data.currency})`} value={texts.cash_max ?? ''} onChange={write('cash_max')} inputMode="decimal" />
                            <TextInput label={`Minimum to pay (${data.currency})`} value={texts.cash_min ?? ''} onChange={write('cash_min')} inputMode="decimal" />
                        </Pair>
                    </Section>
                </>
            ) : null}
            {data.section === 'order' ? (
                <>
                    <Section number="1" title="Order type" note="Select at least one way a customer can place an order.">
                        <Checks values={flags} onChange={toggle} items={[
                            { name: 'home_delivery', label: 'Home delivery', description: 'Deliver to the customer address.' },
                            { name: 'takeaway', label: 'Takeaway', description: 'The customer collects the order.' },
                            { name: 'scheduled', label: 'Scheduled order', description: 'The customer picks a later time.' },
                        ]} />
                        <TextInput label="Time interval for scheduled delivery (hours)" value={texts.schedule_hours ?? '1'} onChange={write('schedule_hours')} inputMode="numeric" />
                    </Section>
                    <Section number="2" title="Notification">
                        <CheckboxInput label="Order notification for admin" value={flags.notify_admin ?? true} onChange={(value) => toggle('notify_admin', value)} />
                        <RadioList label="Notification type" value={texts.notify_type ?? 'firebase'} onChange={write('notify_type')} orientation="horizontal">
                            <RadioListItem label="Firebase" value="firebase" />
                            <RadioListItem label="Manual" value="manual" />
                        </RadioList>
                    </Section>
                    <Section number="3" title="Free delivery" note="Delivery fees are not calculated from this amount yet.">
                        <RadioList label="Free delivery" value={texts.free_delivery ?? 'threshold'} onChange={write('free_delivery')} orientation="horizontal">
                            <RadioListItem label="Every store" value="all" />
                            <RadioListItem label="Over an amount" value="threshold" />
                        </RadioList>
                        <TextInput label={`Free delivery over (${data.currency})`} value={texts.free_delivery_over ?? ''} onChange={write('free_delivery_over')} inputMode="decimal" />
                    </Section>
                    <Section number="4" title="Extra packaging">
                        <CheckboxInput label="Extra packaging charge" value={flags.packaging_enabled ?? false} onChange={(value) => toggle('packaging_enabled', value)} />
                        {data.modules.map((module) => (
                            <CheckboxInput
                                key={module.id}
                                label={module.name}
                                value={modules.includes(String(module.id))}
                                onChange={(checked) => setModules((current) => checked ? [...current, String(module.id)] : current.filter((id) => id !== String(module.id)))}
                            />
                        ))}
                    </Section>
                    <Section number="5" title="Other setup">
                        <CheckboxInput label="Place order by prescription" value={flags.prescription ?? false} onChange={(value) => toggle('prescription', value)} />
                        <CheckboxInput label="Order delivery verification" value={flags.delivery_verification ?? false} onChange={(value) => toggle('delivery_verification', value)} />
                        <RadioList label="Who confirms the order" value={texts.confirm_by ?? 'store'} onChange={write('confirm_by')} orientation="horizontal">
                            <RadioListItem label="Store" value="store" />
                            <RadioListItem label="Deliveryman" value="deliveryman" />
                        </RadioList>
                    </Section>
                </>
            ) : null}
            {data.section === 'refund' ? (
                <Section number="1" title="Refund requests" note="Saving this does not refund an order.">
                    <CheckboxInput label="Refund request mode" value={flags.requests_enabled ?? true} onChange={(value) => toggle('requests_enabled', value)} />
                </Section>
            ) : null}
            {data.section === 'deliveryman' ? (
                <>
                    <Section number="1" title="Basic setup">
                        <CheckboxInput label="Stores keep their own riders" value={flags.store_riders ?? true} onChange={(value) => toggle('store_riders', value)} />
                        <CheckboxInput label="Deliveryman self registration" value={flags.self_registration ?? false} onChange={(value) => toggle('self_registration', value)} />
                        <TextInput label="Maximum assigned orders" value={texts.max_orders ?? '2'} onChange={write('max_orders')} inputMode="numeric" />
                        <CheckboxInput label="Deliveryman can cancel" value={flags.can_cancel ?? false} onChange={(value) => toggle('can_cancel', value)} />
                    </Section>
                    <Section number="2" title="App setup" note="Tips are stored as a preference. They are not added to a payout here.">
                        <CheckboxInput label="Tips for deliveryman" value={flags.tips ?? false} onChange={(value) => toggle('tips', value)} />
                        <CheckboxInput label="Show earnings in the app" value={flags.show_earnings ?? false} onChange={(value) => toggle('show_earnings', value)} />
                        <CheckboxInput label="Photo required to complete delivery" value={flags.photo_required ?? false} onChange={(value) => toggle('photo_required', value)} />
                    </Section>
                    <Section number="3" title="Cash in hand">
                        <CheckboxInput label="Suspend when over the maximum" value={flags.cash_suspend ?? false} onChange={(value) => toggle('cash_suspend', value)} />
                        <Pair>
                            <TextInput label={`Maximum to hold (${data.currency})`} value={texts.cash_max ?? ''} onChange={write('cash_max')} inputMode="decimal" />
                            <TextInput label={`Minimum payable (${data.currency})`} value={texts.cash_min ?? ''} onChange={write('cash_min')} inputMode="decimal" />
                        </Pair>
                        <TextInput label="Loyalty points per delivery" value={texts.loyalty_points ?? '0'} onChange={write('loyalty_points')} inputMode="numeric" />
                        <TextInput label={`Referral reward (${data.currency})`} value={texts.referral_reward ?? ''} onChange={write('referral_reward')} inputMode="decimal" />
                    </Section>
                </>
            ) : null}
            {data.section === 'customer' ? (
                <>
                    <Section number="1" title="Checkout">
                        <CheckboxInput label="Guest checkout" value={flags.guest_checkout ?? true} onChange={(value) => toggle('guest_checkout', value)} />
                        <CheckboxInput label="Registration required" value={flags.registration_required ?? false} onChange={(value) => toggle('registration_required', value)} />
                        <CheckboxInput label="Food preference" value={flags.food_preference ?? false} onChange={(value) => toggle('food_preference', value)} />
                    </Section>
                    <Section number="2" title="Customer wallet" note="These switches do not credit a wallet.">
                        <CheckboxInput label="Wallet" value={flags.wallet_enabled ?? false} onChange={(value) => toggle('wallet_enabled', value)} />
                        <CheckboxInput label="Refund into the wallet" value={flags.wallet_refund ?? false} onChange={(value) => toggle('wallet_refund', value)} />
                        <CheckboxInput label="Allow adding funds" value={flags.wallet_add_fund ?? false} onChange={(value) => toggle('wallet_add_fund', value)} />
                    </Section>
                    <Section number="3" title="Loyalty and referral">
                        <TextInput label="Points per purchase" value={texts.loyalty_points ?? '0'} onChange={write('loyalty_points')} inputMode="numeric" />
                        <TextInput label={`Earning for sharing a code (${data.currency})`} value={texts.referral_reward ?? ''} onChange={write('referral_reward')} inputMode="decimal" />
                        <Pair>
                            <TextInput label="First-order discount (%)" value={texts.referral_discount ?? ''} onChange={write('referral_discount')} inputMode="decimal" />
                            <TextInput label="Discount stays valid (days)" value={texts.referral_days ?? '0'} onChange={write('referral_days')} inputMode="numeric" />
                        </Pair>
                    </Section>
                </>
            ) : null}
            {data.section === 'priority' ? (
                <Section number="1" title="Store lists" note="Each list records a sort preference. Stores are not reordered from this page.">
                    <Heading level={4}>All stores</Heading>
                    <Text type="supporting">Default sort is by priority.</Text>
                    <CheckboxInput label="Use default sorting" value={flags.system_default ?? true} onChange={(value) => toggle('system_default', value)} />
                    <CheckboxInput label="Use custom sorting" value={flags.system_custom ?? false} onChange={(value) => toggle('system_custom', value)} />
                    <Heading level={4}>Nearby stores</Heading>
                    <CheckboxInput label="Use default sorting" value={flags.nearby_default ?? true} onChange={(value) => toggle('nearby_default', value)} />
                    <CheckboxInput label="Use custom sorting" value={flags.nearby_custom ?? false} onChange={(value) => toggle('nearby_custom', value)} />
                    <Heading level={4}>Recommended stores</Heading>
                    <CheckboxInput label="Use default sorting" value={flags.recommended_default ?? true} onChange={(value) => toggle('recommended_default', value)} />
                    <CheckboxInput label="Use custom sorting" value={flags.recommended_custom ?? false} onChange={(value) => toggle('recommended_custom', value)} />
                    <Heading level={4}>Special offers</Heading>
                    <CheckboxInput label="Use default sorting" value={flags.offers_default ?? true} onChange={(value) => toggle('offers_default', value)} />
                    <CheckboxInput label="Use custom sorting" value={flags.offers_custom ?? false} onChange={(value) => toggle('offers_custom', value)} />
                </Section>
            ) : null}
            {data.section === 'disbursement' ? (
                <>
                    <Section number="1" title="Disbursement request" note="Save stores a timetable. It does not create a payout.">
                        <RadioList label="Request" value={texts.request_type ?? 'manual'} onChange={write('request_type')}>
                            <RadioListItem label="Manual request" value="manual" />
                            <RadioListItem label="Automated request" value="automated" />
                        </RadioList>
                    </Section>
                    <Section number="2" title="Vendor disbursement">
                        <RadioList label="Create disbursements" value={texts.vendor_cadence ?? 'daily'} onChange={write('vendor_cadence')} orientation="horizontal">
                            <RadioListItem label="Daily" value="daily" />
                            <RadioListItem label="Weekly" value="weekly" />
                            <RadioListItem label="Monthly" value="monthly" />
                        </RadioList>
                        <Pair>
                            <TextInput label="Create time" value={texts.vendor_time ?? ''} onChange={write('vendor_time')} />
                            <TextInput label={`Minimum amount (${data.currency})`} value={texts.vendor_minimum ?? ''} onChange={write('vendor_minimum')} inputMode="decimal" />
                            <TextInput label="Days to complete" value={texts.vendor_days ?? '7'} onChange={write('vendor_days')} inputMode="numeric" />
                        </Pair>
                    </Section>
                    <Section number="3" title="Delivery man disbursement">
                        <RadioList label="Create disbursements" value={texts.rider_cadence ?? 'weekly'} onChange={write('rider_cadence')} orientation="horizontal">
                            <RadioListItem label="Daily" value="daily" />
                            <RadioListItem label="Weekly" value="weekly" />
                            <RadioListItem label="Monthly" value="monthly" />
                        </RadioList>
                        <Pair>
                            <TextInput label="Create time" value={texts.rider_time ?? ''} onChange={write('rider_time')} />
                            <TextInput label={`Minimum amount (${data.currency})`} value={texts.rider_minimum ?? ''} onChange={write('rider_minimum')} inputMode="decimal" />
                            <TextInput label="Days to complete" value={texts.rider_days ?? '7'} onChange={write('rider_days')} inputMode="numeric" />
                        </Pair>
                    </Section>
                </>
            ) : null}
            {data.section === 'messages' ? (
                <Section number="1" title="Report reasons" note="Reasons a customer can choose when reporting an order. This list does not send a message.">
                    <Text type="supporting">Add a reason below.</Text>
                </Section>
            ) : null}
            {['order', 'refund', 'messages'].includes(data.section) ? <Reasons data={data} /> : null}
        </FormBody>
    )
}

function Reasons({ data }: { data: SettingsPayload }) {
    const [reason, setReason] = useState('')
    const [audience, setAudience] = useState('customer')
    const title = data.section === 'order' ? 'Cancellation reasons' : data.section === 'refund' ? 'Refund reasons' : 'Add a reason'
    const number = data.section === 'order' ? '6' : '2'

    return (
        <Section number={number} title={title}>
            <TextInput label="Reason" value={reason} onChange={setReason} placeholder="Item is broken" />
            {data.section === 'order' ? (
                <RadioList label="Who can use it" value={audience} onChange={setAudience} orientation="horizontal">
                    <RadioListItem label="Customer" value="customer" />
                    <RadioListItem label="Vendor" value="vendor" />
                    <RadioListItem label="Admin" value="admin" />
                </RadioList>
            ) : null}
            <Button label="Add" onClick={() => post(data, { reason_action: 'add', reason_text: reason, ...(data.section === 'order' ? { reason_audience: audience } : {}) })} />
            <VStack gap={1}>
                {data.reasons.length === 0 ? <Text type="supporting">No reasons yet.</Text> : null}
                {data.reasons.map((row, index) => (
                    <HStack key={`${row.text}-${index}`} gap={2} vAlign="center">
                        <Text>{row.text ?? ''}</Text>
                        {data.section === 'order' ? <Text type="supporting">{row.audience ?? 'customer'}</Text> : null}
                        <Text type="supporting">{row.active === false ? 'Off' : 'On'}</Text>
                        <Button label={row.active === false ? 'Turn on' : 'Turn off'} onClick={() => post(data, { reason_action: 'toggle', reason_index: String(index) })} />
                        <Button label="Delete" variant="destructive" onClick={() => post(data, { reason_action: 'delete', reason_index: String(index) })} />
                    </HStack>
                ))}
            </VStack>
        </Section>
    )
}

type SettingsHit = SearchableItem & { href: string }

export function SettingsApp({ data }: { data: SettingsPayload }) {
    const { mode } = useThemeMode()
    const isNarrow = useMediaQuery('(max-width: 768px)')
    const [searchValue, setSearchValue] = useState<SettingsHit | null>(null)
    const hits: SettingsHit[] = data.tabs.map((tab) => ({ id: tab.key, label: tab.label, href: tab.href }))
    const searchSource: SearchSource<SettingsHit> = {
        search: (query: string) => hits.filter((item) => item.label.toLowerCase().includes(query.toLowerCase())),
        bootstrap: () => hits,
    }
    const openSection = (key: string) => {
        const tab = data.tabs.find((item) => item.key === key)
        if (tab && tab.key !== data.section) {
            window.location.href = tab.href
        }
    }

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <Layout
                height="fill"
                contentWidth={1440}
                header={
                    <LayoutHeader hasDivider>
                        <HStack vAlign="center" wrap="wrap" gap={2}>
                            <StackItem size="fill">
                                <Heading level={1}>Settings</Heading>
                            </StackItem>
                            <Typeahead
                                label="Search"
                                isLabelHidden
                                placeholder="Search settings..."
                                searchSource={searchSource}
                                value={searchValue}
                                onChange={(item) => {
                                    setSearchValue(item)
                                    if (item) {
                                        window.location.href = item.href
                                    }
                                }}
                                hasEntriesOnFocus
                                startIcon="search"
                            />
                        </HStack>
                    </LayoutHeader>
                }
                start={
                    isNarrow ? undefined : (
                        <LayoutPanel hasDivider={false} width={260} padding={2}>
                            <List density="balanced">
                                {data.tabs.map((tab) => (
                                    <ListItem key={tab.key} label={tab.label} href={tab.href} isSelected={tab.key === data.section} aria-current={tab.key === data.section ? 'page' : undefined} />
                                ))}
                            </List>
                        </LayoutPanel>
                    )
                }
                content={
                    <LayoutContent role="main" padding={4}>
                        <VStack gap={4}>
                            {isNarrow ? (
                                <VStack hAlign="center">
                                    <TabList value={data.section} onChange={openSection}>
                                        {data.tabs.map((tab) => (
                                            <Tab key={tab.key} value={tab.key} label={tab.label} href={tab.href} />
                                        ))}
                                    </TabList>
                                </VStack>
                            ) : null}
                            {data.error ? <Text color="accent">{data.error}</Text> : null}
                            {!data.available ? <Text>Business settings are not available yet.</Text> : null}
                            {data.available && data.section === 'business' ? <BusinessForm data={data} /> : null}
                            {data.available && data.section !== 'business' ? <PreferenceForm data={data} /> : null}
                        </VStack>
                    </LayoutContent>
                }
            />
        </Theme>
    )
}
