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
php artisan migrate
```

Once ready, run `composer run dev` to start the app, queue worker and Vite together. When using valet, you'll be able to access the app through `https://ark-lighthouse.test`, otherwise through `http://localhost:8000/`.
