<x-portal-layout :tenant="$tenant">
    <h1>{{ __('Welcome, :name', ['name' => $user->name]) }}</h1>

    @if ($students->isEmpty())
        <section class="card">
            <p class="empty">{{ __('No students are linked to your number yet. Please contact the center.') }}</p>
        </section>
    @else
        <div class="students">
            @foreach ($students as $student)
                <a href="{{ route('tenant.portal.students.show', $student) }}">
                    <strong>{{ $student->name }}</strong>
                    <div class="muted">{{ implode(' — ', array_filter([$student->profile?->stage?->name, $student->profile?->code ? __('Code').': '.$student->profile->code : null])) }}</div>
                </a>
            @endforeach
        </div>
    @endif
</x-portal-layout>
