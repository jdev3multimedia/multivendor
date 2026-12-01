    @else
        @php
            $zonesPayload = [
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
