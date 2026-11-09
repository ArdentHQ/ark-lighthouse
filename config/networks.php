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

];
