<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ __('Recharge codes') }} — {{ $tenant->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 1rem; font-family: system-ui, "Segoe UI", Tahoma, sans-serif; background: #f3f4f6; }
        .toolbar { margin-bottom: 1rem; }
        .toolbar button { padding: .5rem 1.25rem; font: inherit; border: 0; border-radius: .5rem; background: {{ $tenant->primary_color ?? '#059669' }}; color: #fff; cursor: pointer; }
        .sheet { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4mm; max-width: 200mm; margin: 0 auto; }
        .card { background: #fff; border: 1px dashed #9ca3af; border-radius: 3mm; padding: 4mm; text-align: center; break-inside: avoid; }
        .card h2 { margin: 0; font-size: 11pt; }
        .amount { font-size: 16pt; font-weight: 700; color: {{ $tenant->primary_color ?? '#059669' }}; margin: 2mm 0; }
        .code { font-family: ui-monospace, Consolas, monospace; font-size: 12pt; letter-spacing: .05em; direction: ltr; background: #f3f4f6; padding: 1.5mm; border-radius: 1.5mm; }
        .hint { font-size: 7.5pt; color: #4b5563; margin-top: 2mm; }
        @page { size: A4; margin: 8mm; }
        @media print { body { background: #fff; padding: 0; } .toolbar { display: none; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">{{ __('Print') }}</button></div>

    <div class="sheet">
        @forelse ($codes as $code)
            <div class="card">
                <h2>{{ $tenant->name }}</h2>
                <div class="amount">{{ (float) $code->amount }} {{ __('EGP') }}</div>
                <div class="code">{{ $code->formattedCode() }}</div>
                <div class="hint">{{ __('Recharge your wallet at :url', ['url' => $portalUrl]) }}@if ($code->expires_at) — {{ __('Valid until :date', ['date' => $code->expires_at->translatedFormat('j M Y')]) }}@endif</div>
            </div>
        @empty
            <p>{{ __('No unused codes.') }}</p>
        @endforelse
    </div>
</body>
</html>
