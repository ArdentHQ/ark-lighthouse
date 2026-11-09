<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Core Network
    |--------------------------------------------------------------------------
    |
    | The words, links and address pattern this deployment shows for ARK Core.
    |
    */

    'delegate_term' => 'delegate',
    'delegate_terms' => 'delegates',
    'software_name' => 'Core',
    'address_pattern' => '/^A[1-9A-HJ-NP-Za-km-z]{33}$/',

    'node_guides' => [
        ['title' => 'Set up a relay or forger', 'url' => 'https://ark.dev/docs/core/installation/intro'],
        ['title' => 'Securing your node', 'url' => 'https://ark.dev/docs/core/security/intro'],
        ['title' => 'Backup and restore', 'url' => 'https://ark.dev/docs/core/deployment/snapshots'],
        ['title' => 'Troubleshooting a forked node', 'url' => 'https://ark.dev/docs/core/support/troubleshooting'],
    ],

];
