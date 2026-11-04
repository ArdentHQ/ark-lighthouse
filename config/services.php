<?php

/**
 * The guide links a deployment shows its node operators. Each network keeps its
 * own documentation, so the whole list is the setting rather than a base address.
 */
$nodeGuides = json_decode((string) env('ARK_NODE_GUIDES', ''), true);

if (! is_array($nodeGuides)) {
    $nodeGuides = [
        ['title' => 'Set up a relay or forger', 'url' => 'https://ark.dev/docs/core/installation/intro'],
        ['title' => 'Securing your node', 'url' => 'https://ark.dev/docs/core/security/intro'],
        ['title' => 'Backup and restore', 'url' => 'https://ark.dev/docs/core/deployment/snapshots'],
        ['title' => 'Troubleshooting a forked node', 'url' => 'https://ark.dev/docs/core/support/troubleshooting'],
    ];
}

$nodeGuides = array_values(array_filter(
    $nodeGuides,
    fn (mixed $guide): bool => is_array($guide) && is_string($guide['title'] ?? null) && is_string($guide['url'] ?? null),
));

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | The network this deployment watches
    |--------------------------------------------------------------------------
    |
    | Everything that differs between the networks this application can run on
    | lives here, so a deployment is described by its environment file alone.
    | The active set, the block time and the epoch are never read from here:
    | they come from the node's own configuration endpoint.
    |
    */

    'ark' => [
        'api_url' => env('ARK_API_URL', 'https://api.ark.io/api'),
        'explorer_url' => env('ARK_EXPLORER_URL', 'https://live.arkscan.io'),
        'milestones_url' => env('ARK_MILESTONES_URL', 'https://raw.githubusercontent.com/ArkEcosystem/typescript-crypto-networks/master/src/mainnet/milestones.json'),
        'peer_sources' => array_values(array_filter(array_map(
            trim(...),
            explode(',', (string) env('ARK_PEER_SOURCES', env('ARK_API_URL', 'https://api.ark.io/api'))),
        ))),
        'blog_url' => env('ARK_BLOG_URL', 'https://arkscic.com/blog'),
        'node_guides' => $nodeGuides,
        'relay_log' => [
            'disk' => env('ARK_RELAY_LOG_DISK', 'local'),
            'path' => env('ARK_RELAY_LOG_PATH', 'core-logs/ark-mainnet-relay-current.log'),
        ],

        /** Path of the registered validator list on the node's public API. */
        'validators_endpoint' => trim((string) env('ARK_VALIDATORS_ENDPOINT', 'delegates'), '/'),

        /** Active set to assume where the node cannot be reached, such as local seeding. */
        'active_set_size' => (int) env('ARK_ACTIVE_SET_SIZE', 51),

        /** Prefix of the message a delegate owner signs to claim a delegate. */
        'claim_message_prefix' => (string) env('ARK_CLAIM_MESSAGE_PREFIX', 'ark-claim'),

        /** Crypto package network used to derive addresses: mainnet, testnet or devnet. */
        'crypto_network' => (string) env('ARK_CRYPTO_NETWORK', 'mainnet'),
    ],

    'github' => [
        'token' => env('GITHUB_TOKEN'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
