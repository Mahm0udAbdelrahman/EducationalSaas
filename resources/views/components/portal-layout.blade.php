@props(['tenant', 'title' => null])

@php($primaryColor = $tenant->primary_color ?? '#059669')

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ $primaryColor }}">
    <title>{{ $title ? "{$title} — " : '' }}{{ $tenant->name }}</title>
    <style>
        :root { --primary: {{ $primaryColor }}; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, "Segoe UI", Tahoma, sans-serif; background: #f3f4f6; color: #111827; line-height: 1.5; }
        a { color: var(--primary); }
        .topbar { display: flex; align-items: center; gap: .75rem; padding: .75rem 1rem; background: #fff; border-bottom: 3px solid var(--primary); }
        .topbar img { height: 2.25rem; }
        .topbar .brand { font-weight: 700; font-size: 1.1rem; flex: 1; text-decoration: none; color: inherit; }
        .topbar form { margin: 0; }
        .container { max-width: 56rem; margin: 0 auto; padding: 1rem; }
        .card { background: #fff; border-radius: .75rem; padding: 1rem 1.25rem; margin-bottom: 1rem; box-shadow: 0 1px 2px rgb(0 0 0 / .05); }
        .card h2 { margin: 0 0 .75rem; font-size: 1.1rem; }
        .narrow { max-width: 24rem; margin: 3rem auto; }
        label { display: block; font-weight: 600; margin-bottom: .35rem; }
        input { width: 100%; padding: .7rem .8rem; font: inherit; font-size: 1.1rem; border: 1px solid #d1d5db; border-radius: .5rem; direction: ltr; text-align: center; letter-spacing: .1em; }
        button, .button { display: inline-block; padding: .65rem 1.25rem; font: inherit; font-weight: 600; border: 0; border-radius: .5rem; background: var(--primary); color: #fff; cursor: pointer; text-decoration: none; }
        button.block { width: 100%; margin-top: 1rem; }
        button.link { background: none; color: #4b5563; padding: .25rem .5rem; font-weight: 500; }
        .error { color: #b91c1c; margin-top: .5rem; font-size: .9rem; }
        .muted { color: #6b7280; font-size: .9rem; }
        table { width: 100%; border-collapse: collapse; font-size: .95rem; }
        th, td { padding: .5rem; border-bottom: 1px solid #e5e7eb; text-align: start; vertical-align: top; }
        thead th { color: #4b5563; font-weight: 500; background: #f9fafb; }
        .table-wrap { overflow-x: auto; }
        .badge { display: inline-block; padding: .1rem .55rem; border-radius: 999px; font-size: .8rem; font-weight: 600; background: #e5e7eb; }
        .badge.success { background: #d1fae5; color: #065f46; }
        .badge.warning { background: #fef3c7; color: #92400e; }
        .badge.danger { background: #fee2e2; color: #991b1b; }
        .report-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: .75rem; margin-bottom: 1rem; }
        .report-summary div { border: 1px solid #e5e7eb; border-radius: .5rem; padding: .75rem; text-align: center; }
        .report-summary span { display: block; color: #6b7280; font-size: .85rem; }
        .report-summary strong { font-size: 1.35rem; }
        .students { display: grid; gap: .75rem; }
        .students a { display: block; padding: 1rem; background: #fff; border-radius: .75rem; text-decoration: none; color: inherit; border-inline-start: 4px solid var(--primary); }
        .empty { color: #6b7280; }
    </style>
</head>
<body>
    <header class="topbar">
        @if ($logoUrl = $tenant->logoUrl())
            <img src="{{ $logoUrl }}" alt="">
        @endif
        <a class="brand" href="{{ route('tenant.portal.home') }}">{{ $tenant->name }}</a>
        @auth
            <form method="POST" action="{{ route('tenant.portal.logout') }}">
                @csrf
                <button type="submit" class="link">{{ __('Sign out') }}</button>
            </form>
        @endauth
    </header>

    <main class="container">
        {{ $slot }}
    </main>
</body>
</html>
