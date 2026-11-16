# ARK Lighthouse

## Requirements

- PHP 8.5
- Node 24
- pnpm 12
- PostgreSQL 18
- Redis

## Setup

```bash
composer install
pnpm install
cp .env.example .env
php artisan key:generate
createdb lighthouse # adjust DB_USERNAME / DB_PASSWORD in .env if needed
php artisan migrate --seed
```

Once ready, run `composer run dev` to start the app, [Horizon](https://laravel.com/docs/horizon) and Vite together. When using valet, you'll be able to access the app through `https://ark-lighthouse.test`, otherwise through `http://localhost:8000/`.

## Switching between Core and Mainsail

1. Set every value in the Core or Mainsail block below in `.env`.
2. Run `composer install` after switching branches.
3. Empty the `delegates` table, then run `php artisan delegates:sync`.
4. Restart the queue workers with `php artisan queue:restart`, and clear a cached config with `php artisan config:clear`.

Core values:

```dotenv
NETWORK_PROFILE=core
ARK_API_URL=https://api.ark.io/api
ARK_EXPLORER_URL=https://live.arkscan.io
ARK_MILESTONES_URL=https://raw.githubusercontent.com/ArkEcosystem/typescript-crypto-networks/master/src/mainnet/milestones.json
ARK_RELAY_LOG_PATH=core-logs/ark-mainnet-relay-current.log
ARK_VALIDATORS_ENDPOINT=delegates
ARK_ACTIVE_SET_SIZE=51
ARK_CLAIM_MESSAGE_PREFIX=ark-claim
```

Mainsail values:

```dotenv
NETWORK_PROFILE=mainsail
ARK_API_URL=https://testnet.mainsailhq.com/api
ARK_EXPLORER_URL=https://explorer-demo.mainsailhq.com
ARK_MILESTONES_URL=https://raw.githubusercontent.com/ArkEcosystem/mainsail-network-config/master/testnet/mainsail/crypto.json
ARK_RELAY_LOG_PATH=core-logs/mainsail-testnet-relay-current.log
ARK_VALIDATORS_ENDPOINT=validators
ARK_ACTIVE_SET_SIZE=53
ARK_CLAIM_MESSAGE_PREFIX=mainsail-claim
```

## Queues and scheduling

Queued jobs run on Redis and are processed by Horizon, which `composer run dev` already starts. Its dashboard is at `/horizon`: open to everyone locally, and to admins only in other environments.

Scheduled tasks are defined in `routes/console.php`:

- `SyncDelegates` - fetches every delegate from the ARK API, hourly
- `horizon:snapshot` - captures Horizon's queue metrics, every five minutes

The scheduler doesn't run with `composer run dev`. To run it locally, start it in a separate terminal:

```bash
php artisan schedule:work
```

## Users and roles

The seeder creates these accounts, all with the password `password`:

- **Admins** - the Ardent devs (`alex@ardenthq.com`, `sam@ardenthq.com`, etc.)
- **Regular user** - `user@example.com`

To make an existing user an admin:

```bash
php artisan user:promote someone@example.com
```

## Webhooks

Lighthouse relies on certain webhooks for data. Make sure to setup the following events and point them to the `/api/webhooks` endpoint:

```bash
delegate.registered
delegate.resigned
round.created
block.missed
```

The `block.missed` event requires the `@arkecosystem/missed-blocks-plugin` to be installed before it's available. Refer to https://github.com/ArkEcosystem/core-missed-blocks for details on how to install it.

Once a webhook is created, it will provide you with a token. You need to set this token in your `.env`. For the list of `webhook_tokens`, please see the `config/services.php` configuration file.
