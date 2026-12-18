<x-portal-layout :tenant="$tenant" :title="$lesson->title">
    <p><a href="{{ route('tenant.portal.courses.show', [$student, $course]) }}">&rarr; {{ $course->title }}</a></p>
    <h1>{{ $lesson->title }}</h1>

    <div class="card" style="padding: 0; overflow: hidden;" oncontextmenu="return false">
        <div style="position: relative; padding-top: 56.25%;">
            <iframe src="{{ $embedUrl }}" loading="lazy" style="border: 0; position: absolute; inset: 0; width: 100%; height: 100%;" allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture;" allowfullscreen></iframe>
            <div class="watermark" aria-hidden="true">{{ $watermark }}</div>
        </div>
    </div>

    @if ($lesson->description)
        <section class="card"><p>{{ $lesson->description }}</p></section>
    @endif

    <style>
        .watermark { position: absolute; top: 10%; inset-inline-start: 5%; pointer-events: none; color: rgb(255 255 255 / .35); font-size: .85rem; font-weight: 700; text-shadow: 0 0 2px rgb(0 0 0 / .4); animation: drift 40s linear infinite alternate; white-space: nowrap; }
        @keyframes drift { 0% { transform: translate(0, 0); } 25% { transform: translate(60%, 300%); } 50% { transform: translate(10%, 600%); } 75% { transform: translate(70%, 150%); } 100% { transform: translate(20%, 450%); } }
    </style>
</x-portal-layout>
