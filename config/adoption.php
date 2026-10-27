<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Release Adoption Counts
    |--------------------------------------------------------------------------
    |
    | Release confirmations and the versions observed on-chain are not stored
    | yet, so the admin overview reads these counts for the latest release
    | until they are.
    |
    */

    'confirmed' => (int) env('ADOPTION_CONFIRMED_COUNT', 0),

    'observed' => [
        'on_latest_version' => (int) env('ADOPTION_OBSERVED_COUNT', 0),
        'confirmed_not_observed' => (int) env('ADOPTION_CONFIRMED_NOT_OBSERVED_COUNT', 0),
        'observed_not_confirmed' => (int) env('ADOPTION_OBSERVED_NOT_CONFIRMED_COUNT', 0),
        'version_unavailable' => (int) env('ADOPTION_VERSION_UNAVAILABLE_COUNT', 0),
    ],

];
