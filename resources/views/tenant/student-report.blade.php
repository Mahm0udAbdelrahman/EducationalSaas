<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Student report') }} — {{ $report->student->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 1rem; font-family: system-ui, "Segoe UI", Tahoma, sans-serif; background: #f3f4f6; color: #111827; font-size: 11pt; }
        .toolbar { max-width: 210mm; margin: 0 auto 1rem; }
        .toolbar button { padding: .5rem 1.25rem; font: inherit; border: 0; border-radius: .5rem; background: {{ $tenant->primary_color ?? '#059669' }}; color: #fff; cursor: pointer; }
        .page { max-width: 210mm; margin: 0 auto; padding: 12mm; background: #fff; }
        header { display: flex; align-items: center; gap: 1rem; border-bottom: 2px solid {{ $tenant->primary_color ?? '#059669' }}; padding-bottom: 4mm; margin-bottom: 5mm; }
        header img { height: 16mm; }
        header h1 { margin: 0; font-size: 16pt; }
        dl { display: grid; grid-template-columns: repeat(4, auto 1fr); gap: 2mm 4mm; margin: 0 0 5mm; }
        dt { color: #4b5563; }
        dd { margin: 0; font-weight: 600; }
        .report-summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4mm; margin-bottom: 5mm; }
        .report-summary div { border: 1px solid #e5e7eb; border-radius: 2mm; padding: 3mm; text-align: center; }
        .report-summary span { display: block; color: #4b5563; font-size: 9pt; }
        .report-summary strong { font-size: 16pt; }
        h2 { font-size: 13pt; margin: 6mm 0 2mm; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1.5mm 2mm; border-bottom: 1px solid #e5e7eb; text-align: start; }
        thead th { background: #f9fafb; color: #4b5563; font-weight: 500; }
        .empty { color: #6b7280; }
        @page { size: A4; margin: 0; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">{{ __('Print') }}</button>
    </div>

    <article class="page">
        <header>
            @if ($logoUrl = $tenant->logoUrl())
                <img src="{{ $logoUrl }}" alt="">
            @endif
            <div>
                <h1>{{ $tenant->name }}</h1>
                <div>{{ __('Student report') }}: {{ $report->from->translatedFormat('j F Y') }} – {{ $report->until->translatedFormat('j F Y') }}</div>
            </div>
        </header>

        <dl>
            <dt>{{ __('Student') }}</dt>
            <dd>{{ $report->student->name }}</dd>
            <dt>{{ __('Code') }}</dt>
            <dd>{{ $report->student->profile?->code ?? '—' }}</dd>
            <dt>{{ __('Stage') }}</dt>
            <dd>{{ $report->student->profile?->stage?->name ?? '—' }}</dd>
            <dt>{{ __('School') }}</dt>
            <dd>{{ $report->student->profile?->school ?? '—' }}</dd>
        </dl>

        @include('tenant.partials.student-report', ['report' => $report])
    </article>
</body>
</html>
