@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Language setup" icon="language-setup" />
    <section class="card module-list">
        <div class="module-bar"><strong>Countries</strong></div>
        <table class="module-table">
            <thead><tr><th>Code</th><th>Country</th><th>Phone</th><th>Currency</th></tr></thead>
            <tbody>
                @foreach ($countries as $country)
                    <tr>
                        <td>{{ $country->iso2 }}</td>
                        <td>{{ $country->name }}</td>
                        <td>+{{ $country->phone_code }}</td>
                        <td>{{ $country->currency_code }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
    <section class="card module-list">
        <div class="module-bar"><strong>Currencies</strong></div>
        <table class="module-table">
            <thead><tr><th>Code</th><th>Name</th><th>Symbol</th><th>Minor units</th></tr></thead>
            <tbody>
                @foreach ($currencies as $currency)
                    <tr>
                        <td>{{ $currency->code }}</td>
                        <td>{{ $currency->name }}</td>
                        <td>{{ $currency->symbol }}</td>
                        <td>{{ $currency->minor_units }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
    <section class="card module-list">
        <div class="module-bar"><strong>Languages</strong></div>
        <table class="module-table">
            <thead><tr><th>Code</th><th>Language</th><th>Native</th><th>Direction</th><th>Default</th></tr></thead>
            <tbody>
                @foreach ($languages as $language)
                    <tr>
                        <td>{{ $language->code }}</td>
                        <td>{{ $language->name }}</td>
                        <td>{{ $language->native_name }}</td>
                        <td>{{ strtoupper($language->direction) }}</td>
                        <td>{{ $language->is_default ? 'Yes' : 'No' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
