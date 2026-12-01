@extends('panels.layout')

@section('content')
    <x-ui.page-header :title="$title" :icon="$pageKey ?? null" />
    @if (session('status'))<p class="zone-note">{{ session('status') }}</p>@endif
    <form method="post" action="{{ route('admin.third-party.update') }}" class="card zone-fields">
        @csrf
        <input type="hidden" name="tab" value="{{ $configTab }}">
        <input type="hidden" name="return" value="{{ $pageKey }}">
        <h2>{{ $title }}</h2>
        <p class="zone-section-note">{{ $configIntro }}</p>
        @foreach ($configFields as [$name, $label, $type])
            <label for="config-{{ $name }}">{{ $label }}
                @if ($type === 'textarea')
                    <textarea id="config-{{ $name }}" name="{{ $name }}" rows="4">{{ old($name, $configSaved[$name] ?? '') }}</textarea>
                @else
                    <input id="config-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $configSaved[$name] ?? '') }}">
                @endif
            </label>
        @endforeach
        <div class="zone-actions">
            <button class="btn btn-primary" type="submit">Save</button>
        </div>
    </form>
@endsection
