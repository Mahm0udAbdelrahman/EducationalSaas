@props(['checkIns' => []])

@if (filled($checkIns))
    <div style="display: grid; gap: 0.5rem;">
        @foreach ($checkIns as $checkIn)
            <x-filament::section compact>
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        <x-filament::badge :color="$checkIn['color']" size="lg">
                            {{ $checkIn['message'] }}
                        </x-filament::badge>

                        @if ($checkIn['warning'] ?? null)
                            <x-filament::badge color="danger" size="lg" icon="heroicon-o-banknotes">
                                {{ $checkIn['warning'] }}
                            </x-filament::badge>
                        @endif

                        @if ($checkIn['name'])
                            <strong style="font-size: {{ $loop->first ? '1.125rem' : '1rem' }};">{{ $checkIn['name'] }}</strong>
                            <span style="opacity: 0.6;">#{{ $checkIn['code'] }}</span>
                        @endif
                    </div>

                    <span style="opacity: 0.6;">{{ $checkIn['time'] }}</span>
                </div>
            </x-filament::section>
        @endforeach
    </div>
@endif
