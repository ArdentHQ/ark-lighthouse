![ARK Lighthouse - Stay Ahead of Updates](./banner.png)

# ARK Lighthouse

ARK Lighthouse keeps delegates on the ARK network (validators on Mainsail) up to date on every release. Delegate owners claim their delegates by signing a message, then get a dashboard with upcoming releases and milestones, where they confirm which version their nodes are running once they've updated. From those confirmations, ARK Lighthouse shows how far the network has come in adopting each network upgrade. Notifications in the app and by email cover new releases, upcoming milestones, missed blocks, and changes to the active set.

It works with both ARK Core and Mainsail networks.

Found a bug or have an idea? [Open an issue](https://github.com/ArdentHQ/ark-lighthouse/issues).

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

## Development

### Email previews

[Mailpit](https://mailpit.axllent.org/) is a local SMTP server with a web inbox, so you can read what the app sends without delivering it anywhere. Start it in a container (`docker` or `podman`):

```bash
docker run -d --name mailpit -p 127.0.0.1:2525:1025 -p 127.0.0.1:8025:8025 axllent/mailpit
```

Then point the app at it in `.env`. The default `MAIL_MAILER=log` only writes to `storage/logs/laravel.log`.

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
```

The app queues its emails, so a worker has to run for them to leave the app. `composer run dev` starts Horizon, which does that. On its own, that is `php artisan queue:work`. `mail:preview` sends straight away and needs no worker.

`php artisan mail:preview` sends one of every template, so you don't have to trigger each flow by hand:

```bash
php artisan mail:preview
php artisan mail:preview --to=someone@example.com
```

It sends to `user@example.com` unless you pass `--to=`. That user has to exist and have a claimed delegate, otherwise the command stops and says what is missing. Release emails are skipped when the database holds no release of that type.

Open the inbox at http://127.0.0.1:8025 to read what arrived.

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

## License

[MIT](LICENSE) © [ARK Ecosystem](https://arkscic.com)
