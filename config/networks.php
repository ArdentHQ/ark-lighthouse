<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Network Profile
    |--------------------------------------------------------------------------
    |
    | The name of the file in config/networks/ that describes the network this
    | deployment runs. A deployment picks its profile from the environment, so
    | a second network adds a file there and never edits this one.
    |
    */

    'profile' => env('NETWORK_PROFILE', 'core'),

    /*
    |--------------------------------------------------------------------------
    | Profile Overrides
    |--------------------------------------------------------------------------
    |
    | Values that replace the active profile's own, so a deployment can reword
    | the product without a code change. A key left unset or empty keeps the
    | profile's value.
    |
    */

    'overrides' => [
        'delegate_term' => env('NETWORK_DELEGATE_TERM'),
        'delegate_terms' => env('NETWORK_DELEGATE_TERMS'),
        'software_name' => env('NETWORK_SOFTWARE_NAME'),
        'address_pattern' => env('NETWORK_ADDRESS_PATTERN'),
    ],

];
