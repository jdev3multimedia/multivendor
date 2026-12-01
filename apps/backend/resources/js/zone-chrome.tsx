import { Button } from '@astryxdesign/core'
import { Card } from '@astryxdesign/core'
import { Heading } from '@astryxdesign/core'
import { HStack } from '@astryxdesign/core'
import { Icon } from '@astryxdesign/core'
import { Text } from '@astryxdesign/core'
import { VStack } from '@astryxdesign/core'
import { Theme } from '@astryxdesign/core/theme'
import { Plus } from 'lucide-react'
import { useThemeMode, vendoraTheme } from './panel-shell'

export function ZoneActions({ refresh, add }: { refresh: string; add: string }) {
    const { mode } = useThemeMode()
    return (
        <Theme theme={vendoraTheme} mode={mode}>
            <HStack gap={1}>
                <Button label="Refresh" variant="secondary" href={refresh} />
                <Button label="Add Zone" variant="primary" href={add} icon={<Icon icon={Plus} />} />
            </HStack>
        </Theme>
    )
}

export function ZoneMetrics({ items }: { items: { label: string; value: string }[] }) {
    const { mode } = useThemeMode()
    return (
        <Theme theme={vendoraTheme} mode={mode}>
            {items.map((item) => (
                <Card key={item.label} padding={3}>
                    <VStack gap={0.5}>
                        <Text type="supporting">{item.label}</Text>
                        <Heading level={3}>{item.value}</Heading>
                    </VStack>
                </Card>
            ))}
        </Theme>
    )
}
