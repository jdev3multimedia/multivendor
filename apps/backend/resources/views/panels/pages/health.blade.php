@extends('panels.layout')
@section('content')
    <x-ui.page-header title="System health" icon="health" />
    <section class="card">
        <h2>Database</h2>
        <p class="zone-section-note">{{ $database === 'ok' ? 'The database is reachable.' : 'The database is not reachable.' }}</p>
        <p>Backups are encrypted MySQL dumps with point-in-time recovery. This screen shows the app can reach the database. A restore drill is still an operations task, not a button.</p>
    </section>
@endsection
