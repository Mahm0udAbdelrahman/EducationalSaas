@props(['groupAttendance', 'absentees', 'collection', 'debtors'])

@php
    $money = fn ($amount): string => Number::currency((float) (string) $amount, 'EGP', app()->getLocale());
    $cell = 'padding: .5rem .75rem; border-bottom: 1px solid rgb(229 231 235 / .6); text-align: start;';
    $head = $cell.' opacity: .7; font-weight: 500;';
    $highestMonth = max(1, ...$collection->map(fn (array $line): float => max($line['billed']->toFloat(), $line['collected']->toFloat()))->all());
@endphp

<div style="display: grid; gap: 1.5rem;">
    <x-filament::section :heading="__('Attendance by group')" :description="__('Lowest attendance first. Excused absences are left out.')">
        @if ($groupAttendance->isEmpty())
            <p style="opacity: .7;">{{ __('No attendance recorded in this period.') }}</p>
        @else
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="{{ $head }}">{{ __('Group') }}</th>
                            <th style="{{ $head }}">{{ __('Teacher') }}</th>
                            <th style="{{ $head }}">{{ __('Sessions') }}</th>
                            <th style="{{ $head }}">{{ __('Absences') }}</th>
                            <th style="{{ $head }}">{{ __('Attendance rate') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groupAttendance as $line)
                            <tr>
                                <td style="{{ $cell }}">{{ $line['group'] }}</td>
                                <td style="{{ $cell }}">{{ $line['teacher'] ?? '—' }}</td>
                                <td style="{{ $cell }}">{{ $line['sessions'] }}</td>
                                <td style="{{ $cell }}">{{ $line['absent'] }}</td>
                                <td style="{{ $cell }}">
                                    <x-filament::badge :color="match (true) { $line['rate'] >= 85 => 'success', $line['rate'] >= 70 => 'warning', default => 'danger' }" style="display: inline-flex;">
                                        {{ $line['rate'] }}%
                                    </x-filament::badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section :heading="__('Students who keep missing sessions')">
        @if ($absentees->isEmpty())
            <p style="opacity: .7;">{{ __('No student reached this number of absences in the period.') }}</p>
        @else
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="{{ $head }}">{{ __('Code') }}</th>
                            <th style="{{ $head }}">{{ __('Student') }}</th>
                            <th style="{{ $head }}">{{ __('Absences') }}</th>
                            <th style="{{ $head }}">{{ __('Last absence') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($absentees as $line)
                            <tr>
                                <td style="{{ $cell }}">{{ $line['student']->profile?->code ?? '—' }}</td>
                                <td style="{{ $cell }}">
                                    <x-filament::link :href="\App\Filament\Dashboard\Resources\Students\StudentResource::getUrl('edit', ['record' => $line['student']])">{{ $line['student']->name }}</x-filament::link>
                                </td>
                                <td style="{{ $cell }}">{{ $line['absences'] }}</td>
                                <td style="{{ $cell }}">{{ $line['last_absence']->translatedFormat('l j F') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section :heading="__('Collection month by month')" :description="__('Billed is what the month\'s fees came to; collected is the money received during the month.')">
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="{{ $head }}">{{ __('Month') }}</th>
                        <th style="{{ $head }}">{{ __('Billed') }}</th>
                        <th style="{{ $head }}">{{ __('Collected') }}</th>
                        <th style="{{ $head }} width: 40%;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($collection->reverse() as $line)
                        <tr>
                            <td style="{{ $cell }}">{{ $line['month']->translatedFormat('F Y') }}</td>
                            <td style="{{ $cell }}">{{ $money($line['billed']) }}</td>
                            <td style="{{ $cell }}">{{ $money($line['collected']) }}</td>
                            <td style="{{ $cell }}">
                                <div style="height: .45rem; border-radius: 999px; background: rgb(156 163 175 / .35); width: {{ round($line['billed']->toFloat() / $highestMonth * 100) }}%;"></div>
                                <div style="height: .45rem; border-radius: 999px; margin-top: .2rem; background: var(--primary-500); width: {{ round($line['collected']->toFloat() / $highestMonth * 100) }}%;"></div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section :heading="__('Students who owe the most')">
        @if ($debtors->isEmpty())
            <p style="opacity: .7;">{{ __('Nobody owes anything.') }}</p>
        @else
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="{{ $head }}">{{ __('Student') }}</th>
                            <th style="{{ $head }}">{{ __('Parent') }}</th>
                            <th style="{{ $head }}">{{ __('Balance due') }}</th>
                            <th style="{{ $head }}">{{ __('Unpaid since') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($debtors as $line)
                            <tr>
                                <td style="{{ $cell }}">
                                    <x-filament::link :href="\App\Filament\Dashboard\Resources\Students\StudentResource::getUrl('edit', ['record' => $line['student']])">{{ $line['student']->name }}</x-filament::link>
                                </td>
                                <td style="{{ $cell }}">
                                    @foreach ($line['student']->guardians as $guardian)
                                        <div>{{ $guardian->name }} — {{ $guardian->phone }}</div>
                                    @endforeach
                                </td>
                                <td style="{{ $cell }} font-weight: 700;">{{ $money($line['balance']) }}</td>
                                <td style="{{ $cell }}">{{ $line['oldest_due']->translatedFormat('j F Y') }} ({{ $line['oldest_due']->diffForHumans() }})</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</div>
