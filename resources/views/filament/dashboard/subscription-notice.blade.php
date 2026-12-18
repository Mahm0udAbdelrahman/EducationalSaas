@php
    /** @var \App\Models\Tenant $tenant */
    $tenant = tenancy()->tenant;
    $state = $tenant->subscriptionState();
    $endsAt = $tenant->accessEndsAt();
    $daysLeft = $endsAt === null ? null : (int) ceil(now()->diffInDays($endsAt, absolute: false));
    $graceEndsAt = $endsAt?->copy()->addDays(config('subscriptions.grace_days'));

    $message = match (true) {
        $state === \App\Enums\SubscriptionState::Grace => __('Your subscription ended on :date. Renew before :deadline to keep the platform open.', ['date' => $endsAt->translatedFormat('j F'), 'deadline' => $graceEndsAt->translatedFormat('j F')]),
        $state === \App\Enums\SubscriptionState::Trial && $daysLeft <= config('subscriptions.warn_days') => __('Your free trial ends in :days days. Contact us to subscribe.', ['days' => max(0, $daysLeft)]),
        $state === \App\Enums\SubscriptionState::Active && $daysLeft <= config('subscriptions.warn_days') => __('Your subscription ends in :days days. Renew to avoid interruption.', ['days' => max(0, $daysLeft)]),
        default => null,
    };
@endphp

@if ($message)
    <div style="margin-bottom: 1rem;">
        <x-filament::section compact :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle" icon-color="warning">
            {{ $message }}
        </x-filament::section>
    </div>
@endif
