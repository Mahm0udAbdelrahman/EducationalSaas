@extends('central.layout')

@section('title', __('Create your platform'))

@section('content')
    <h1>{{ __('Create your platform') }}</h1>
    <p class="muted">{{ __('Your own branded platform for students and parents, free for :days days. No card needed.', ['days' => $trialDays]) }}</p>

    <form method="POST" action="{{ route('central.register.store') }}">
        @csrf

        <fieldset>
            <legend>{{ __('Your platform') }}</legend>
            <div class="grid">
                <div>
                    <label for="name">{{ __('Platform name') }}</label>
                    <input id="name" name="name" value="{{ old('name') }}" placeholder="سنتر المستقبل" required>
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label>{{ __('You are') }}</label>
                    <div class="choices">
                        @foreach ($types as $type)
                            <label><input type="radio" name="type" value="{{ $type->value }}" @checked(old('type', 'teacher') === $type->value)> {{ $type->getLabel() }}</label>
                        @endforeach
                    </div>
                    @error('type') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div style="margin-top: .9rem;">
                <label for="subdomain">{{ __('Address') }}</label>
                <div class="address">
                    <input id="subdomain" name="subdomain" value="{{ old('subdomain') }}" placeholder="mostkbal" pattern="[a-z0-9]+(-[a-z0-9]+)*" minlength="3" maxlength="30" required>
                    <span>.{{ $baseDomain }}</span>
                </div>
                <div class="muted">{{ __('English letters, numbers and dashes. You can connect your own domain later.') }}</div>
                @error('subdomain') <div class="error">{{ $message }}</div> @enderror
            </div>
        </fieldset>

        @if ($plans->isNotEmpty())
            <fieldset>
                <legend>{{ __('Plan after the trial') }}</legend>
                <div class="choices">
                    @foreach ($plans as $plan)
                        <label>
                            <input type="radio" name="plan_id" value="{{ $plan->id }}" @checked((string) old('plan_id', $plans->first()->id) === (string) $plan->id)>
                            <span>
                                <strong>{{ $plan->name }}</strong><br>
                                {{ Number::currency((float) $plan->monthly_price, 'EGP', app()->getLocale()) }} / {{ __('month') }}<br>
                                <span class="muted">{{ $plan->max_students ? __('Up to :count students', ['count' => $plan->max_students]) : __('Unlimited students') }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('plan_id') <div class="error">{{ $message }}</div> @enderror
            </fieldset>
        @endif

        <fieldset>
            <legend>{{ __('Your account') }}</legend>
            <div class="grid">
                <div>
                    <label for="owner_name">{{ __('Your name') }}</label>
                    <input id="owner_name" name="owner_name" value="{{ old('owner_name') }}" required>
                    @error('owner_name') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="owner_phone">{{ __('Mobile number') }}</label>
                    <input id="owner_phone" name="owner_phone" type="tel" inputmode="numeric" value="{{ old('owner_phone') }}" placeholder="01xxxxxxxxx" required>
                    @error('owner_phone') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="owner_email">{{ __('Email') }} <span class="muted">({{ __('optional') }})</span></label>
                    <input id="owner_email" name="owner_email" type="email" value="{{ old('owner_email') }}">
                    @error('owner_email') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div></div>
                <div>
                    <label for="owner_password">{{ __('Password') }}</label>
                    <input id="owner_password" name="owner_password" type="password" autocomplete="new-password" required>
                    @error('owner_password') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="owner_password_confirmation">{{ __('Confirm password') }}</label>
                    <input id="owner_password_confirmation" name="owner_password_confirmation" type="password" autocomplete="new-password" required>
                </div>
            </div>
        </fieldset>

        <label class="check"><input type="checkbox" name="terms" value="1" @checked(old('terms'))> {{ __('I agree to the terms of service.') }}</label>
        @error('terms') <div class="error">{{ $message }}</div> @enderror

        <p><button type="submit">{{ __('Create my platform') }}</button></p>
    </form>
@endsection
