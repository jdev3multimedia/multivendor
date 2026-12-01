@extends('panels.layout')

@section('content')
    <header class="page-header">
        <div class="list-title">
            {!! \App\Panels\NavIcons::render('default') !!}
            <h1>{{ __('login.title') }}</h1>
        </div>
    </header>
    <section class="card login-digits">
        <h2>{{ __('login.phone_digits') }}</h2>
        <p class="note">{{ __('login.phone_digits_help') }}</p>
        <table class="phone-rules">
            <thead>
                <tr>
                    <th>{{ __('login.country') }}</th>
                    <th>{{ __('login.code') }}</th>
                    <th>{{ __('login.digits') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach (\App\Panels\PhoneSettings::rules() as $country => $rule)
                    <tr>
                        <td>{{ __('profile.countries.'.$country) }}</td>
                        <td>+{{ $rule['code'] }}</td>
                        <td>{{ \App\Panels\PhoneSettings::lengthLabel($country) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
