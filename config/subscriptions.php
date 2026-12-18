<?php

/*
 * What centers and teachers pay the platform. Payments are recorded by hand from the admin panel.
 */
return [

    // Free days a new platform gets before its first payment.
    'trial_days' => (int) env('SUBSCRIPTION_TRIAL_DAYS', 14),

    // Days a platform keeps working after its paid period or trial ends, before it is suspended.
    'grace_days' => (int) env('SUBSCRIPTION_GRACE_DAYS', 3),

    // The owner's dashboard starts warning this many days before the end.
    'warn_days' => (int) env('SUBSCRIPTION_WARN_DAYS', 7),

];
