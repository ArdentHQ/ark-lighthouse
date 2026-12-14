<?php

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
        'blog_url' => 'https://arkscic.com/blog',

        /** GitHub repository, as owner/name, that release links must point to. */
        'release_repository' => (string) env('ARK_RELEASE_REPOSITORY', 'ArkEcosystem/core'),

        /** A second repository, as owner/name, that release links may point to, for test deployments only. */
        'qa_release_repository' => env('ARK_QA_RELEASE_REPOSITORY'),
        'webhook_tokens' => [
            'delegate_registered' => env('ARK_WEBHOOK_DELEGATE_REGISTERED_TOKEN'),
            'delegate_resigned' => env('ARK_WEBHOOK_DELEGATE_RESIGNED_TOKEN'),
            'round_created' => env('ARK_WEBHOOK_ROUND_CREATED_TOKEN'),
            'block_missed' => env('ARK_WEBHOOK_BLOCK_MISSED_TOKEN'),
        ],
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

        /** Wallet the claim message is signed in, and its guide on signing it. */
        'vault' => [
            'url' => (string) env('ARK_VAULT_URL', 'https://arkvault.io'),
            'sign_message_guide_url' => (string) env('ARK_VAULT_SIGN_MESSAGE_GUIDE_URL', 'https://arkvault.io/docs/transactions/features/messages#content-sign-a-message'),
        ],
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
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
