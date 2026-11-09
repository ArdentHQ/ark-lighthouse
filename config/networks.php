<?php

declare(strict_types=1);

use App\Networks\CoreNetwork;

return [

    /*
    |--------------------------------------------------------------------------
    | Network Profile
    |--------------------------------------------------------------------------
    |
    | The name of the profile this deployment runs. A profile is the file in
    | config/networks/ that describes the network and the class in the map
    | below that implements it. A second network adds both.
    |
    */

    'profile' => env('NETWORK_PROFILE', 'core'),

    /*
    |--------------------------------------------------------------------------
    | Network Classes
    |--------------------------------------------------------------------------
    |
    | The class that implements each profile. A profile names both the file in
    | config/networks/ and the class here, so a deployment picks its whole
    | network from NETWORK_PROFILE.
    |
    */

    'classes' => [
        'core' => CoreNetwork::class,
    ],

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
