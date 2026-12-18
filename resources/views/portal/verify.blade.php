<x-portal-layout :tenant="$tenant" :title="__('Sign in')">
    <section class="card narrow">
        <h2>{{ __('Enter the code') }}</h2>
        <p class="muted">{{ __('If :phone is registered with the center, a :digits-digit code was sent to it on WhatsApp or by SMS.', ['phone' => $maskedPhone, 'digits' => $digits]) }}</p>

        <form method="POST" action="{{ route('tenant.portal.verify.store') }}">
            @csrf
            <label for="code">{{ __('Code') }}</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $digits }}" required autofocus>
            @error('code')
                <div class="error">{{ $message }}</div>
            @enderror
            <button type="submit" class="block">{{ __('Sign in') }}</button>
        </form>

        <p class="muted"><a href="{{ route('tenant.portal.login') }}">{{ __('Use another number or send a new code') }}</a></p>
    </section>
</x-portal-layout>
