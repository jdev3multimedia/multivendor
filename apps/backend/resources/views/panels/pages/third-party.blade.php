@extends('panels.layout')

@section('content')
    @php
        $pageKey = $pageKey ?? 'third-party';
    @endphp
    @if ($pageKey !== 'third-party')
        <header class="page-header">
            <div class="list-title">
                {!! \App\Panels\NavIcons::render('providers') !!}
                <h1>{{ $title }}</h1>
            </div>
        </header>
        <section class="card">
            <h2>{{ $title }}</h2>
            <p class="note">Set up {{ strtolower($title) }} for this marketplace.</p>
        </section>
    @else
        @php
            $tabs = [
                'sms' => 'SMS Module',
                'mail' => 'Mail Config',
                'map' => 'Map APIs',
                'social' => 'Social Logins',
                'recaptcha' => 'Recaptcha',
                'firebase' => 'Firebase OTP',
                'storage' => 'Storage Connection',
            ];
            $tab = request()->query('tab', 'sms');
            if (! isset($tabs[$tab])) {
                $tab = 'sms';
            }
            $saved = \App\Domain\Settings\ThirdPartyConfig::get($tab);
            $value = fn (string $key, string $default = '') => old($key, $saved[$key] ?? $default);
            $services = [
                'twilio' => ['Twilio', [
                    ['twilio_sid', 'Sid', 'Sid'],
                    ['twilio_messaging_sid', 'Messaging Service Sid', 'Messaging service sid'],
                    ['twilio_token', 'Token', 'Token'],
                    ['twilio_from', 'From', 'From'],
                ]],
                'twofactor' => ['2Factor', [
                    ['twofactor_key', 'Api Key', 'Api key'],
                ]],
                'nexmo' => ['Nexmo', [
                    ['nexmo_key', 'Api Key', 'Api key'],
                    ['nexmo_secret', 'Api Secret', 'Api secret'],
                    ['nexmo_from', 'From', 'From'],
                ]],
                'msg91' => ['MSG91', [
                    ['msg91_key', 'Auth Key', 'Auth key'],
                    ['msg91_template', 'Template Id', 'Template id'],
                    ['msg91_sender', 'Sender Id', 'Sender id'],
                ]],
                'fast2sms' => ['Fast2SMS', [
                    ['fast2sms_key', 'Api Key', 'Api key'],
                    ['fast2sms_sender', 'Sender Id', 'Sender id'],
                ]],
                'releans' => ['Releans', [
                    ['releans_key', 'Api Key', 'Api key'],
                    ['releans_sender', 'Sender', 'Sender'],
                ]],
                'messagebird' => ['MessageBird', [
                    ['messagebird_key', 'Access Key', 'Access key'],
                    ['messagebird_from', 'Originator', 'Originator'],
                ]],
                'termii' => ['Termii', [
                    ['termii_key', 'Api Key', 'Api key'],
                    ['termii_sender', 'Sender Id', 'Sender id'],
                ]],
            ];
        @endphp

        @php
            $thirdPartyNav = [
                'section' => $tab,
                'tabs' => collect($tabs)->map(fn ($label, $key) => [
                    'key' => $key,
                    'label' => $label,
                    'href' => route('admin.page', ['page' => 'third-party', 'tab' => $key]),
                ])->values(),
            ];
        @endphp
        @php
            $thirdPartyForm = [
                'csrf' => csrf_token(),
                'action' => route('admin.third-party.update'),
                'tab' => $tab,
                'status' => session('status'),
                'update' => __('third_party.update'),
                'services' => $tab === 'sms' ? collect($services)->map(fn ($service, $key) => [
                    'key' => $key,
                    'title' => $service[0],
                    'note' => 'Store this gateway for the marketplace. Sending a message still uses the provider.',
                    'status' => $value($key.'_status', 'inactive') === 'active' ? 'active' : 'inactive',
                    'fields' => collect($service[1])->map(fn ($field) => [
                        'name' => $field[0],
                        'label' => $field[1],
                        'placeholder' => $field[2],
                        'value' => $value($field[0]),
                    ])->values(),
                ])->values() : [],
                'fields' => $tab === 'sms' ? [] : collect(match ($tab) {
                    'mail' => [['mail_host', 'Host'], ['mail_port', 'Port'], ['mail_username', 'Username'], ['mail_password', 'Password'], ['mail_from', 'From address']],
                    'map' => [['map_key', 'Map API key']],
                    'social' => [['google_client_id', 'Google client id'], ['google_client_secret', 'Google client secret'], ['facebook_client_id', 'Facebook client id'], ['facebook_client_secret', 'Facebook client secret']],
                    'recaptcha' => [['recaptcha_site', 'Site key'], ['recaptcha_secret', 'Secret key']],
                    'firebase' => [['firebase_key', 'Web API key'], ['firebase_project', 'Project id']],
                    'storage' => [['storage_key', 'Access key'], ['storage_secret', 'Secret'], ['storage_bucket', 'Bucket'], ['storage_region', 'Region']],
                    default => [],
                })->map(fn ($field) => [
                    'name' => $field[0],
                    'label' => $field[1],
                    'value' => $value($field[0]),
                ])->values(),
                'title' => $tabs[$tab],
                'note' => 'Set up '.strtolower($tabs[$tab]).' for this marketplace.',
                'map' => $tab === 'map' ? [
                    'title' => __('third_party.map_title'),
                    'intro' => __('third_party.map_intro'),
                    'docs' => __('third_party.map_docs'),
                    'docsHref' => 'https://developers.google.com/maps/documentation',
                    'testAll' => __('third_party.test_all'),
                    'savedKey' => $value('map_key'),
                ] : null,
            ];
        @endphp
        <div id="third-party-app"></div>
        <script type="application/json" id="third-party-nav">@json($thirdPartyNav)</script>
        <script type="application/json" id="third-party-form">@json($thirdPartyForm)</script>
        <template id="third-party-body">
        @if ($tab === 'sms')
        @elseif ($tab === 'map')
                    <div class="map-config">
                    <div class="map-config-grid">
                        @php
                            $mapRecord = session('third_party.map_test', []);
                            $savedChecks = is_array($mapRecord['checks'] ?? null) ? $mapRecord['checks'] : [];
                            $savedIds = ['map', 'polygon', 'geocode', 'places'];
                            $savedComplete = count(array_filter($savedIds, fn ($id) => is_array($savedChecks[$id] ?? null))) === 4;
                            $savedFailed = $savedComplete && collect($savedIds)->contains(fn ($id) => empty($savedChecks[$id]['ok']));
                            $servicePerms = [
                                'map' => ['maps-js'],
                                'polygon' => ['maps-js', 'geometry'],
                                'geocode' => ['places', 'geocode'],
                                'places' => ['places'],
                            ];
                            $permissionNames = [];
                            foreach (__('third_party.map_api_uses') as $permissionRow) {
                                $permissionNames[$permissionRow[0]] = $permissionRow[1];
                            }
                        @endphp
                        <div>
                            <span class="map-key-mark" id="map-key-mark" @if(! $savedComplete || $savedFailed) hidden @endif aria-hidden="true"></span>
                            <p class="map-banner {{ $savedFailed ? 'is-bad' : '' }}" id="map-key-banner" @if(! $savedComplete) hidden @endif>{{ $savedComplete ? ($savedFailed ? __('third_party.map_partial') : __('third_party.map_valid')) : '' }}</p>
                            <p class="map-record" id="map-record" data-tested="{{ $mapRecord['tested_at'] ?? '' }}" data-loaded="{{ $mapRecord['map_loaded_at'] ?? '' }}" @if(empty($mapRecord['tested_at'])) hidden @endif></p>
                            <div class="map-services-head">
                                <h3>{{ __('third_party.map_services') }}</h3>
                            </div>
                            <div id="map-test-report" class="map-services"
                                data-url="{{ route('admin.third-party.map-test') }}"
                                data-ok="{{ __('third_party.check_ok') }}"
                                data-failed="{{ __('third_party.check_failed') }}"
                                data-running="{{ __('third_party.check_running') }}"
                                data-default="{{ __('third_party.map_rejected') }}"
                                data-invalid="{{ __('third_party.map_invalid') }}"
                                data-referrer="{{ __('third_party.map_referrer') }}"
                                data-inactive="{{ __('third_party.map_inactive') }}"
                                data-billing="{{ __('third_party.map_billing') }}"
                                data-loaded="{{ __('third_party.map_loaded') }}"
                                data-polygon-ok="{{ __('third_party.check_polygon_ok') }}"
                                data-polygon-fail="{{ __('third_party.check_polygon_fail') }}"
                                data-polygon-request="{{ __('third_party.check_polygon_request') }}"
                                data-unreachable="{{ __('third_party.check_unreachable') }}"
                                data-valid="{{ __('third_party.map_valid') }}"
                                data-partial="{{ __('third_party.map_partial') }}"
                                data-view="{{ __('third_party.check_view') }}"
                                data-request-label="{{ __('third_party.check_request') }}"
                                data-response-label="{{ __('third_party.check_response') }}"
                                data-record="{{ route('admin.third-party.map-test-record') }}"
                                data-tested-label="{{ __('third_party.map_tested') }}"
                                data-loaded-label="{{ __('third_party.map_loaded_at') }}">
                                @foreach ([
                                    ['map', 'third_party.check_map', 'third_party.check_map_help'],
                                    ['polygon', 'third_party.check_polygon', 'third_party.check_polygon_help'],
                                    ['geocode', 'third_party.check_geocode', 'third_party.check_geocode_help'],
                                    ['places', 'third_party.check_places', 'third_party.check_places_help'],
                                ] as [$serviceId, $serviceTitle, $serviceHelp])
                                    @php $saved = is_array($savedChecks[$serviceId] ?? null) ? $savedChecks[$serviceId] : null; @endphp
                                    <section class="map-service" id="map-check-{{ $serviceId }}" data-help="{{ __($serviceHelp) }}">
                                        <div class="map-service-row">
                                            <span class="map-service-icon" aria-hidden="true">
                                                @if ($serviceId === 'map')
                                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 6 6-2 6 2 6-2v14l-6 2-6-2-6 2z"/><path d="M9 4v14M15 6v14"/></svg>
                                                @elseif ($serviceId === 'polygon')
                                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 4 8.5v7L12 21l8-5.5v-7z"/></svg>
                                                @elseif ($serviceId === 'geocode')
                                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                                                @else
                                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                                @endif
                                            </span>
                                            <div class="map-service-copy">
                                                <strong>{{ __($serviceTitle) }}</strong>
                                                <p class="message {{ $saved && empty($saved['ok']) ? 'is-bad' : '' }}">{{ $saved && empty($saved['ok']) ? ($saved['message'] ?? __($serviceHelp)) : __($serviceHelp) }}</p>
                                                <p class="map-uses">
                                                    @foreach ($servicePerms[$serviceId] as $permId)
                                                        <a href="#map-perm-{{ $permId }}" data-perm="{{ $permId }}">{{ $permissionNames[$permId] }}</a>
                                                    @endforeach
                                                </p>
                                            </div>
                                            <span class="state {{ $saved ? (empty($saved['ok']) ? 'is-bad' : 'is-ok') : '' }}">{{ $saved ? (empty($saved['ok']) ? __('third_party.check_failed') : __('third_party.check_ok')) : '' }}</span>
                                            <button class="map-row-test" type="button" data-check="{{ $serviceId }}" disabled>{{ __('third_party.test') }}</button>
                                            <button class="map-info" type="button" aria-expanded="false" aria-label="{{ __('third_party.check_view') }}">i</button>
                                        </div>
                                        <div class="detail" hidden>
                                            <p class="detail-note">{{ $saved['message'] ?? '' }}</p>
                                            <strong>{{ __('third_party.check_request') }}</strong>
                                            <pre class="request">{{ $saved['request'] ?? '' }}</pre>
                                            <strong>{{ __('third_party.check_response') }}</strong>
                                            <pre class="response">{{ $saved['response'] ?? '' }}</pre>
                                        </div>
                                        @if ($serviceId === 'geocode')
                                            <div class="address-live" id="address-live" hidden>
                                                <p class="address-query" id="address-query"></p>
                                                <div id="address-suggest"></div>
                                            </div>
                                        @endif
                                    </section>
                                @endforeach
                            </div>
                            <div class="map-used">
                                <button class="map-used-toggle" id="map-used-toggle" type="button" aria-expanded="false" aria-controls="map-used-body">
                                    <span>{{ __('third_party.map_using') }}</span>
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div class="map-used-body" id="map-used-body" hidden>
                                    <ul>
                                        @foreach (__('third_party.map_api_uses') as [$permId, $permission, $feature])
                                            <li id="map-perm-{{ $permId }}" data-for="{{ $permId }}">
                                                <b>{{ $permission }}</b>
                                                <span>{{ $feature }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <p>{{ __('third_party.map_api_unused') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="map-stage">
                            <div class="map-stage-bar">
                                <div class="map-search">
                                    <input id="map-search" type="search" placeholder="{{ __('third_party.map_search') }}" autocomplete="off"
                                        data-searching="{{ __('third_party.map_searching') }}"
                                        data-autocomplete="{{ route('admin.third-party.map-autocomplete') }}"
                                        data-place="{{ route('admin.third-party.map-place') }}">
                                    <div id="map-suggest" class="map-suggest" hidden></div>
                                </div>
                                <div class="map-type">
                                    <button type="button" data-type="roadmap" class="is-on">{{ __('third_party.map_type_map') }}</button>
                                    <button type="button" data-type="satellite">{{ __('third_party.map_type_satellite') }}</button>
                                </div>
                            </div>
                            <div id="map-test-canvas" class="map-test"></div>
                            <div class="map-area-tools">
                                <button type="button" id="map-draw-start">
                                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    {{ __('third_party.draw') }}
                                </button>
                                <button type="button" id="map-draw-done">
                                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>
                                    {{ __('third_party.draw_finish') }}
                                </button>
                                <button type="button" id="map-draw-clear">
                                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
                                    {{ __('third_party.draw_clear') }}
                                </button>
                            </div>
                            <div class="map-area-stats" id="map-draw" data-result="{{ __('third_party.draw_result') }}" data-need="{{ __('third_party.draw_need_points') }}">
                                <div><span>{{ __('third_party.draw_points') }}</span><strong id="map-draw-points">0</strong></div>
                                <div><span>{{ __('third_party.draw_area') }}</span><strong id="map-draw-area">0 km²</strong></div>
                                <div><span>{{ __('third_party.draw_distance') }}</span><strong id="map-draw-distance">0 km</strong></div>
                            </div>
                            <p class="map-loaded-time" id="map-loaded-time" hidden></p>
                            <div class="map-tools">
                                <button type="button" data-map-zoom="1" aria-label="+">+</button>
                                <button type="button" data-map-zoom="-1" aria-label="−">−</button>
                                <button type="button" id="map-reset" aria-label="Reset">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2"/></svg>
                                </button>
                                <button type="button" id="map-clear" aria-label="Clear">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    </div>
                    </div>
            @endif
        </template>
            @if ($tab === 'map')
                <script>
                    window.vendoraInitThirdParty = function () {
                    var mapKey = document.querySelector('[name="map_key"]')
                    var mapSave = document.getElementById('map-key-save')
                    var mapTest = document.getElementById('map-key-test')
                    var mapCanvas = document.getElementById('map-test-canvas')
                    var mapReport = document.getElementById('map-test-report')
                    if (mapKey && mapSave && mapReport) {
                        var savedKey = mapKey.getAttribute('data-saved') || ''
                        var attempt = 0
                        var activeKey = ''
                        var mapReason = ''
                        var checks = ['map', 'polygon', 'geocode', 'places']
                        var mapBanner = document.getElementById('map-key-banner')
                        var mapMark = document.getElementById('map-key-mark')
                        var mapSearch = document.getElementById('map-search')
                        var liveMap = null
                        var searchMarker = null
                        var zonePolygon = null
                        var syncMapKey = function () {
                            var empty = mapKey.value.trim() === ''
                            mapSave.disabled = mapKey.value === savedKey
                            if (mapTest) mapTest.disabled = empty
                            mapReport.querySelectorAll('.map-row-test').forEach(function (button) {
                                button.disabled = empty
                            })
                        }
                        var pretty = function (value) {
                            return JSON.stringify(value, null, 2)
                        }
                        var reasonFrom = function (text) {
                            if (text.indexOf('InvalidKey') !== -1 || text.indexOf('invalid-key') !== -1) return 'invalid'
                            if (text.indexOf('RefererNotAllowed') !== -1 || text.indexOf('referer-not-allowed') !== -1) return 'referrer'
                            if (text.indexOf('ApiNotActivated') !== -1 || text.indexOf('api-not-activated') !== -1) return 'inactive'
                            if (text.indexOf('BillingNotEnabled') !== -1 || text.indexOf('billing-not-enabled') !== -1) return 'billing'
                            return ''
                        }
                        var setCheck = function (id, result) {
                            var row = document.getElementById('map-check-' + id)
                            if (!row) return
                            var state = row.querySelector('.state')
                            state.textContent = mapReport.getAttribute(result.ok ? 'data-ok' : 'data-failed')
                            state.className = 'state ' + (result.ok ? 'is-ok' : 'is-bad')
                            var message = row.querySelector('.message')
                            message.textContent = result.summary || (result.ok ? (row.getAttribute('data-help') || '') : (result.message || row.getAttribute('data-help') || ''))
                            message.className = 'message' + (result.ok ? '' : ' is-bad')
                            row.querySelector('.detail-note').textContent = result.message || ''
                            row.querySelector('.request').textContent = result.request || ''
                            row.querySelector('.response').textContent = result.response || ''
                            refreshBanner()
                        }
                        var rememberedAttempt = 0
                        var formatWhen = function (iso) {
                            var date = new Date(iso)
                            if (!iso || Number.isNaN(date.getTime())) return ''
                            return date.toLocaleString(undefined, { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' })
                        }
                        var showRecord = function (tested, loaded) {
                            var line = document.getElementById('map-record')
                            var onMap = document.getElementById('map-loaded-time')
                            var parts = []
                            if (tested) parts.push((mapReport.getAttribute('data-tested-label') || '') + ' · ' + formatWhen(tested))
                            if (loaded) parts.push((mapReport.getAttribute('data-loaded-label') || '') + ' · ' + formatWhen(loaded))
                            if (line) {
                                line.textContent = parts.join('   ')
                                line.hidden = parts.length === 0
                            }
                            if (onMap) {
                                onMap.textContent = loaded ? ((mapReport.getAttribute('data-loaded-label') || '') + ' · ' + formatWhen(loaded)) : ''
                                onMap.hidden = !loaded
                            }
                        }
                        var saveRecord = function () {
                            var payload = { checks: {} }
                            checks.forEach(function (id) {
                                var row = document.getElementById('map-check-' + id)
                                var state = row.querySelector('.state')
                                if (state.className.indexOf('is-ok') === -1 && state.className.indexOf('is-bad') === -1) return
                                payload.checks[id] = {
                                    ok: state.className.indexOf('is-ok') !== -1,
                                    message: row.querySelector('.detail-note').textContent,
                                    request: row.querySelector('.request').textContent,
                                    response: row.querySelector('.response').textContent,
                                }
                            })
                            var token = document.querySelector('input[name=_token]')
                            fetch(mapReport.getAttribute('data-record'), {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': token ? token.value : '',
                                },
                                body: JSON.stringify(payload),
                            }).then(function (response) { return response.json() }).then(function (body) {
                                if (body) showRecord(body.tested_at, body.map_loaded_at)
                            }).catch(function () {})
                        }
                        var rememberRecord = function () {
                            if (rememberedAttempt === attempt) return
                            rememberedAttempt = attempt
                            saveRecord()
                        }
                        var refreshBanner = function () {
                            if (!mapBanner) return
                            var done = checks.every(function (id) {
                                return document.getElementById('map-check-' + id).querySelector('.state').className.indexOf('is-ok') !== -1
                                    || document.getElementById('map-check-' + id).querySelector('.state').className.indexOf('is-bad') !== -1
                            })
                            if (!done) {
                                mapBanner.hidden = true
                                if (mapMark) mapMark.hidden = true
                                return
                            }
                            var failed = checks.some(function (id) {
                                return document.getElementById('map-check-' + id).querySelector('.state').className.indexOf('is-bad') !== -1
                            })
                            mapBanner.hidden = false
                            mapBanner.className = failed ? 'map-banner is-bad' : 'map-banner'
                            mapBanner.textContent = mapReport.getAttribute(failed ? 'data-partial' : 'data-valid')
                            if (mapMark) mapMark.hidden = failed
                            rememberRecord()
                        }
                        var openReport = function () {
                            if (mapBanner) mapBanner.hidden = true
                            if (mapMark) mapMark.hidden = true
                            checks.forEach(function (id) {
                                var row = document.getElementById('map-check-' + id)
                                var state = row.querySelector('.state')
                                state.textContent = mapReport.getAttribute('data-running')
                                state.className = 'state is-running'
                                var message = row.querySelector('.message')
                                message.textContent = row.getAttribute('data-help') || ''
                                message.className = 'message'
                                row.querySelector('.detail').hidden = true
                                row.querySelector('.map-info').setAttribute('aria-expanded', 'false')
                            })
                        }
                        mapReport.querySelectorAll('.map-info').forEach(function (button) {
                            button.addEventListener('click', function () {
                                var detail = button.closest('.map-service').querySelector('.detail')
                                var open = detail.hidden
                                detail.hidden = !open
                                button.setAttribute('aria-expanded', open ? 'true' : 'false')
                            })
                        })
                        var linkTimer = null
                        var usedToggle = document.getElementById('map-used-toggle')
                        var usedBody = document.getElementById('map-used-body')
                        var openPermList = function () {
                            if (!usedBody || !usedToggle || !usedBody.hidden) return
                            usedBody.hidden = false
                            usedToggle.setAttribute('aria-expanded', 'true')
                        }
                        if (usedToggle && usedBody) {
                            usedToggle.addEventListener('click', function () {
                                var open = usedBody.hidden
                                usedBody.hidden = !open
                                usedToggle.setAttribute('aria-expanded', open ? 'true' : 'false')
                            })
                        }
                        var showPermLink = function (permId, service) {
                            openPermList()
                            document.querySelectorAll('.is-linked').forEach(function (node) { node.classList.remove('is-linked') })
                            var target = document.getElementById('map-perm-' + permId)
                            if (target) {
                                target.classList.add('is-linked')
                                target.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
                            }
                            if (service) service.classList.add('is-linked')
                            window.clearTimeout(linkTimer)
                            linkTimer = window.setTimeout(function () {
                                document.querySelectorAll('.is-linked').forEach(function (node) { node.classList.remove('is-linked') })
                            }, 1600)
                        }
                        document.querySelectorAll('.map-uses a').forEach(function (link) {
                            link.addEventListener('click', function (event) {
                                event.preventDefault()
                                showPermLink(link.getAttribute('data-perm'), link.closest('.map-service'))
                            })
                        })
                        document.querySelectorAll('.map-used li').forEach(function (item) {
                            item.addEventListener('click', function () {
                                var permId = item.getAttribute('data-for')
                                document.querySelectorAll('.is-linked').forEach(function (node) { node.classList.remove('is-linked') })
                                item.classList.add('is-linked')
                                document.querySelectorAll('.map-uses a[data-perm="' + permId + '"]').forEach(function (link) {
                                    link.closest('.map-service').classList.add('is-linked')
                                })
                                window.clearTimeout(linkTimer)
                                linkTimer = window.setTimeout(function () {
                                    document.querySelectorAll('.is-linked').forEach(function (node) { node.classList.remove('is-linked') })
                                }, 1600)
                            })
                        })
                        var mapRequest = 'GET https://maps.googleapis.com/maps/api/js?v=weekly&key=[key]'
                        var failMap = function () {
                            var link = mapCanvas.querySelector('a')
                            var overlay = (mapCanvas.innerText || '').replace(/\s+/g, ' ').trim()
                            var found = mapReason || reasonFrom((link ? link.href : '') + ' ' + overlay)
                            if (found) mapReason = found
                            var message = mapReport.getAttribute('data-' + (mapReason || 'default')) || mapReport.getAttribute('data-default')
                            var body = { status: mapReason || 'REJECTED', error_message: message }
                            if (overlay) body.google = overlay.slice(0, 500)
                            var result = { ok: false, message: message, request: mapRequest, response: pretty(body) }
                            setCheck('map', result)
                            setCheck('polygon', {
                                ok: false,
                                message: mapReport.getAttribute('data-polygon-fail'),
                                request: mapRequest,
                                response: pretty(body),
                            })
                        }
                        var watchConsole = function () {
                            if (console.error.__mapTest) return
                            var original = console.error
                            var wrapped = function () {
                                var line = Array.prototype.join.call(arguments, ' ')
                                var found = reasonFrom(line)
                                if (found) mapReason = found
                                return original.apply(console, arguments)
                            }
                            wrapped.__mapTest = true
                            console.error = wrapped
                        }
                        var paintMap = function (done) {
                            mapCanvas.innerHTML = ''
                            liveMap = new google.maps.Map(mapCanvas, {
                                center: { lat: 28.6139, lng: 77.209 },
                                zoom: 11,
                                mapTypeControl: false,
                                streetViewControl: false,
                                fullscreenControl: false,
                                zoomControl: false,
                                colorScheme: window.vendoraMapColorScheme(),
                            })
                            window.vendoraTrackMap(liveMap)
                            window.setTimeout(function () {
                                var map = liveMap
                                var drawn = mapCanvas.querySelector('.gm-style') && map && map.getCenter()
                                var rejected = mapCanvas.innerText.indexOf('Oops') !== -1 || mapCanvas.innerText.indexOf('didn') !== -1
                                if (!drawn || rejected) {
                                    if (done) done(false)
                                    return
                                }
                                try {
                                    var path = [
                                        { lat: 28.7, lng: 77.1 },
                                        { lat: 28.7, lng: 77.35 },
                                        { lat: 28.5, lng: 77.35 },
                                        { lat: 28.5, lng: 77.1 },
                                    ]
                                    var polygon = new google.maps.Polygon({
                                        paths: path,
                                        strokeColor: '#1a73e8',
                                        strokeWeight: 2,
                                        fillColor: '#1a73e8',
                                        fillOpacity: 0.25,
                                        map: map,
                                    })
                                    var bounds = new google.maps.LatLngBounds()
                                    path.forEach(function (point) { bounds.extend(point) })
                                    map.fitBounds(bounds)
                                    zonePolygon = polygon
                                    if (done) done(true, map)
                                } catch (error) {
                                    if (done) done(false, map, error)
                                }
                            }, 600)
                        }
                        var drawMap = function () {
                            paintMap(function (ok, map, error) {
                                if (!ok) {
                                    if (error) {
                                        setCheck('polygon', {
                                            ok: false,
                                            message: mapReport.getAttribute('data-polygon-fail'),
                                            request: mapReport.getAttribute('data-polygon-request'),
                                            response: pretty({ status: 'FAILED', error_message: String(error && error.message || error) }),
                                        })
                                    }
                                    failMap()
                                    return
                                }
                                var center = map.getCenter()
                                setCheck('map', {
                                    ok: true,
                                    message: mapReport.getAttribute('data-loaded'),
                                    request: mapRequest,
                                    response: pretty({ status: 'OK', center: center.toUrlValue(5), zoom: map.getZoom() }),
                                })
                                setCheck('polygon', {
                                    ok: true,
                                    message: mapReport.getAttribute('data-polygon-ok'),
                                    request: mapReport.getAttribute('data-polygon-request'),
                                    response: pretty({ status: 'OK', path: [[28.7, 77.1], [28.7, 77.35], [28.5, 77.35], [28.5, 77.1]] }),
                                })
                            })
                        }
                        var probeSearches = function (key, current, only) {
                            var token = document.querySelector('input[name=_token]')
                            fetch(mapReport.getAttribute('data-url'), {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': token ? token.value : '',
                                },
                                body: JSON.stringify({ map_key: key }),
                            }).then(function (response) {
                                return response.json().then(function (body) {
                                    return { ok: response.ok, body: body }
                                })
                            }).then(function (result) {
                                if (current !== attempt) return
                                var names = only ? [only] : ['geocode', 'places']
                                names.forEach(function (name) {
                                    var row = result.body && result.body[name]
                                    if (!row) {
                                        setCheck(name, {
                                            ok: false,
                                            message: mapReport.getAttribute('data-unreachable'),
                                            request: '',
                                            response: pretty({ error_message: (result.body && result.body.message) || mapReport.getAttribute('data-default') }),
                                        })
                                        return
                                    }
                                    setCheck(name, {
                                        ok: !!row.ok,
                                        message: row.message || mapReport.getAttribute('data-default'),
                                        request: row.request || '',
                                        response: row.response || '',
                                    })
                                })
                                if (only) saveRecord()
                            }).catch(function () {
                                if (current !== attempt) return
                                var names = only ? [only] : ['geocode', 'places']
                                names.forEach(function (name) {
                                    setCheck(name, {
                                        ok: false,
                                        message: mapReport.getAttribute('data-unreachable'),
                                        request: '',
                                        response: '',
                                    })
                                })
                            })
                        }
                        var startMapTest = function () {
                            var key = mapKey.value.trim()
                            if (!key) return
                            if (typeof stopAreaDraw === 'function') stopAreaDraw()
                            attempt += 1
                            var current = attempt
                            mapReason = ''
                            openReport()
                            probeSearches(key, current)
                            watchConsole()
                            window.gm_authFailure = function () {
                                if (current !== attempt) return
                                window.setTimeout(failMap, 50)
                            }
                            if (window.google && window.google.maps && window.google.maps.Map && activeKey === key) {
                                drawMap()
                                return
                            }
                            var callback = 'vendoraShowMap' + current
                            window[callback] = function () {
                                if (current !== attempt) return
                                activeKey = key
                                drawMap()
                            }
                            var previous = document.getElementById('vendora-maps-js')
                            if (previous) previous.remove()
                            if (window.google) {
                                try { delete window.google } catch (error) { window.google = undefined }
                            }
                            var script = document.createElement('script')
                            script.id = 'vendora-maps-js'
                            script.async = true
                            script.src = 'https://maps.googleapis.com/maps/api/js?v=weekly&key=' + encodeURIComponent(key) + '&callback=' + callback
                            script.onerror = function () {
                                if (current === attempt) failMap()
                            }
                            document.head.appendChild(script)
                        }
                        mapKey.addEventListener('input', syncMapKey)
                        if (mapTest) mapTest.addEventListener('click', startMapTest)
                        if (mapSearch) {
                            var suggestBox = document.getElementById('map-suggest')
                            var addressLive = document.getElementById('address-live')
                            var addressQuery = document.getElementById('address-query')
                            var addressSuggest = document.getElementById('address-suggest')
                            var suggestTimer = null
                            var suggestToken = 0
                            var suggestItems = []
                            var suggestIndex = -1
                            var hideSuggest = function (keepCard) {
                                if (suggestBox) {
                                    suggestBox.hidden = true
                                    suggestBox.textContent = ''
                                }
                                suggestItems = []
                                suggestIndex = -1
                                if (!keepCard && addressLive) {
                                    addressLive.hidden = true
                                    if (addressQuery) addressQuery.textContent = ''
                                    if (addressSuggest) addressSuggest.textContent = ''
                                }
                            }
                            var fillSuggest = function (box, loading) {
                                if (!box) return
                                box.textContent = ''
                                if (loading) {
                                    var row = document.createElement('div')
                                    row.className = 'loading'
                                    var spin = document.createElement('span')
                                    spin.className = 'spin'
                                    var label = document.createElement('span')
                                    label.textContent = mapSearch.getAttribute('data-searching') || ''
                                    row.appendChild(spin)
                                    row.appendChild(label)
                                    box.appendChild(row)
                                    return
                                }
                                suggestItems.forEach(function (item, index) {
                                    var button = document.createElement('button')
                                    button.type = 'button'
                                    button.textContent = item.label
                                    if (index === suggestIndex) button.className = 'is-on'
                                    button.addEventListener('mousedown', function (event) {
                                        event.preventDefault()
                                        chooseSuggest(item)
                                    })
                                    box.appendChild(button)
                                })
                            }
                            var showTyping = function (query) {
                                if (!addressLive || !addressQuery) return
                                addressLive.hidden = false
                                addressQuery.textContent = query
                            }
                            var showSearching = function () {
                                if (suggestBox) {
                                    if (!suggestBox.querySelector('.loading')) fillSuggest(suggestBox, true)
                                    suggestBox.hidden = false
                                }
                                if (addressSuggest) fillSuggest(addressSuggest, true)
                            }
                            var moveToPlace = function (lat, lng, label) {
                                if (!liveMap) return
                                var position = { lat: Number(lat), lng: Number(lng) }
                                liveMap.setCenter(position)
                                liveMap.setZoom(13)
                                if (searchMarker) searchMarker.setMap(null)
                                searchMarker = new google.maps.Marker({ map: liveMap, position: position, title: label || '' })
                            }
                            var chooseSuggest = function (item) {
                                mapSearch.value = item.label
                                hideSuggest(true)
                                if (addressQuery) addressQuery.textContent = item.label
                                if (addressSuggest) addressSuggest.textContent = ''
                                var token = document.querySelector('input[name=_token]')
                                fetch(mapSearch.getAttribute('data-place'), {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': token ? token.value : '',
                                    },
                                    body: JSON.stringify({ map_key: mapKey.value.trim(), place_id: item.place_id }),
                                }).then(function (response) { return response.json() }).then(function (body) {
                                    if (body && body.lat != null && body.lng != null) moveToPlace(body.lat, body.lng, body.label || item.label)
                                }).catch(function () {})
                            }
                            var paintSuggest = function () {
                                fillSuggest(suggestBox, false)
                                fillSuggest(addressSuggest, false)
                                if (suggestBox) suggestBox.hidden = suggestItems.length === 0
                            }
                            mapSearch.addEventListener('input', function () {
                                var query = mapSearch.value.trim()
                                window.clearTimeout(suggestTimer)
                                if (query.length < 2) {
                                    hideSuggest()
                                    return
                                }
                                showTyping(query)
                                suggestTimer = window.setTimeout(function () {
                                    showSearching()
                                    var current = ++suggestToken
                                    var token = document.querySelector('input[name=_token]')
                                    fetch(mapSearch.getAttribute('data-autocomplete'), {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': token ? token.value : '',
                                        },
                                        body: JSON.stringify({ map_key: mapKey.value.trim(), input: query }),
                                    }).then(function (response) { return response.json() }).then(function (body) {
                                        if (current !== suggestToken) return
                                        suggestItems = (body && body.suggestions) || []
                                        suggestIndex = suggestItems.length ? 0 : -1
                                        paintSuggest()
                                    }).catch(function () {
                                        if (current === suggestToken) hideSuggest()
                                    })
                                }, 400)
                            })
                            mapSearch.addEventListener('keydown', function (event) {
                                if (event.key === 'ArrowDown' && suggestItems.length) {
                                    event.preventDefault()
                                    suggestIndex = Math.min(suggestItems.length - 1, suggestIndex + 1)
                                    paintSuggest()
                                    return
                                }
                                if (event.key === 'ArrowUp' && suggestItems.length) {
                                    event.preventDefault()
                                    suggestIndex = Math.max(0, suggestIndex - 1)
                                    paintSuggest()
                                    return
                                }
                                if (event.key === 'Escape') {
                                    hideSuggest()
                                    return
                                }
                                if (event.key !== 'Enter') return
                                event.preventDefault()
                                if (suggestIndex >= 0 && suggestItems[suggestIndex]) {
                                    chooseSuggest(suggestItems[suggestIndex])
                                    return
                                }
                                var query = mapSearch.value.trim()
                                if (!query || !liveMap || !google.maps || !google.maps.Geocoder) return
                                new google.maps.Geocoder().geocode({ address: query }, function (results, status) {
                                    if (status !== 'OK' || !results[0]) return
                                    var location = results[0].geometry.location
                                    moveToPlace(location.lat(), location.lng(), results[0].formatted_address)
                                })
                            })
                            mapSearch.addEventListener('blur', function () {
                                window.setTimeout(hideSuggest, 150)
                            })
                        }
                        document.querySelectorAll('[data-type]').forEach(function (button) {
                            button.addEventListener('click', function () {
                                if (!liveMap) return
                                liveMap.setMapTypeId(button.getAttribute('data-type'))
                                document.querySelectorAll('[data-type]').forEach(function (item) {
                                    item.classList.toggle('is-on', item === button)
                                })
                            })
                        })
                        document.querySelectorAll('[data-map-zoom]').forEach(function (button) {
                            button.addEventListener('click', function () {
                                if (!liveMap) return
                                liveMap.setZoom(liveMap.getZoom() + Number(button.getAttribute('data-map-zoom')))
                            })
                        })
                        var mapReset = document.getElementById('map-reset')
                        if (mapReset) {
                            mapReset.addEventListener('click', function () {
                                if (!liveMap) return
                                if (zonePolygon) {
                                    var bounds = new google.maps.LatLngBounds()
                                    zonePolygon.getPath().forEach(function (point) { bounds.extend(point) })
                                    liveMap.fitBounds(bounds)
                                }
                            })
                        }
                        var mapClear = document.getElementById('map-clear')
                        if (mapClear) {
                            mapClear.addEventListener('click', function () {
                                if (searchMarker) searchMarker.setMap(null)
                                searchMarker = null
                                if (mapSearch) {
                                    mapSearch.value = ''
                                    mapSearch.dispatchEvent(new Event('input'))
                                }
                            })
                        }
                        syncMapKey()
                        var drawPoints = []
                        var draftLine = null
                        var draftDots = []
                        var drawClick = null
                        var drawDouble = null
                        var clickWait = null
                        var formatArea = function (meters) {
                            if (meters >= 1000000) return (meters / 1000000).toFixed(2) + ' km²'
                            return Math.round(meters).toLocaleString() + ' m²'
                        }
                        var formatDistance = function (meters) {
                            if (meters >= 1000) return (meters / 1000).toFixed(2) + ' km'
                            return Math.round(meters).toLocaleString() + ' m'
                        }
                        var setAreaStats = function (points, area, distance) {
                            var pointNode = document.getElementById('map-draw-points')
                            var areaNode = document.getElementById('map-draw-area')
                            var distanceNode = document.getElementById('map-draw-distance')
                            if (pointNode) pointNode.textContent = String(points)
                            if (areaNode) areaNode.textContent = area
                            if (distanceNode) distanceNode.textContent = distance
                        }
                        var measurePath = function (path, done) {
                            var count = path && typeof path.getLength === 'function' ? path.getLength() : (path ? path.length : 0)
                            if (!window.google || !google.maps.importLibrary || count < 2) {
                                done(0, 0)
                                return
                            }
                            google.maps.importLibrary('geometry').then(function (lib) {
                                done(lib.spherical.computeArea(path), lib.spherical.computeLength(path))
                            }).catch(function () { done(0, 0) })
                        }
                        var redrawDraft = function () {
                            if (draftLine) draftLine.setMap(null)
                            draftDots.forEach(function (dot) { dot.setMap(null) })
                            draftDots = []
                            setAreaStats(drawPoints.length, '0 km²', '0 km')
                            if (!drawPoints.length || !liveMap) return
                            draftLine = new google.maps.Polyline({ path: drawPoints, map: liveMap, strokeColor: '#1a73e8', strokeWeight: 2 })
                            drawPoints.forEach(function (point) {
                                draftDots.push(new google.maps.Marker({
                                    position: point,
                                    map: liveMap,
                                    clickable: false,
                                    icon: { path: google.maps.SymbolPath.CIRCLE, scale: 5, fillColor: '#1a73e8', fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2 },
                                }))
                            })
                            if (drawPoints.length >= 3) {
                                measurePath(drawPoints, function (area, distance) {
                                    setAreaStats(drawPoints.length, formatArea(area), formatDistance(distance))
                                })
                            }
                        }
                        var stopAreaDraw = function () {
                            window.clearTimeout(clickWait)
                            if (window.google && drawClick) google.maps.event.removeListener(drawClick)
                            if (window.google && drawDouble) google.maps.event.removeListener(drawDouble)
                            drawClick = null
                            drawDouble = null
                            if (liveMap) liveMap.setOptions({ draggableCursor: null, disableDoubleClickZoom: false })
                            var start = document.getElementById('map-draw-start')
                            if (start) start.classList.remove('is-on')
                        }
                        var clearArea = function () {
                            drawPoints = []
                            if (draftLine) { draftLine.setMap(null); draftLine = null }
                            draftDots.forEach(function (dot) { dot.setMap(null) })
                            draftDots = []
                            if (zonePolygon) { zonePolygon.setMap(null); zonePolygon = null }
                            setAreaStats(0, '0 km²', '0 km')
                        }
                        var finishArea = function () {
                            var panel = document.getElementById('map-draw')
                            if (drawPoints.length < 3) {
                                setCheck('polygon', {
                                    ok: false,
                                    message: panel.getAttribute('data-need'),
                                    request: mapReport.getAttribute('data-polygon-request'),
                                    response: pretty({ status: 'FAILED', points: drawPoints.length }),
                                })
                                return
                            }
                            stopAreaDraw()
                            if (draftLine) { draftLine.setMap(null); draftLine = null }
                            if (zonePolygon) zonePolygon.setMap(null)
                            zonePolygon = new google.maps.Polygon({
                                paths: drawPoints,
                                strokeColor: '#1a73e8',
                                strokeWeight: 2,
                                fillColor: '#1a73e8',
                                fillOpacity: 0.25,
                                map: liveMap,
                            })
                            measurePath(zonePolygon.getPath(), function (area, distance) {
                                var areaLabel = formatArea(area)
                                var distanceLabel = formatDistance(distance)
                                setAreaStats(drawPoints.length, areaLabel, distanceLabel)
                                var summary = (panel.getAttribute('data-result') || '').replace('__AREA__', areaLabel).replace('__DISTANCE__', distanceLabel)
                                var path = []
                                zonePolygon.getPath().forEach(function (point) { path.push([Number(point.lat().toFixed(5)), Number(point.lng().toFixed(5))]) })
                                setCheck('polygon', {
                                    ok: true,
                                    summary: summary,
                                    message: summary,
                                    request: mapReport.getAttribute('data-polygon-request'),
                                    response: pretty({ status: 'OK', area_m2: Math.round(area), distance_m: Math.round(distance), path: path }),
                                })
                                saveRecord()
                            })
                        }
                        var beginAreaDraw = function () {
                            markRunning('polygon')
                            ensureMap(function () {
                                clearArea()
                                document.getElementById('map-draw-start').classList.add('is-on')
                                liveMap.setOptions({ draggableCursor: 'crosshair', disableDoubleClickZoom: true })
                                if (drawClick) google.maps.event.removeListener(drawClick)
                                if (drawDouble) google.maps.event.removeListener(drawDouble)
                                drawClick = liveMap.addListener('click', function (event) {
                                    clickWait = window.setTimeout(function () {
                                        drawPoints.push(event.latLng)
                                        redrawDraft()
                                    }, 180)
                                })
                                drawDouble = liveMap.addListener('dblclick', function () {
                                    window.clearTimeout(clickWait)
                                    if (drawPoints.length) drawPoints.pop()
                                    finishArea()
                                })
                            })
                        }
                        var ensureMap = function (callback) {
                            if (liveMap) { callback(); return }
                            var key = mapKey.value.trim()
                            if (!key) return
                            var run = function () {
                                activeKey = key
                                if (liveMap) callback()
                                else paintMap(function () { callback() })
                            }
                            if (window.google && window.google.maps && window.google.maps.Map) { run(); return }
                            var queued = window.vendoraRestoreMap
                            window.vendoraRestoreMap = function () {
                                if (typeof queued === 'function') queued()
                                run()
                            }
                            window.gm_authFailure = function () {}
                            if (!document.getElementById('vendora-maps-js')) {
                                var script = document.createElement('script')
                                script.id = 'vendora-maps-js'
                                script.async = true
                                script.src = 'https://maps.googleapis.com/maps/api/js?v=weekly&key=' + encodeURIComponent(key) + '&callback=vendoraRestoreMap'
                                document.head.appendChild(script)
                            }
                        }
                        var markRunning = function (id) {
                            var row = document.getElementById('map-check-' + id)
                            if (!row) return
                            row.querySelector('.state').textContent = mapReport.getAttribute('data-running')
                            row.querySelector('.state').className = 'state is-running'
                            if (mapBanner) mapBanner.hidden = true
                            if (mapMark) mapMark.hidden = true
                        }
                        mapReport.querySelectorAll('.map-row-test').forEach(function (button) {
                            button.addEventListener('click', function () {
                                var id = button.getAttribute('data-check')
                                var key = mapKey.value.trim()
                                if (!key) return
                                if (id === 'polygon') {
                                    markRunning('polygon')
                                    beginAreaDraw()
                                    return
                                }
                                if (id === 'map') {
                                    markRunning('map')
                                    ensureMap(function () {
                                        var center = liveMap.getCenter()
                                        setCheck('map', {
                                            ok: true,
                                            message: mapReport.getAttribute('data-loaded'),
                                            request: mapRequest,
                                            response: pretty({ status: 'OK', center: center ? center.toUrlValue(5) : '', zoom: liveMap.getZoom() }),
                                        })
                                        saveRecord()
                                    })
                                    return
                                }
                                markRunning(id)
                                attempt += 1
                                probeSearches(key, attempt, id)
                            })
                        })
                        var drawStart = document.getElementById('map-draw-start')
                        if (drawStart) drawStart.addEventListener('click', beginAreaDraw)
                        var drawDone = document.getElementById('map-draw-done')
                        if (drawDone) drawDone.addEventListener('click', finishArea)
                        var drawClear = document.getElementById('map-draw-clear')
                        if (drawClear) drawClear.addEventListener('click', function () { stopAreaDraw(); clearArea() })
                        var savedRecord = document.getElementById('map-record')
                        if (savedRecord) showRecord(savedRecord.getAttribute('data-tested'), savedRecord.getAttribute('data-loaded'))
                        if (savedRecord && savedRecord.getAttribute('data-loaded') && mapKey.value.trim()) {
                            var restoreKey = mapKey.value.trim()
                            activeKey = restoreKey
                            window.vendoraRestoreMap = function () { paintMap() }
                            window.gm_authFailure = function () {}
                            var restoreScript = document.createElement('script')
                            restoreScript.id = 'vendora-maps-js'
                            restoreScript.async = true
                            restoreScript.src = 'https://maps.googleapis.com/maps/api/js?v=weekly&key=' + encodeURIComponent(restoreKey) + '&callback=vendoraRestoreMap'
                            document.head.appendChild(restoreScript)
                        }
                    }
                    }
                </script>
            @endif
    @endif
@endsection
