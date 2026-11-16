<?php

declare(strict_types=1);

use App\Networks\CoreNetwork;
use App\Networks\MainsailNetwork;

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
        'mainsail' => MainsailNetwork::class,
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
        'delegate_term_singular' => env('NETWORK_DELEGATE_TERM_SINGULAR'),
        'delegate_term_plural' => env('NETWORK_DELEGATE_TERM_PLURAL'),
        'software_name' => env('NETWORK_SOFTWARE_NAME'),
    ],

];
