<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Receipt') }} #{{ $payment->receipt_number }} — {{ $tenant->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 1rem; font-family: system-ui, "Segoe UI", Tahoma, sans-serif; background: #f3f4f6; color: #111827; font-size: 10pt; }
        .toolbar { display: flex; gap: .5rem; margin: 0 auto 1rem; width: 80mm; }
        .toolbar button { padding: .5rem 1.25rem; font: inherit; border: 0; border-radius: .5rem; background: {{ $tenant->primary_color ?? '#059669' }}; color: #fff; cursor: pointer; }
        .receipt { width: 80mm; margin: 0 auto; padding: 5mm; background: #fff; }
        header { text-align: center; border-bottom: 1px dashed #9ca3af; padding-bottom: 3mm; margin-bottom: 3mm; }
        header img { height: 12mm; }
        header h1 { margin: 1mm 0; font-size: 13pt; }
        .void { margin: 2mm 0; padding: 2mm; text-align: center; font-weight: 700; color: #b91c1c; border: 2px solid #b91c1c; }
        dl { display: grid; grid-template-columns: auto 1fr; gap: 1mm 3mm; margin: 0 0 3mm; }
        dt { color: #4b5563; }
        dd { margin: 0; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 3mm; }
        th, td { padding: 1mm 0; text-align: start; }
        td:last-child, th:last-child { text-align: end; white-space: nowrap; }
        thead th { border-bottom: 1px solid #d1d5db; color: #4b5563; font-weight: 500; }
        tfoot td { border-top: 1px dashed #9ca3af; font-weight: 700; font-size: 12pt; padding-top: 2mm; }
        footer { text-align: center; color: #4b5563; border-top: 1px dashed #9ca3af; padding-top: 3mm; font-size: 9pt; }
        @page { size: 80mm auto; margin: 0; }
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

    <article class="receipt">
        <header>
            @if ($logoUrl = $tenant->logoUrl())
                <img src="{{ $logoUrl }}" alt="">
            @endif
            <h1>{{ $tenant->name }}</h1>
            <div>{{ __('Receipt') }} #{{ $payment->receipt_number }}</div>
        </header>

        @if ($payment->isVoided())
            <div class="void">{{ __('Voided') }} — {{ $payment->void_reason }}</div>
        @endif

        <dl>
            <dt>{{ __('Date') }}</dt>
            <dd>{{ $payment->paid_at->translatedFormat('j F Y — g:i A') }}</dd>
            <dt>{{ __('Student') }}</dt>
            <dd>{{ $payment->student->name }}</dd>
            <dt>{{ __('Code') }}</dt>
            <dd>{{ $payment->student->profile?->code }}</dd>
            <dt>{{ __('Payment method') }}</dt>
            <dd>{{ $payment->method->getLabel() }}</dd>
        </dl>

        <table>
            <thead>
                <tr>
                    <th>{{ __('Description') }}</th>
                    <th>{{ __('Amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payment->allocations as $allocation)
                    <tr>
                        <td>{{ $allocation->charge->description }}</td>
                        <td>{{ $allocation->amount }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>{{ __('Total') }}</td>
                    <td>{{ $payment->amount }} {{ __('EGP') }}</td>
                </tr>
            </tfoot>
        </table>

        <dl>
            <dt>{{ __('Balance due') }}</dt>
            <dd>{{ $balance }} {{ __('EGP') }}</dd>
            @if ($payment->notes)
                <dt>{{ __('Notes') }}</dt>
                <dd>{{ $payment->notes }}</dd>
            @endif
        </dl>

        <footer>
            {{ __('Received by :name', ['name' => $payment->receivedBy?->name]) }}
        </footer>
    </article>
</body>
</html>
