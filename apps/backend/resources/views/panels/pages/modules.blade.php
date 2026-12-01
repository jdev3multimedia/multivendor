@extends('panels.layout')

@section('content')
    @php
        $moduleTypeCatalog = \App\Domain\Modules\Models\ModuleType::query()->orderBy('sort_order')->orderBy('id')->get();
        $moduleTypes = $moduleTypeCatalog->pluck('name', 'key')->all();
        $moduleCopy = $moduleTypeCatalog->pluck('description', 'key')->all();
        $defaultType = (string) ($moduleTypeCatalog->first()->key ?? '');
        $enabledCount = $moduleStats['enabled'] ?? 0;
        $editing = $moduleForm ?? null;
        $isNew = $editing && ! $editing->exists;
        $storedType = (string) ($editing->type ?? '');
        $storedKey = (string) ($editing->key ?? '');
        $selectedType = old('type', array_key_exists($storedType, $moduleTypes) ? $storedType : (array_key_exists($storedKey, $moduleTypes) ? $storedKey : $defaultType));
        $payload = [
            'csrf' => csrf_token(),
            'mode' => $editing ? 'form' : 'list',
            'listHref' => route('admin.page', 'modules'),
            'addHref' => auth()->user()->is_platform_admin ? route('admin.page', ['page' => 'modules', 'edit' => 'new']) : null,
            'toggleUrl' => route('admin.modules.toggle'),
            'filter' => $moduleFilter ?? 'all',
            'query' => (string) request('q', ''),
            'error' => $errors->any() ? $errors->first() : null,
            'stats' => [
                'total' => $moduleStats['total'] ?? 0,
                'enabled' => $enabledCount,
                'disabled' => ($moduleStats['total'] ?? 0) - $enabledCount,
                'stores' => $moduleStats['stores'] ?? 0,
            ],
            'modules' => ($editing ? collect() : $modules)->map(function ($module) use ($enabled, $moduleTypes, $moduleCopy, $moduleStores, $moduleStoreNames, $moduleZones) {
                $on = (bool) ($enabled[$module->id] ?? false);
                $typeKey = array_key_exists($module->type, $moduleTypes) ? $module->type : $module->key;

                return [
                    'id' => (string) $module->id,
                    'name' => $module->name,
                    'description' => $module->description ?: ($moduleCopy[$module->key] ?? ''),
                    'status' => $on ? 'enabled' : 'disabled',
                    'statusLabel' => $on ? 'Enabled' : 'Disabled',
                    'type' => $moduleTypes[$typeKey] ?? ($module->type ?: 'Module'),
                    'stores' => (int) ($moduleStores[$module->id] ?? 0),
                    'storeList' => $moduleStoreNames[$module->id] ?? [],
                    'visible' => $on,
                    'blocked' => (bool) $module->compliance_blocked,
                    'icon' => $module->icon_path ? asset('storage/'.$module->icon_path) : null,
                    'editHref' => route('admin.page', ['page' => 'modules', 'edit' => $module->id]),
                    'editLabel' => 'Edit',
                    'zonesUrl' => route('admin.modules.zones', $module),
                    'zoneIds' => array_map('strval', $moduleZones[$module->id] ?? []),
                ];
            })->values(),
            'zones' => ($zoneChoices ?? collect())->map(fn ($zone) => ['id' => (string) $zone->id, 'name' => $zone->name])->values(),
            'form' => $editing ? [
                'title' => $isNew ? 'Add Module' : 'Edit Module',
                'visible' => old('visible') !== null ? filter_var(old('visible'), FILTER_VALIDATE_BOOLEAN) : ($isNew ? true : (bool) ($moduleEnabled ?? false)),
                'isNew' => $isNew,
                'action' => $isNew ? route('admin.business-modules.store') : route('admin.modules.update', $editing),
                'cancelHref' => route('admin.page', 'modules'),
                'note' => $isNew ? "Attention! Don't forget to click the Add module button to save the new module." : null,
                'name' => (string) old('name', $editing->name ?? ''),
                'description' => (string) old('description', $editing->description ?? ''),
                'type' => $selectedType,
                'types' => $moduleTypeCatalog->map(fn ($type) => [
                    'value' => $type->key,
                    'label' => $type->name,
                    'description' => $type->description,
                    'icon' => $type->icon,
                    'blocked' => (bool) $type->compliance_blocked,
                ])->values(),
                'icon' => $editing->icon_path ? asset('storage/'.$editing->icon_path) : null,
                'thumbnail' => $editing->thumbnail_path ? asset('storage/'.$editing->thumbnail_path) : null,
                'submit' => $isNew ? 'Add module' : 'Save changes',
            ] : null,
        ];
    @endphp
    <div id="modules-app"></div>
    <script type="application/json" id="modules-payload">@json($payload)</script>
@endsection
