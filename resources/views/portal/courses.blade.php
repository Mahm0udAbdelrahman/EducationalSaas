<x-portal-layout :tenant="$tenant" :title="__('Online courses')">
    <h1>{{ $student->name }}</h1>
    @include('portal.partials.student-nav', ['student' => $student, 'active' => 'courses'])

    <p class="muted">{{ __('Wallet balance') }}: <strong>{{ $balance }} {{ __('EGP') }}</strong></p>

    @forelse ($courses as $course)
        <section class="card">
            <h2><a href="{{ route('tenant.portal.courses.show', [$student, $course]) }}">{{ $course->title }}</a></h2>
            <p class="muted">{{ implode(' — ', array_filter([$course->teacher?->name, trans_choice(':count lesson|:count lessons', $course->lessons_count)])) }}</p>
            @if ($ownedIds->contains($course->id))
                <span class="badge success">{{ __('You have this course') }}</span>
            @else
                <strong>{{ $course->isFree() ? __('Free') : $course->price.' '.__('EGP') }}</strong>
            @endif
        </section>
    @empty
        <section class="card"><p class="empty">{{ __('No online courses yet.') }}</p></section>
    @endforelse
</x-portal-layout>
