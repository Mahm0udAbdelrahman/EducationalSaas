<x-portal-layout :tenant="$tenant" :title="$student->name">
    @if ($hasSiblings)
        <p><a href="{{ route('tenant.portal.home') }}">&rarr; {{ __('All students') }}</a></p>
    @endif

    <h1>{{ $student->name }}</h1>
    <p class="muted">{{ implode(' — ', array_filter([$student->profile?->stage?->name, $student->profile?->code ? __('Code').': '.$student->profile->code : null])) }}</p>

    @include('portal.partials.student-nav', ['student' => $student, 'active' => 'students.show'])

    <section class="card">
        @include('tenant.partials.student-report', ['report' => $report])
        <p class="muted">{{ __('Wallet balance') }}: <strong>{{ $walletBalance }} {{ __('EGP') }}</strong></p>
    </section>

    @if ($onlineExams->isNotEmpty())
        <section class="card">
            <h2>{{ __('Online exams') }}</h2>
            @foreach ($onlineExams as $exam)
                <div style="display: flex; justify-content: space-between; gap: 1rem; padding: .4rem 0; border-bottom: 1px solid #e5e7eb;">
                    <span>{{ $exam->title }} <span class="muted">— {{ $exam->audienceName() }}</span></span>
                    @if (auth()->id() === $student->id)
                        <a href="{{ route('tenant.portal.exams.show', [$student, $exam]) }}">{{ $exam->attempts->first()?->isSubmitted() ? __('View result') : __('Open') }}</a>
                    @else
                        <span class="muted">{{ $exam->attempts->first()?->isSubmitted() ? __('Done') : __('Not taken yet') }}</span>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    <section class="card">
        <h2>{{ __('Timetable') }}</h2>
        @if ($student->studyGroups->isEmpty())
            <p class="empty">{{ __('Not enrolled in any group yet.') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('Group') }}</th>
                            <th>{{ __('Teacher') }}</th>
                            <th>{{ __('Schedule') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($student->studyGroups as $group)
                            <tr>
                                <td>{{ $group->name }}<div class="muted">{{ $group->subject?->name }}</div></td>
                                <td>{{ $group->teacher?->name ?? '—' }}</td>
                                <td>
                                    @foreach ($group->schedules as $slot)
                                        <div>{{ $slot->day_of_week->getLabel() }} {{ \Illuminate\Support\Carbon::parse($slot->starts_at)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($slot->ends_at)->format('g:i A') }}{{ $slot->room ? ' — '.$slot->room->name : '' }}</div>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card">
        <h2>{{ __('Upcoming sessions') }}</h2>
        @forelse ($upcomingSessions as $session)
            <div>{{ $session->date->translatedFormat('l j F') }} — {{ $session->startsAt()->format('g:i A') }} — {{ $session->studyGroup->name }}{{ $session->room ? ' — '.$session->room->name : '' }}</div>
        @empty
            <p class="empty">{{ __('No upcoming sessions scheduled.') }}</p>
        @endforelse
    </section>

    <section class="card">
        <h2>{{ __('Recent attendance') }}</h2>
        @if ($recentAttendance->isEmpty())
            <p class="empty">{{ __('No attendance recorded yet.') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <tbody>
                        @foreach ($recentAttendance as $attendance)
                            <tr>
                                <td>{{ $attendance->classSession->date->translatedFormat('D j M') }}</td>
                                <td>{{ $attendance->classSession->studyGroup->name }}</td>
                                <td><span class="badge {{ $attendance->status->getColor() }}">{{ $attendance->status->getLabel() }}</span></td>
                                <td>{{ $attendance->checked_in_at?->format('g:i A') ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card">
        <h2>{{ __('Fees due') }}</h2>
        @if ($outstandingCharges->isEmpty())
            <p class="empty">{{ __('Nothing is due. Thank you!') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('Description') }}</th>
                            <th>{{ __('Amount') }}</th>
                            <th>{{ __('Paid') }}</th>
                            <th>{{ __('Remaining') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($outstandingCharges as $charge)
                            <tr>
                                <td>{{ $charge->description }}</td>
                                <td>{{ $charge->amount }}</td>
                                <td>{{ $charge->paid_amount }}</td>
                                <td><strong>{{ $charge->remaining() }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card">
        <h2>{{ __('Receipts') }}</h2>
        @if ($payments->isEmpty())
            <p class="empty">{{ __('No payments yet.') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>#{{ $payment->receipt_number }}</td>
                                <td>{{ $payment->paid_at->translatedFormat('j M Y') }}</td>
                                <td>{{ $payment->amount }} {{ __('EGP') }}</td>
                                <td><a href="{{ route('tenant.receipts.print', $payment) }}" target="_blank">{{ __('View receipt') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-portal-layout>
