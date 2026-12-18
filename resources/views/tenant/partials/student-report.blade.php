@props(['report'])

@php($student = $report->student)

<section class="report-summary">
    <div>
        <span>{{ __('Attendance rate') }}</span>
        <strong>{{ $report->overallAttendanceRate() === null ? '—' : $report->overallAttendanceRate().'%' }}</strong>
    </div>
    <div>
        <span>{{ __('Average grade') }}</span>
        <strong>{{ $report->averagePercentage() === null ? '—' : $report->averagePercentage().'%' }}</strong>
    </div>
    <div>
        <span>{{ __('Balance due') }}</span>
        <strong>{{ $report->balance->toScale(2) }} {{ __('EGP') }}</strong>
    </div>
</section>

<h2>{{ __('Attendance') }}</h2>
@if ($report->attendance === [])
    <p class="empty">{{ __('No sessions in this period.') }}</p>
@else
    <table>
        <thead>
            <tr>
                <th>{{ __('Group') }}</th>
                <th>{{ __('Teacher') }}</th>
                <th>{{ __('Attended') }}</th>
                <th>{{ __('Late') }}</th>
                <th>{{ __('Absent') }}</th>
                <th>{{ __('Rate') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report->attendance as $line)
                <tr>
                    <td>{{ $line['group'] }}</td>
                    <td>{{ $line['teacher'] ?? '—' }}</td>
                    <td>{{ $line['attended'] }} / {{ $line['total'] }}</td>
                    <td>{{ $line['late'] }}</td>
                    <td>{{ $line['absent'] }}</td>
                    <td>{{ $line['rate'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>{{ __('Exams') }}</h2>
@if ($report->exams === [])
    <p class="empty">{{ __('No exams in this period.') }}</p>
@else
    <table>
        <thead>
            <tr>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Exam') }}</th>
                <th>{{ __('Group') }}</th>
                <th>{{ __('Score') }}</th>
                <th>{{ __('Place') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report->exams as $line)
                <tr>
                    <td>{{ $line['date']->translatedFormat('j M Y') }}</td>
                    <td>{{ $line['exam'] }}</td>
                    <td>{{ $line['group'] }}</td>
                    <td>
                        @if ($line['was_absent'])
                            {{ __('Absent') }}
                        @else
                            {{ $line['score'] }} / {{ $line['max'] }} ({{ $line['percentage'] }}%)
                        @endif
                    </td>
                    <td>{{ $line['rank'] === null ? '—' : __(':rank of :count', ['rank' => $line['rank'], 'count' => $line['ranked']]) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
