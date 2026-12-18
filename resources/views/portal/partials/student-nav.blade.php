@props(['student', 'active'])

<nav style="display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1rem;">
    @foreach ([
        'students.show' => __('Overview'),
        'courses' => __('Online courses'),
        'wallet' => __('Wallet'),
    ] as $route => $label)
        <a href="{{ route('tenant.portal.'.$route, $student) }}" class="badge {{ $active === $route ? 'success' : '' }}" style="padding: .4rem .9rem; font-size: .9rem; text-decoration: none;">{{ $label }}</a>
    @endforeach
</nav>

@if (session('status'))
    <div class="card" style="background: #d1fae5; color: #065f46;">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="card" style="background: #fee2e2; color: #991b1b;">{{ $errors->first() }}</div>
@endif
