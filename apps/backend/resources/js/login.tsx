import { createRoot } from 'react-dom/client'
import { LoginApp, type LoginPayload } from './login-app'
import '../../astryx-themes'

const host = document.getElementById('login-app')
const payload = document.getElementById('login-payload')
if (host && payload?.textContent) {
    createRoot(host).render(<LoginApp data={JSON.parse(payload.textContent) as LoginPayload} />)
}
