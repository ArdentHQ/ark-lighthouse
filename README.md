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
