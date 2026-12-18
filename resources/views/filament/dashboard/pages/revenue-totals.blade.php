@props(['totals' => []])

<div style="display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));">
    @foreach ($totals as $label => $amount)
        <x-filament::section compact>
            <div style="opacity: 0.7; font-size: 0.875rem;">{{ $label }}</div>
            <div style="font-size: 1.5rem; font-weight: 700; margin-top: 0.25rem;">{{ Number::currency((float) $amount, 'EGP', app()->getLocale()) }}</div>
        </x-filament::section>
    @endforeach
</div>
