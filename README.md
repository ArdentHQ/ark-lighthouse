# ARK Lighthouse

## Requirements

- PHP 8.5
- Node 24
- pnpm 12
- PostgreSQL 18

## Setup

```bash
composer install
pnpm install
cp .env.example .env
php artisan key:generate
createdb lighthouse # adjust DB_USERNAME / DB_PASSWORD in .env if needed
php artisan migrate --seed
```

Once ready, run `composer run dev` to start the app, queue worker and Vite together. When using valet, you'll be able to access the app through `https://ark-lighthouse.test`, otherwise through `http://localhost:8000/`.

## Users and roles

The seeder creates these accounts, all with the password `password`:

- **Admins** - the Ardent devs (`alex@ardenthq.com`, `sam@ardenthq.com`, etc.)
- **Regular user** - `user@example.com`

To make an existing user an admin:

```bash
php artisan user:promote someone@example.com
```
