<x-portal-layout :tenant="$tenant" :title="__('Sign in')">
    <section class="card narrow">
        <h2>{{ __('Students and parents portal') }}</h2>
        <p class="muted">{{ __('Enter the mobile number registered with the center and we will send you a sign-in code on WhatsApp.') }}</p>

        <form method="POST" action="{{ route('tenant.portal.login.store') }}">
            @csrf
            <label for="phone">{{ __('Mobile number') }}</label>
            <input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" placeholder="01xxxxxxxxx" value="{{ old('phone') }}" required autofocus>
            @error('phone')
                <div class="error">{{ $message }}</div>
            @enderror
            <button type="submit" class="block">{{ __('Send code') }}</button>
        </form>
    </section>
</x-portal-layout>
