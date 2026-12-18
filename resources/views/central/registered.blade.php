@extends('central.layout')

@section('title', __('Your platform is ready'))

@section('content')
    <h1>{{ __('Your platform is ready') }} 🎉</h1>
    <p>{{ __(':name is set up with a free trial of :days days.', ['name' => $registered['name'], 'days' => $trialDays]) }}</p>
    <p>{{ __('Sign in with your mobile number and password to add your groups and students.') }}</p>
    <p><a class="button" href="{{ $registered['login_url'] }}">{{ __('Go to my dashboard') }}</a></p>
    <p class="muted">{{ __('Students and parents sign in at :url', ['url' => $registered['portal_url']]) }}</p>
@endsection
