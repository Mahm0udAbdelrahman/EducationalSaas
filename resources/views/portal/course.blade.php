<x-portal-layout :tenant="$tenant" :title="$course->title">
    <h1>{{ $course->title }}</h1>
    @include('portal.partials.student-nav', ['student' => $student, 'active' => 'courses'])

    <section class="card">
        @if ($course->description)
            <p>{{ $course->description }}</p>
        @endif

        @if ($purchase)
            <span class="badge success">{{ __('You have this course') }}</span>
            @if ($purchase->expires_at)
                <span class="muted">{{ __('Access until :date', ['date' => $purchase->expires_at->translatedFormat('j F Y')]) }}</span>
            @endif
        @else
            <form method="POST" action="{{ route('tenant.portal.courses.purchase', [$student, $course]) }}" onsubmit="return confirm(@js(__('Buy this course from the wallet?')))">
                @csrf
                <p>{{ __('Price') }}: <strong>{{ $course->isFree() ? __('Free') : $course->price.' '.__('EGP') }}</strong> — <span class="muted">{{ __('Wallet balance') }}: {{ $balance }} {{ __('EGP') }}</span></p>
                <button type="submit">{{ $course->isFree() ? __('Get the course') : __('Buy from wallet') }}</button>
            </form>
        @endif
    </section>

    <section class="card">
        <h2>{{ __('Lessons') }}</h2>
        @forelse ($course->lessons as $lesson)
            <div style="display: flex; justify-content: space-between; gap: 1rem; padding: .5rem 0; border-bottom: 1px solid #e5e7eb;">
                <span>{{ $loop->iteration }}. {{ $lesson->title }} @if ($lesson->is_free_preview && ! $purchase)<span class="badge">{{ __('Free preview') }}</span>@endif</span>
                @if (($purchase || $lesson->is_free_preview) && $lesson->hasVideo())
                    <a href="{{ route('tenant.portal.lessons.watch', [$student, $lesson]) }}">{{ __('Watch') }}</a>
                @elseif ($purchase || $lesson->is_free_preview)
                    <span class="muted">{{ __('Video coming soon') }}</span>
                @else
                    <span class="muted">🔒</span>
                @endif
            </div>
        @empty
            <p class="empty">{{ __('Lessons are coming soon.') }}</p>
        @endforelse
    </section>

    @if ($purchase && $exams->isNotEmpty() && auth()->id() === $student->id)
        <section class="card">
            <h2>{{ __('Online exams') }}</h2>
            @foreach ($exams as $exam)
                <div><a href="{{ route('tenant.portal.exams.show', [$student, $exam]) }}">{{ $exam->title }}</a></div>
            @endforeach
        </section>
    @endif
</x-portal-layout>
