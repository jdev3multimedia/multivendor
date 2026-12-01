import { useState } from 'react'
import { Banner } from '@astryxdesign/core'
import { Button } from '@astryxdesign/core'
import { Card } from '@astryxdesign/core'
import { Heading } from '@astryxdesign/core'
import { Text } from '@astryxdesign/core'
import { TextInput } from '@astryxdesign/core'
import { VStack } from '@astryxdesign/core'
import { Theme } from '@astryxdesign/core/theme'
import { neutralTheme } from '@astryxdesign/theme-neutral/built'

export type LoginPayload = {
    action: string
    csrf: string
    email: string
    error: string | null
    demo: { email: string; label: string }[]
}

function readMode(): 'light' | 'dark' {
    try {
        return localStorage.getItem('vendora.color-mode') === 'dark' ? 'dark' : 'light'
    } catch {
        return 'light'
    }
}

export function LoginApp({ data }: { data: LoginPayload }) {
    const [mode] = useState(readMode)
    const [email, setEmail] = useState(data.email)
    const [password, setPassword] = useState('')

    return (
        <Theme theme={neutralTheme} mode={mode}>
            <div className="login-screen">
                <div className="login-card-wrap">
                    <Card padding={4}>
                        <VStack gap={3}>
                            <img className="login-logo" src="/brand/icon-512x512.png?v=2" alt="Vendora" />
                            <VStack gap={0.5}>
                                <Heading level={2}>Log in</Heading>
                                <Text type="supporting">Sign in to Vendora</Text>
                            </VStack>
                            {data.error ? <Banner status="error" title={data.error} /> : null}
                            <form method="post" action={data.action}>
                                <input type="hidden" name="_token" value={data.csrf} />
                                <VStack gap={2}>
                                    <TextInput label="Email" type="email" htmlName="email" value={email} onChange={setEmail} isRequired hasAutoFocus status={data.error ? { type: 'error' } : undefined} />
                                    <TextInput label="Password" type="password" htmlName="password" value={password} onChange={setPassword} isRequired />
                                    <Button label="Log in" type="submit" variant="primary" width="100%" />
                                </VStack>
                            </form>
                            {data.demo.length > 0 ? (
                                <VStack gap={1}>
                                    <Text type="supporting">Local demo accounts use the password password.</Text>
                                    {data.demo.map((account) => (
                                        <Button key={account.email} label={`${account.email} — ${account.label}`} variant="ghost" type="button" onClick={() => { setEmail(account.email); setPassword('password') }} />
                                    ))}
                                </VStack>
                            ) : null}
                        </VStack>
                    </Card>
                </div>
            </div>
        </Theme>
    )
}
