@extends('panels.layout')

@section('content')
    @php
        $user = auth()->user();
        $parts = preg_split('/\s+/', trim($user->name), 2) ?: [];
        $first = old('first_name', $parts[0] ?? '');
        $last = old('last_name', $parts[1] ?? '');
        $membership = \App\Domain\Tenants\Models\TenantMembership::query()->where('user_id', $user->id)->value('role');
        $role = $user->is_platform_admin
            ? __('profile.platform_admin')
            : ($membership ? ucwords(str_replace('_', ' ', $membership)) : __('profile.member'));
        $avatar = $user->avatar_path ? asset('storage/'.$user->avatar_path) : null;
        $initial = strtoupper(substr($user->name, 0, 1));
        $phoneRules = \App\Panels\PhoneSettings::rules();
        $selectedCountry = (string) old('country', 'IN');
        $national = (string) old('phone', '');
        if (! session()->hasOldInput() && $user->phone) {
            $selectedCountry = \App\Panels\PhoneSettings::findCountry((string) $user->phone);
            $national = substr(ltrim((string) $user->phone, '+'), strlen($phoneRules[$selectedCountry]['code']));
        }
        $selectedRule = $phoneRules[$selectedCountry] ?? $phoneRules['IN'];
    @endphp
    <div class="profile-page">
    <header class="page-header">
        <div class="list-title">
            {!! \App\Panels\NavIcons::render('users') !!}
            <h1>{{ __('profile.title') }}</h1>
        </div>
    </header>

    <div class="setting-rows">
        <section class="setting-row">
            <div class="setting-copy">
                <h2>{{ __('profile.title') }}</h2>
                <p>{{ __('profile.intro') }}</p>
            </div>
            <div class="card">
                <div class="profile-id">
                    <label class="profile-photo">
                        @if ($avatar)
                            <img src="{{ $avatar }}" alt="">
                        @else
                            <span>{{ $initial }}</span>
                        @endif
                        <input form="profile-details" type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="{{ __('profile.photograph') }}">
                        <span class="profile-upload" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 8h3l2-2h6l2 2h3a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2z"/><circle cx="12" cy="13" r="3"/></svg></span>
                    </label>
                    <div>
                        <strong>{{ $user->name }}</strong>
                        <span class="pill">{{ $role }}</span>
                    </div>
                </div>
                <dl class="profile-facts">
                    <div><dt><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>{{ __('profile.email') }}</dt><dd>{{ $user->email }}</dd></div>
                    <div><dt><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M6 4h3l2 5-2 1a12 12 0 0 0 5 5l1-2 5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 4 6a2 2 0 0 1 2-2z"/></svg>{{ __('profile.phone') }}</dt><dd>{{ $user->phone ?: __('profile.empty') }}</dd></div>
                    <div><dt><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>{{ __('profile.joined') }}</dt><dd>{{ optional($user->created_at)->format('d M Y') }}</dd></div>
                    <div><dt><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="8"/><path d="M12 8v5l3 2"/></svg>{{ __('profile.last_updated') }}</dt><dd>{{ optional($user->updated_at)->format('d M Y') }}</dd></div>
                </dl>
            </div>
        </section>

        <section class="setting-row">
            <div class="setting-copy">
                <h2>{{ __('profile.basic') }}</h2>
                <p>{{ __('profile.basic_help') }}</p>
            </div>
            <form id="profile-details" class="card" method="post" action="{{ route($panel === 'vendor' ? 'vendor.profile.update' : 'admin.profile.update') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="section" value="details">
                <div class="fields-2">
                    <label>{{ __('profile.first_name') }}
                        <input name="first_name" value="{{ $first }}" required>
                        <span class="error" id="first-name-error" hidden>{{ __('profile.name_letters') }}</span>
                        @error('first_name')<span class="error">{{ $message }}</span>@enderror
                    </label>
                    <label>{{ __('profile.last_name') }}
                        <input name="last_name" value="{{ $last }}">
                        <span class="error" id="last-name-error" hidden>{{ __('profile.name_letters') }}</span>
                        @error('last_name')<span class="error">{{ $message }}</span>@enderror
                    </label>
                    <label>{{ __('profile.email') }}
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required>
                        @error('email')<span class="error">{{ $message }}</span>@enderror
                    </label>
                    <label>{{ __('profile.phone') }}
                        <input id="phone-input" type="tel" value="{{ $national }}" data-country="{{ strtolower($selectedCountry) }}" autocomplete="tel" inputmode="tel">
                        <input type="hidden" name="phone" id="phone-value" value="{{ $national }}">
                        <input type="hidden" name="country" id="phone-country" value="{{ $selectedCountry }}">
                        <span class="error" id="phone-error" hidden data-exact="{{ __('profile.phone_length', ['count' => '__COUNT__']) }}" data-range="{{ __('profile.phone_range', ['min' => '__MIN__', 'max' => '__MAX__']) }}">{{ $selectedRule['min'] === $selectedRule['max'] ? __('profile.phone_length', ['count' => $selectedRule['min']]) : __('profile.phone_range', ['min' => $selectedRule['min'], 'max' => $selectedRule['max']]) }}</span>
                        @error('phone')<span class="error">{{ $message }}</span>@enderror
                    </label>
                </div>
                <div class="card-actions">
                    <button class="btn btn-primary" type="submit" disabled>{{ __('profile.save') }}</button>
                </div>
            </form>
        </section>

        <section class="setting-row">
            <div class="setting-copy">
                <h2>{{ __('profile.password') }}</h2>
                <p>{{ __('profile.password_help') }}</p>
            </div>
            <form id="password-form" class="card" method="post" action="{{ route($panel === 'vendor' ? 'vendor.profile.update' : 'admin.profile.update') }}">
                @csrf
                <input type="hidden" name="section" value="password">
                <div class="fields-2">
                    <label>{{ __('profile.new_password') }}
                        <span class="secret">
                            <input id="new-password" type="password" name="password" autocomplete="new-password" placeholder="{{ __('profile.password_placeholder') }}">
                            <button type="button" class="secret-toggle" data-show="{{ __('profile.show_password') }}" data-hide="{{ __('profile.hide_password') }}" aria-label="{{ __('profile.show_password') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
                        </span>
                        <span class="error" id="password-min" hidden>{{ __('profile.password_min') }}</span>
                        @error('password')<span class="error">{{ $message }}</span>@enderror
                    </label>
                    <label>{{ __('profile.confirm_password') }}
                        <span class="secret">
                            <input type="password" name="password_confirmation" autocomplete="new-password" placeholder="{{ __('profile.password_placeholder') }}">
                            <button type="button" class="secret-toggle" data-show="{{ __('profile.show_password') }}" data-hide="{{ __('profile.hide_password') }}" aria-label="{{ __('profile.show_password') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
                        </span>
                        <span class="error" id="password-match" hidden>{{ __('profile.password_mismatch') }}</span>
                    </label>
                </div>
                @if (session('status'))
                    <p class="note">{{ session('status') }}</p>
                @endif
                <div class="card-actions">
                    <button class="btn btn-primary" type="submit" disabled>{{ __('profile.save') }}</button>
                </div>
            </form>
        </section>
    </div>
    <script>
        var detailsForm = document.getElementById('profile-details')
        if (detailsForm) {
            var firstError = document.getElementById('first-name-error')
            var lastError = document.getElementById('last-name-error')
            var nameOk = function (value) {
                return value === '' || /^[\p{L}\s.'-]+$/u.test(value)
            }
            var checkDetails = function () {
                var firstValid = nameOk(detailsForm.first_name.value)
                var lastValid = nameOk(detailsForm.last_name.value)
                firstError.hidden = firstValid
                lastError.hidden = lastValid
                return firstValid && lastValid && window.profilePhoneValid !== false
            }
            detailsForm.addEventListener('input', checkDetails)
            detailsForm.addEventListener('submit', function (event) {
                if (!checkDetails()) {
                    event.preventDefault()
                }
            })
        }
        var passwordForm = document.getElementById('password-form')
        if (passwordForm) {
            var save = passwordForm.querySelector('[type="submit"]')
            var mismatch = document.getElementById('password-match')
            var tooShort = document.getElementById('password-min')
            var sync = function () {
                var password = passwordForm.password.value
                var confirm = passwordForm.password_confirmation.value
                var short = password !== '' && password.length < 8
                var different = confirm !== '' && password !== confirm
                tooShort.hidden = !short
                mismatch.hidden = !different
                save.disabled = password === '' || confirm === '' || short || different
            }
            passwordForm.addEventListener('input', sync)
            passwordForm.addEventListener('submit', function (event) {
                var password = passwordForm.password.value
                var confirm = passwordForm.password_confirmation.value
                if (password.length < 8) {
                    event.preventDefault()
                    tooShort.hidden = false
                }
                if (password !== confirm) {
                    event.preventDefault()
                    mismatch.hidden = false
                }
            })
            passwordForm.querySelectorAll('.secret-toggle').forEach(function (button) {
                button.addEventListener('click', function () {
                    var input = button.parentElement.querySelector('input')
                    var hidden = input.type === 'password'
                    input.type = hidden ? 'text' : 'password'
                    button.setAttribute('aria-label', hidden ? button.dataset.hide : button.dataset.show)
                })
            })
        }
    </script>
    </div>
@endsection
