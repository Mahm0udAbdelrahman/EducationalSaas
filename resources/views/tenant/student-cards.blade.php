<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Student cards') }} — {{ $tenant->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 1rem; font-family: system-ui, "Segoe UI", Tahoma, sans-serif; background: #f3f4f6; color: #111827; }
        .toolbar { display: flex; gap: .5rem; align-items: center; margin-bottom: 1rem; }
        .toolbar button { padding: .5rem 1.25rem; font: inherit; border: 0; border-radius: .5rem; background: {{ $tenant->primary_color ?? '#059669' }}; color: #fff; cursor: pointer; }
        .cards { display: grid; grid-template-columns: repeat(auto-fill, 85.6mm); gap: 6mm; }
        .card { width: 85.6mm; height: 54mm; padding: 4mm; background: #fff; border: 1px solid #d1d5db; border-radius: 3mm; display: flex; gap: 3mm; break-inside: avoid; overflow: hidden; }
        .card .info { flex: 1; display: flex; flex-direction: column; justify-content: space-between; min-width: 0; }
        .card header { display: flex; align-items: center; gap: 2mm; font-size: 9pt; font-weight: 700; color: {{ $tenant->primary_color ?? '#059669' }}; }
        .card header img { height: 8mm; }
        .card .name { font-size: 12pt; font-weight: 700; line-height: 1.3; }
        .card .meta { font-size: 8.5pt; color: #4b5563; }
        .card .code { font-size: 14pt; font-weight: 700; letter-spacing: 1px; direction: ltr; text-align: right; }
        .card .qr { width: 30mm; height: 30mm; align-self: center; }
        @page { size: A4; margin: 10mm; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .card { border-color: #9ca3af; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">{{ __('Print') }}</button>
        <span>{{ trans_choice(':count card|:count cards', $cards->count()) }}</span>
    </div>

    <main class="cards">
        @foreach ($cards as ['student' => $student, 'qr' => $qr])
            <article class="card">
                <div class="info">
                    <header>
                        @if ($logoUrl = $tenant->logoUrl())
                            <img src="{{ $logoUrl }}" alt="">
                        @endif
                        <span>{{ $tenant->name }}</span>
                    </header>

                    <div>
                        <div class="name">{{ $student->name }}</div>
                        <div class="meta">{{ $student->profile->stage?->name }}</div>
                    </div>

                    <div class="code">{{ $student->profile->code }}</div>
                </div>

                <img class="qr" src="{{ $qr }}" alt="{{ $student->profile->code }}">
            </article>
        @endforeach
    </main>
</body>
</html>
