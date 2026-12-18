<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant->name }}</title>
</head>
<body>
    @if ($logoUrl = $tenant->logoUrl())
        <img src="{{ $logoUrl }}" alt="{{ $tenant->name }}" height="80">
    @endif
    <h1>{{ $tenant->name }}</h1>
    <p>{{ $tenant->type->getLabel() }}</p>
    <p>
        <a href="{{ route('tenant.portal.login') }}">{{ __('Students and parents portal') }}</a>
        ·
        <a href="{{ route('filament.dashboard.auth.login') }}">{{ __('Staff sign in') }}</a>
    </p>
</body>
</html>
