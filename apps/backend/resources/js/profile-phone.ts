import intlTelInput, { type Iso2 } from 'intl-tel-input/intlTelInputWithUtils'
import 'intl-tel-input/styles'

const lengths: Record<string, [number, number]> = {
    us: [10, 10],
    cn: [11, 11],
    gb: [10, 10],
    in: [10, 10],
    mx: [10, 10],
    ca: [10, 10],
    au: [9, 9],
    de: [10, 11],
    jp: [9, 10],
    sa: [9, 9],
}

const countries: Iso2[] = ['in', 'us', 'cn', 'gb', 'mx', 'ca', 'au', 'de', 'jp', 'sa']

declare global {
    interface Window {
        profilePhoneValid?: boolean
    }
}

export function initProfilePhoto(root: ParentNode) {
    const input = root.querySelector<HTMLInputElement>('input[name="avatar"]')
    if (!input || input.dataset.preview === 'ready') {
        return
    }
    input.dataset.preview = 'ready'
    input.addEventListener('change', () => {
        const file = input.files?.[0]
        if (!file || !file.type.startsWith('image/')) {
            return
        }
        const frame = input.closest('.profile-photo')
        if (!frame) {
            return
        }
        const url = URL.createObjectURL(file)
        let image = frame.querySelector('img')
        if (!image) {
            image = document.createElement('img')
            image.alt = ''
            frame.querySelector('span:not(.profile-upload)')?.replaceWith(image)
        }
        if (image.src.startsWith('blob:')) {
            URL.revokeObjectURL(image.src)
        }
        image.src = url
    })
}

export function initProfileSave(root: ParentNode) {
    const form = root.querySelector<HTMLFormElement>('#profile-details')
    const save = form?.querySelector<HTMLButtonElement>('button[type="submit"]')
    if (!form || !save) {
        return
    }
    const read = (name: string) => (form.elements.namedItem(name) as HTMLInputElement | null)?.value ?? ''
    const initial = {
        first_name: read('first_name'),
        last_name: read('last_name'),
        email: read('email'),
        phone: root.querySelector<HTMLInputElement>('#phone-value')?.value ?? '',
        country: root.querySelector<HTMLInputElement>('#phone-country')?.value ?? '',
    }
    const avatar = root.querySelector<HTMLInputElement>('input[name="avatar"]')
    const refresh = () => {
        const changed = read('first_name') !== initial.first_name
            || read('last_name') !== initial.last_name
            || read('email') !== initial.email
            || (root.querySelector<HTMLInputElement>('#phone-value')?.value ?? '') !== initial.phone
            || (root.querySelector<HTMLInputElement>('#phone-country')?.value ?? '') !== initial.country
            || (avatar?.files?.length ?? 0) > 0
        save.disabled = !changed
    }
    save.disabled = true
    form.addEventListener('input', refresh)
    form.addEventListener('change', refresh)
    root.querySelector('#phone-input')?.addEventListener('countrychange', refresh)
    avatar?.addEventListener('change', refresh)
}

export function initProfilePhone(root: ParentNode) {
    const input = root.querySelector<HTMLInputElement>('#phone-input')
    if (!input || input.dataset.intl === 'ready') {
        return
    }
    const form = input.closest('form')
    const error = root.querySelector<HTMLElement>('#phone-error')
    const phoneValue = root.querySelector<HTMLInputElement>('#phone-value')
    const phoneCountry = root.querySelector<HTMLInputElement>('#phone-country')
    const saved = input.dataset.country as Iso2
    const initial: Iso2 = input.value.trim() === '' || !countries.includes(saved) ? 'in' : saved
    const iti = intlTelInput(input, {
        onlyCountries: countries,
        countryOrder: countries,
        initialCountry: initial,
        separateDialCode: true,
        strictMode: true,
        nationalMode: true,
        formatAsYouType: true,
    })
    input.dataset.intl = 'ready'

    const sync = () => {
        const iso = iti.getSelectedCountry()?.iso2 || 'in'
        const [min, max] = lengths[iso] ?? [10, 10]
        const national = input.value.replace(/\D/g, '').replace(/^0+/, '')
        const valid = national === '' || (national.length >= min && national.length <= max && iti.isValidNumber() !== false)
        if (error) {
            error.textContent = min === max
                ? (error.dataset.exact || '').replace('__COUNT__', String(min))
                : (error.dataset.range || '').replace('__MIN__', String(min)).replace('__MAX__', String(max))
            error.hidden = valid
        }
        if (phoneValue) {
            phoneValue.value = national
        }
        if (phoneCountry) {
            phoneCountry.value = iso.toUpperCase()
        }
        window.profilePhoneValid = valid
        return valid
    }

    input.addEventListener('input', sync)
    input.addEventListener('countrychange', sync)
    form?.addEventListener('submit', (event) => {
        if (!sync()) {
            event.preventDefault()
        }
    })
    sync()
}
