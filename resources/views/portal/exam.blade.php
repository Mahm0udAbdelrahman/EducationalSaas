<x-portal-layout :tenant="$tenant" :title="$exam->title">
    <h1>{{ $exam->title }}</h1>
    <p class="muted">{{ $exam->audienceName() }} — {{ trans_choice(':count question|:count questions', $questionCount) }} — {{ __('Full mark: :max', ['max' => (float) $exam->max_score]) }}</p>

    @if ($errors->any())
        <div class="card" style="background: #fee2e2; color: #991b1b;">{{ $errors->first() }}</div>
    @endif

    @if ($attempt === null)
        <section class="card">
            @if ($exam->duration_minutes)
                <p>{{ __('You have :minutes minutes from the moment you start. Do not close the page before submitting.', ['minutes' => $exam->duration_minutes]) }}</p>
            @endif
            @if ($exam->closes_at)
                <p class="muted">{{ __('Closes :date', ['date' => $exam->closes_at->translatedFormat('l j F g:i A')]) }}</p>
            @endif

            @if ($exam->isOpenForAttempts())
                <form method="POST" action="{{ route('tenant.portal.exams.start', [$student, $exam]) }}">
                    @csrf
                    <button type="submit">{{ __('Start the exam') }}</button>
                </form>
            @else
                <p class="empty">{{ __('This exam is not open right now.') }}</p>
            @endif
        </section>
    @elseif ($attempt->isSubmitted())
        <section class="card" style="text-align: center;">
            <h2>{{ __('Your score') }}</h2>
            <p style="font-size: 2.5rem; font-weight: 700; margin: 0;">{{ (float) $attempt->score }} / {{ (float) $exam->max_score }}</p>
            <p class="muted">{{ __('Submitted :date', ['date' => $attempt->submitted_at->translatedFormat('j F g:i A')]) }}</p>
        </section>
    @else
        @php($deadline = $attempt->deadline())
        <form method="POST" action="{{ route('tenant.portal.exams.submit', [$student, $exam]) }}" id="exam-form">
            @csrf
            @if ($deadline)
                <div class="card" style="position: sticky; top: 0; z-index: 1; text-align: center; font-weight: 700;">
                    {{ __('Time left') }}: <span id="countdown" data-deadline="{{ $deadline->getTimestamp() }}">—</span>
                </div>
            @endif

            @foreach ($questions as $question)
                <section class="card">
                    <h2>{{ $loop->iteration }}. {{ $question->body }} <span class="muted">({{ trans_choice(':count mark|:count marks', (float) $question->marks) }})</span></h2>
                    @foreach ($question->options as $index => $option)
                        <label style="font-weight: 400; display: flex; gap: .5rem; align-items: center; padding: .35rem 0;">
                            <input type="radio" name="answers[{{ $question->id }}]" value="{{ $index }}" style="width: auto;">
                            {{ $option }}
                        </label>
                    @endforeach
                </section>
            @endforeach

            <button type="submit" class="block" onclick="return confirm(@js(__('Submit your answers? You cannot change them afterwards.')))">{{ __('Submit answers') }}</button>
        </form>

        @if ($deadline)
            <script>
                (() => {
                    const countdown = document.getElementById('countdown');
                    const deadline = Number(countdown.dataset.deadline) * 1000;
                    let submitted = false;
                    const tick = () => {
                        const left = Math.max(0, deadline - Date.now());
                        countdown.textContent = new Date(left).toISOString().slice(left >= 3600000 ? 11 : 14, 19);
                        if (left === 0 && ! submitted) {
                            submitted = true;
                            document.getElementById('exam-form').submit();
                        }
                    };
                    tick();
                    setInterval(tick, 1000);
                })();
            </script>
        @endif
    @endif
</x-portal-layout>
