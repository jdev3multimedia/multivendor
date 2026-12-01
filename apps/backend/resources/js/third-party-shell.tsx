import { Children, Fragment, useEffect, useRef, useState, type ReactNode } from 'react'
import { useThemeMode, vendoraTheme } from './panel-shell'
import { Theme } from '@astryxdesign/core/theme'
import { Button } from '@astryxdesign/core'
import { Divider } from '@astryxdesign/core/Divider'
import { Grid } from '@astryxdesign/core/Grid'
import { useMediaQuery } from '@astryxdesign/core/hooks'
import { Layout, LayoutContent, LayoutHeader, LayoutPanel, HStack, StackItem, VStack } from '@astryxdesign/core/Layout'
import { List, ListItem } from '@astryxdesign/core/List'
import { RadioList, RadioListItem } from '@astryxdesign/core'
import { Tab, TabList } from '@astryxdesign/core/TabList'
import { Heading, Text } from '@astryxdesign/core/Text'
import { TextInput } from '@astryxdesign/core'
import { Typeahead } from '@astryxdesign/core/Typeahead'
import type { SearchableItem, SearchSource } from '@astryxdesign/core/Typeahead'

export type ThirdPartyNav = {
    section: string
    tabs: { key: string; label: string; href: string }[]
}

type Hit = SearchableItem & { href: string }

type Field = { name: string; label: string; value: string; placeholder?: string }
type Gateway = { key: string; title: string; note: string; status: string; fields: Field[] }
type ThirdPartyForm = {
    csrf: string
    action: string
    tab: string
    status: string | null
    update: string
    services: Gateway[]
    fields: Field[]
    title: string
    note: string
    map: { title: string; intro: string; docs: string; docsHref: string; testAll: string; savedKey: string } | null
}

function readForm(): ThirdPartyForm | null {
    const node = document.getElementById('third-party-form')
    if (!node?.textContent) {
        return null
    }
    return JSON.parse(node.textContent) as ThirdPartyForm
}

function postForm(form: ThirdPartyForm, fields: Record<string, string>) {
    const body = new FormData()
    body.append('_token', form.csrf)
    body.append('tab', form.tab)
    for (const [name, value] of Object.entries(fields)) {
        body.append(name, value)
    }
    fetch(form.action, { method: 'POST', body, credentials: 'same-origin' }).then((response) => {
        window.location.href = response.url
    })
}

