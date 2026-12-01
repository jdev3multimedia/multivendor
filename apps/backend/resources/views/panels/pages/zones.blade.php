@extends('panels.layout')

@section('content')
    @php
        $formatArea = function ($meters) {
            if ($meters === null || $meters === '') {
                return '—';
            }
            $meters = (float) $meters;
            if ($meters >= 1000000) {
                return number_format($meters / 1000000, 2).' km²';
            }

            return number_format($meters, 0).' m²';
        };
        $zoneForm = $zoneForm ?? null;
        $zoneList = $zoneList ?? collect();
        $formatKm = function ($meters) {
            return number_format(((float) ($meters ?: 0)) / 1000000, 2).' km²';
        };
        $zoneStats = $zoneStats ?? [];
        $zoneActions = [
            'refresh' => route('admin.page', 'zones'),
            'add' => route('admin.page', ['page' => 'zones', 'edit' => 'new']),
        ];
        $zoneMetricItems = [
            'items' => [
                ['label' => 'Total Zones', 'value' => (string) ($zoneStats['total'] ?? 0)],
                ['label' => 'Active Zones', 'value' => (string) ($zoneStats['active'] ?? 0)],
                ['label' => 'Inactive Zones', 'value' => (string) ($zoneStats['inactive'] ?? 0)],
                ['label' => 'Total Coverage', 'value' => $formatKm($zoneStats['area'] ?? 0)],
            ],
        ];
        $mapZones = $zoneList->map(function ($zone) use ($formatKm) {
            return [
                'id' => $zone->id,
                'name' => $zone->name,
                'description' => $zone->description ?: ($zone->display_name ?: ''),
                'status' => $zone->status === 'active' ? 'Active' : 'Inactive',
                'color' => $zone->color ?: \App\Domain\Zones\Models\Zone::COLORS[1],
                'area' => $formatKm($zone->area_m2),
                'created' => $zone->created_at?->format('M j, Y, g:i A') ?? '',
                'path' => $zone->geometry ?: [],
            ];
        })->values();
    @endphp

    @if ($zoneForm)
        @php
            $zoneEditor = [
                'mode' => 'form',
                'csrf' => csrf_token(),
                'addHref' => route('admin.page', ['page' => 'zones', 'edit' => 'new']),
                'mapHref' => route('admin.page', ['page' => 'third-party', 'tab' => 'map']),
                'mapKey' => (string) ($mapKey ?? ''),
                'error' => $errors->any() ? $errors->first() : null,
                'stats' => ['total' => 0, 'active' => 0, 'inactive' => 0, 'coverage' => '0.00 km²', 'coverageLabel' => 'Total Coverage'],
                'zones' => [],
                'form' => [
                    'title' => $zoneForm->exists ? 'Edit zone' : 'Add zone',
                    'action' => $zoneForm->exists ? route('admin.zones.update', $zoneForm) : route('admin.zones.store'),
                    'cancelHref' => route('admin.page', 'zones'),
                    'csrf' => csrf_token(),
                    'name' => (string) old('name', $zoneForm->name ?? ''),
                    'description' => (string) old('description', $zoneForm->description ?? ''),
                    'active' => old('status', $zoneForm->status ?: 'active') === 'active',
                    'color' => old('color', $zoneForm->color ?: \App\Domain\Zones\Models\Zone::COLORS[1]),
                    'colors' => \App\Domain\Zones\Models\Zone::COLORS,
                    'path' => old('path', $zoneForm->geometry ?: []),
                    'area' => (string) old('area_m2', $zoneForm->area_m2 ?? ''),
                    'distance' => (string) old('distance_m', $zoneForm->distance_m ?? ''),
                    'mapKey' => (string) ($mapKey ?? ''),
                    'mapHref' => route('admin.page', ['page' => 'third-party', 'tab' => 'map']),
                    'autocomplete' => route('admin.third-party.map-autocomplete'),
                    'place' => route('admin.third-party.map-place'),
                    'error' => $errors->any() ? $errors->first() : null,
                    'others' => $zoneList->filter(fn ($zone) => ! $zoneForm->exists || (int) $zone->id !== (int) $zoneForm->id)->map(fn ($zone) => [
                        'name' => $zone->name,
                        'color' => $zone->color ?: '#2458b5',
                        'status' => $zone->status === 'active' ? 'active' : 'inactive',
                        'path' => $zone->geometry ?: [],
                    ])->values(),
                ],
            ];
        @endphp
        <div id="zones-app"></div>
        <script type="application/json" id="zones-payload">@json($zoneEditor)</script>
                <script>
            window.vendoraBootZoneEditor = function () {
                var stage = document.getElementById('zone-map-stage')
                if (!stage || stage.getAttribute('data-booted') === '1') return
                stage.setAttribute('data-booted', '1')
                var form = document.getElementById('zone-form')
                var pathBox = document.getElementById('zone-path')
                var note = document.getElementById('zone-draw-note')
                var submit = document.getElementById('zone-submit')
                var search = document.getElementById('zone-search')
                var suggest = document.getElementById('zone-suggest')
                var description = document.getElementById('zone-description')
                var descriptionCount = document.getElementById('zone-description-count')
                document.querySelectorAll('[data-tool]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        var target = document.getElementById('zone-' + button.getAttribute('data-tool'))
                        if (target) target.click()
                    })
                })
                var key = stage.getAttribute('data-key') || ''
                var color = stage.getAttribute('data-color') || '#2458b5'
                var map = null
                var shape = null
                var points = []
                var markers = []
                var mode = 'draw'
                var suggestTimer = null
                var suggestToken = 0
                var saved = []
                try { saved = JSON.parse(stage.getAttribute('data-path') || '[]') } catch (error) { saved = [] }
                document.querySelectorAll('input[name="color"]').forEach(function (input) {
                    input.addEventListener('change', function () {
                        color = input.value
                        render()
                    })
                })
                window.addEventListener('vendora-zone-color', function (event) {
                    if (typeof event.detail !== 'string' || !event.detail) return
                    color = event.detail
                    render()
                })
                var countDescription = function () {
                    descriptionCount.textContent = description.value.length + ' / 200'
                }
                description.addEventListener('input', countDescription)
                countDescription()
                var formatArea = function (meters) {
                    if (meters >= 1000000) return (meters / 1000000).toFixed(2) + ' km²'
                    return Math.round(meters).toLocaleString() + ' m²'
                }
                var boundsLabel = function () {
                    if (!points.length) return '—'
                    var north = -90, south = 90, east = -180, west = 180
                    points.forEach(function (point) {
                        north = Math.max(north, point.lat())
                        south = Math.min(south, point.lat())
                        east = Math.max(east, point.lng())
                        west = Math.min(west, point.lng())
                    })
                    return south.toFixed(3) + ', ' + west.toFixed(3) + ' – ' + north.toFixed(3) + ', ' + east.toFixed(3)
                }
                var writePath = function (area, distance) {
                    pathBox.querySelectorAll('[data-point]').forEach(function (node) { node.remove() })
                    points.forEach(function (point, index) {
                        ;['lat', 'lng'].forEach(function (axis) {
                            var input = document.createElement('input')
                            input.type = 'hidden'
                            input.name = 'path[' + index + '][' + axis + ']'
                            input.value = Number(axis === 'lat' ? point.lat() : point.lng()).toFixed(6)
                            input.setAttribute('data-point', '1')
                            pathBox.appendChild(input)
                        })
                    })
                    document.getElementById('zone-area-value').value = area ? String(Math.round(area * 100) / 100) : ''
                    document.getElementById('zone-distance-value').value = distance ? String(Math.round(distance * 100) / 100) : ''
                    var ready = points.length >= 3
                    if (submit) {
                        submit.disabled = !ready
                        submit.setAttribute('aria-disabled', ready ? 'false' : 'true')
                    }
                    window.dispatchEvent(new CustomEvent('vendora-zone-points', { detail: points.length }))
                }
                var paintStats = function (area) {
                    document.getElementById('zone-points').textContent = String(points.length)
                    document.getElementById('zone-area').textContent = points.length >= 3 ? formatArea(area || 0) : '0 km²'
                    document.getElementById('zone-bounds').textContent = boundsLabel()
                }
                var measure = function (done) {
                    if (!window.google || !google.maps.importLibrary || points.length < 3) {
                        done(0, 0)
                        return
                    }
                    google.maps.importLibrary('geometry').then(function (lib) {
                        done(lib.spherical.computeArea(points), lib.spherical.computeLength(points))
                    }).catch(function () { done(0, 0) })
                }
                var render = function () {
                    if (!map) return
                    if (shape) shape.setMap(null)
                    shape = points.length >= 3
                        ? new google.maps.Polygon({ paths: points, strokeColor: color, strokeWeight: 2, fillColor: color, fillOpacity: 0.2, map: map })
                        : new google.maps.Polyline({ path: points, strokeColor: color, strokeWeight: 2, map: map })
                    markers.forEach(function (marker) { marker.setMap(null) })
                    markers = points.map(function (point, index) {
                        var marker = new google.maps.Marker({
                            position: point,
                            map: map,
                            draggable: mode === 'edit',
                            icon: { path: google.maps.SymbolPath.CIRCLE, scale: 6, fillColor: color, fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2 },
                        })
                        marker.addListener('drag', function () {
                            points[index] = marker.getPosition()
                            shape.setPath(points)
                            paintStats(0)
                        })
                        marker.addListener('dragend', function () {
                            points[index] = marker.getPosition()
                            measure(function (area, distance) {
                                paintStats(area)
                                writePath(area, distance)
                            })
                        })
                        return marker
                    })
                    measure(function (area, distance) {
                        paintStats(area)
                        writePath(area, distance)
                    })
                }
                var setMode = function (next) {
                    mode = next
                    ;['zone-draw', 'zone-edit', 'zone-add'].forEach(function (id) {
                        document.getElementById(id).classList.toggle('is-on', id === 'zone-' + (next === 'draw' ? 'draw' : next === 'edit' ? 'edit' : 'add'))
                    })
                    if (map) map.setOptions({ draggableCursor: next === 'edit' ? null : 'crosshair', disableDoubleClickZoom: next !== 'edit' })
                    markers.forEach(function (marker) { marker.setDraggable(next === 'edit') })
                    note.textContent = next === 'edit' ? 'Drag a point to move it.' : 'Click the map to add points.'
                    document.querySelectorAll('.zone-map-side [data-tool]').forEach(function (button) {
                        var tool = button.getAttribute('data-tool')
                        button.classList.toggle('is-on', tool === 'draw' ? next !== 'edit' : tool === next)
                    })
                }
                var showOthers = false
                var paintOthers = function () {}
                window.vendoraToggleOtherZones = function (show) {
                    showOthers = !!show
                    paintOthers()
                }
                var boot = function () {
                    map = new google.maps.Map(document.getElementById('zone-map'), {
                        center: { lat: 28.6139, lng: 77.209 },
                        zoom: 11,
                        mapTypeControl: false,
                        streetViewControl: false,
                        fullscreenControl: false,
                        colorScheme: window.vendoraMapColorScheme(),
                    })
                    window.vendoraTrackMap(map)
                    map.addListener('click', function (event) {
                        if (mode === 'edit') return
                        points.push(event.latLng)
                        render()
                    })
                    var existing = []
                    try { existing = JSON.parse(document.getElementById('zone-existing-data').textContent || '[]') } catch (error) { existing = [] }
                    var covered = new google.maps.LatLngBounds()
                    var hasExisting = false
                    var otherShapes = []
                    paintOthers = function () {
                        otherShapes.forEach(function (shape) { shape.setMap(null) })
                        otherShapes = []
                        if (!showOthers) return
                        existing.forEach(function (zone) {
                            if (!Array.isArray(zone.path) || zone.path.length < 3) return
                            var path = zone.path.map(function (point) { return { lat: Number(point.lat), lng: Number(point.lng) } })
                            path.forEach(function (point) { covered.extend(point) })
                            hasExisting = true
                            otherShapes.push(new google.maps.Polygon({
                                paths: path,
                                strokeColor: zone.color,
                                strokeWeight: 2,
                                fillColor: zone.color,
                                fillOpacity: zone.status === 'inactive' ? 0.12 : 0.2,
                                clickable: false,
                                map: map,
                            }))
                            var lat = 0
                            var lng = 0
                            path.forEach(function (point) { lat += point.lat; lng += point.lng })
                            otherShapes.push(new google.maps.Marker({
                                position: { lat: lat / path.length, lng: lng / path.length },
                                map: map,
                                clickable: false,
                                icon: { path: google.maps.SymbolPath.CIRCLE, scale: 0 },
                                label: { text: zone.name, color: '#202223', fontSize: '13px', fontWeight: '650' },
                            }))
                        })
                        if (showOthers && hasExisting && points.length < 3) map.fitBounds(covered)
                    }
                    if (Array.isArray(saved) && saved.length) {
                        points = saved.map(function (point) { return new google.maps.LatLng(Number(point.lat), Number(point.lng)) })
                        setMode('edit')
                        render()
                        var bounds = new google.maps.LatLngBounds()
                        points.forEach(function (point) { bounds.extend(point) })
                        map.fitBounds(bounds)
                    }
                    paintOthers()
                }
                var ensureMap = function () {
                    if (!key || map) return
                    var run = function () { boot() }
                    if (window.google && window.google.maps && window.google.maps.Map) { run(); return }
                    window.vendoraZoneMap = function () { run() }
                    window.gm_authFailure = function () { note.textContent = 'The map key was rejected. Check Map APIs.' }
                    if (!document.getElementById('vendora-zone-maps')) {
                        var script = document.createElement('script')
                        script.id = 'vendora-zone-maps'
                        script.src = 'https://maps.googleapis.com/maps/api/js?v=weekly&key=' + encodeURIComponent(key) + '&callback=vendoraZoneMap'
                        script.async = true
                        document.head.appendChild(script)
                    }
                }
                document.getElementById('zone-draw').addEventListener('click', function () {
                    points = []
                    setMode('draw')
                    render()
                })
                document.getElementById('zone-edit').addEventListener('click', function () { setMode('edit') })
                document.getElementById('zone-add').addEventListener('click', function () { setMode('add') })
                document.getElementById('zone-remove').addEventListener('click', function () {
                    if (!points.length) return
                    points.pop()
                    render()
                })
                document.getElementById('zone-clear').addEventListener('click', function () {
                    points = []
                    setMode('draw')
                    render()
                })
                document.querySelectorAll('#zones-app .map-type [data-type]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        if (!map) return
                        map.setMapTypeId(button.getAttribute('data-type'))
                        document.querySelectorAll('#zones-app .map-type [data-type]').forEach(function (item) { item.classList.toggle('is-on', item === button) })
                    })
                })
                form.addEventListener('submit', function (event) {
                    if (points.length < 3) {
                        event.preventDefault()
                        note.textContent = 'Add at least 3 points.'
                    }
                })
                var hideSuggest = function () { suggest.hidden = true; suggest.innerHTML = '' }
                if (search && key) {
                    search.addEventListener('input', function () {
                        var query = search.value.trim()
                        window.clearTimeout(suggestTimer)
                        if (query.length < 2) { hideSuggest(); return }
                        suggestTimer = window.setTimeout(function () {
                            var current = ++suggestToken
                            suggest.hidden = false
                            suggest.innerHTML = '<div class="loading"><span class="spin"></span>Searching…</div>'
                            var token = form.querySelector('input[name=_token]')
                            fetch(stage.getAttribute('data-autocomplete'), {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.value : '' },
                                body: JSON.stringify({ map_key: key, input: query }),
                            }).then(function (response) { return response.json() }).then(function (body) {
                                if (current !== suggestToken) return
                                var items = (body && body.suggestions) || []
                                suggest.innerHTML = ''
                                if (!items.length) { suggest.hidden = true; return }
                                items.forEach(function (item) {
                                    var button = document.createElement('button')
                                    button.type = 'button'
                                    button.textContent = item.label
                                    button.addEventListener('click', function () {
                                        search.value = item.label
                                        hideSuggest()
                                        fetch(stage.getAttribute('data-place'), {
                                            method: 'POST',
                                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.value : '' },
                                            body: JSON.stringify({ map_key: key, place_id: item.place_id }),
                                        }).then(function (response) { return response.json() }).then(function (place) {
                                            if (!map || place.lat === undefined) return
                                            map.setCenter({ lat: Number(place.lat), lng: Number(place.lng) })
                                            map.setZoom(14)
                                        }).catch(function () {})
                                    })
                                    suggest.appendChild(button)
                                })
                            }).catch(function () { if (current === suggestToken) hideSuggest() })
                        }, 400)
                    })
                }
                if (key) ensureMap()
            }
        </script>
    @else
        @php
            $zonesPayload = [
                'mode' => 'list',
                'csrf' => csrf_token(),
                'addHref' => route('admin.page', ['page' => 'zones', 'edit' => 'new']),
                'mapHref' => route('admin.page', ['page' => 'third-party', 'tab' => 'map']),
                'mapKey' => (string) ($mapKey ?? ''),
                'error' => $errors->any() ? $errors->first() : null,
                'stats' => [
                    'total' => (int) ($zoneStats['total'] ?? 0),
                    'active' => (int) ($zoneStats['active'] ?? 0),
                    'inactive' => (int) ($zoneStats['inactive'] ?? 0),
                    'coverage' => $formatKm($zoneStats['area'] ?? 0),
                    'coverageLabel' => 'Total Coverage',
                ],
                'zones' => $zoneList->map(function ($zone) use ($formatKm) {
                    return [
                        'id' => (string) $zone->id,
                        'name' => $zone->name,
                        'description' => $zone->description ?: ($zone->display_name ?: ''),
                        'status' => $zone->status === 'active' ? 'active' : 'inactive',
                        'statusLabel' => $zone->status === 'active' ? 'Active' : 'Inactive',
                        'color' => $zone->color ?: \App\Domain\Zones\Models\Zone::COLORS[1],
                        'area' => $formatKm($zone->area_m2),
                        'created' => $zone->created_at?->format('M j, Y, g:i A') ?? '',
                        'path' => $zone->geometry ?: [],
                        'isDefault' => (bool) $zone->is_default,
                        'editHref' => route('admin.page', ['page' => 'zones', 'edit' => $zone->id]),
                        'statusUrl' => route('admin.zones.status', $zone),
                        'defaultUrl' => route('admin.zones.default', $zone),
                        'deleteUrl' => route('admin.zones.delete', $zone),
                    ];
                })->values(),
            ];
        @endphp
        <div id="zones-app"></div>
        <script type="application/json" id="zones-payload">@json($zonesPayload)</script>
    @endif
@endsection
