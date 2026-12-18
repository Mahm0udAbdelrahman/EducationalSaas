<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, "Segoe UI", Tahoma, sans-serif; background: #eef2ff; color: #111827; line-height: 1.5; }
        a { color: #4f46e5; }
        .card { max-width: 40rem; margin: 2rem auto; background: #fff; border-radius: 1rem; padding: 1.5rem 2rem; box-shadow: 0 10px 25px rgb(0 0 0 / .06); }
        h1 { margin-top: 0; font-size: 1.5rem; }
        fieldset { border: 0; padding: 0; margin: 0 0 1.25rem; }
        legend { font-weight: 700; margin-bottom: .5rem; color: #4338ca; }
        .grid { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); }
        label { display: block; font-weight: 600; margin-bottom: .3rem; font-size: .95rem; }
        input, select { width: 100%; padding: .6rem .75rem; font: inherit; border: 1px solid #d1d5db; border-radius: .5rem; }
        .address { display: flex; direction: ltr; }
        .address input { border-radius: .5rem 0 0 .5rem; }
        .address span { padding: .6rem .75rem; background: #f3f4f6; border: 1px solid #d1d5db; border-inline-start: 0; border-radius: 0 .5rem .5rem 0; white-space: nowrap; }
        .choices { display: grid; gap: .5rem; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); }
        .choices label { display: flex; gap: .5rem; align-items: flex-start; font-weight: 500; padding: .6rem .75rem; border: 1px solid #d1d5db; border-radius: .5rem; cursor: pointer; }
        .choices input { width: auto; margin-top: .3rem; }
        .muted { color: #6b7280; font-size: .875rem; }
        .error { color: #b91c1c; font-size: .875rem; margin-top: .25rem; }
        button, .button { display: inline-block; width: 100%; padding: .75rem; font: inherit; font-weight: 700; border: 0; border-radius: .5rem; background: #4f46e5; color: #fff; cursor: pointer; text-align: center; text-decoration: none; }
        .check { display: flex; gap: .5rem; align-items: center; font-weight: 500; }
        .check input { width: auto; }
    </style>
</head>
<body>
    <main class="card">
        @yield('content')
    </main>
</body>
</html>