function Section({ title, note, children }: { title: string; note?: string; children: ReactNode }) {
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

function Sections({ children }: { children: ReactNode }) {
    const items = Children.toArray(children).filter(Boolean)
    return (
        <VStack gap={4}>
            {items.map((child, index) => (
                <Fragment key={index}>
                    {index > 0 ? <Divider /> : null}
                    {child}
                </Fragment>
            ))}
        </VStack>
    )
}

function GatewayForm({ form, gateway }: { form: ThirdPartyForm; gateway: Gateway }) {
    const [status, setStatus] = useState(gateway.status)
    const [values, setValues] = useState<Record<string, string>>(Object.fromEntries(gateway.fields.map((field) => [field.name, field.value])))
    return (
        <Section title={gateway.title} note={gateway.note}>
            <RadioList label="Status" value={status} onChange={setStatus} orientation="horizontal">
                <RadioListItem label="Active" value="active" />
                <RadioListItem label="Inactive" value="inactive" />
            </RadioList>
            {gateway.fields.map((field) => (
                <TextInput key={field.name} label={field.label} placeholder={field.placeholder} value={values[field.name] ?? ''} onChange={(value) => setValues((current) => ({ ...current, [field.name]: value }))} />
            ))}
            <HStack>
                <Button label={form.update} variant="primary" onClick={() => postForm(form, { gateway: gateway.key, [`${gateway.key}_status`]: status, ...values })} />
            </HStack>
        </Section>
    )
}

function FieldForm({ form }: { form: ThirdPartyForm }) {
    const [values, setValues] = useState<Record<string, string>>(Object.fromEntries(form.fields.map((field) => [field.name, field.value])))
    if (form.map) {
        return null
    }
    return (
        <Section title={form.title} note={form.note}>
            {form.status ? <Text>{form.status}</Text> : null}
            {form.fields.map((field) => (
                <TextInput key={field.name} label={field.label} value={values[field.name] ?? ''} onChange={(value) => setValues((current) => ({ ...current, [field.name]: value }))} />
            ))}
            <HStack>
                <Button label={form.update} variant="primary" onClick={() => postForm(form, values)} />
            </HStack>
        </Section>
    )
}

function MapKeyForm({ form }: { form: ThirdPartyForm }) {
    const map = form.map
    const [key, setKey] = useState(map?.savedKey ?? '')
    if (!map) {
        return null
    }
    return (
        <form method="post" action={form.action}>
            <input type="hidden" name="_token" value={form.csrf} />
            <input type="hidden" name="tab" value="map" />
            <Section title={map.title} note={map.intro}>
                {form.status ? <Text>{form.status}</Text> : null}
                <TextInput label="Map API key" value={key} onChange={setKey} htmlName="map_key" />
                <HStack gap={2}>
                    <Button id="map-key-save" label={form.update} variant="primary" type="submit" isDisabled={key === map.savedKey} />
                    <Button id="map-key-test" label={map.testAll} variant="primary" type="button" isDisabled={key.trim() === ''} />
                </HStack>
                <HStack>
                    <Button label={map.docs} href={map.docsHref} target="_blank" rel="noopener noreferrer" />
                </HStack>
            </Section>
        </form>
    )
}

export function ThirdPartyShell({ nav }: { nav: ThirdPartyNav }) {
    const { mode } = useThemeMode()
    const isNarrow = useMediaQuery('(max-width: 768px)')
    const slot = useRef<HTMLDivElement>(null)
    const [searchValue, setSearchValue] = useState<Hit | null>(null)
    const hits: Hit[] = nav.tabs.map((tab) => ({ id: tab.key, label: tab.label, href: tab.href }))
    const searchSource: SearchSource<Hit> = {
        search: (query: string) => hits.filter((item) => item.label.toLowerCase().includes(query.toLowerCase())),
        bootstrap: () => hits,
    }
    const openSection = (key: string) => {
        const tab = nav.tabs.find((item) => item.key === key)
        if (tab && tab.key !== nav.section) {
            window.location.href = tab.href
        }
    }

    useEffect(() => {
        const body = document.getElementById('third-party-body')
        const host = slot.current
        if (body instanceof HTMLTemplateElement && host && host.childNodes.length === 0) {
            host.append(...Array.from(body.content.childNodes))
        }
        const input = document.querySelector<HTMLInputElement>('[name="map_key"]')
        const saved = readForm()?.map?.savedKey
        if (input && saved !== undefined) {
            input.setAttribute('data-saved', saved)
        }
        const init = (window as Window & { vendoraInitThirdParty?: () => void }).vendoraInitThirdParty
        init?.()
    }, [])
    const form = readForm()

    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <Layout
                height="fill"
                contentWidth={1440}
                header={
                    <LayoutHeader hasDivider>
                        <HStack vAlign="center" wrap="wrap" gap={2}>
                            <StackItem size="fill">
                                <Heading level={1}>3rd Party</Heading>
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
                                {nav.tabs.map((tab) => (
                                    <ListItem key={tab.key} label={tab.label} href={tab.href} isSelected={tab.key === nav.section} aria-current={tab.key === nav.section ? 'page' : undefined} />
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
                                    <TabList value={nav.section} onChange={openSection}>
                                        {nav.tabs.map((tab) => (
                                            <Tab key={tab.key} value={tab.key} label={tab.label} href={tab.href} />
                                        ))}
                                    </TabList>
                                </VStack>
                            ) : null}
                            {form && form.services.length > 0 ? (
                                <VStack gap={4}>
                                    {form.status ? <Text>{form.status}</Text> : null}
                                    <Sections>
                                        {form.services.map((gateway) => (
                                            <GatewayForm key={gateway.key} form={form} gateway={gateway} />
                                        ))}
                                    </Sections>
                                </VStack>
                            ) : null}
                            {form && form.fields.length > 0 && form.tab !== 'map' ? <FieldForm form={form} /> : null}
                            {form?.map ? <MapKeyForm form={form} /> : null}
                            <div ref={slot} id="third-party-slot" />
                        </VStack>
                    </LayoutContent>
                }
            />
        </Theme>
    )
}
