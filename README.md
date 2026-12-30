# CampusCare

![CI](https://github.com/Shawarma0421/campuscare/actions/workflows/ci.yml/badge.svg?branch=develop)

Scalable, secure & real-time campus service management system.

## Run with Docker

1. Copy `.env.example` to `.env` and run `php artisan key:generate` (or paste an `APP_KEY` into `.env`).
2. Start everything:

   ```
   docker compose up -d --build
   ```

3. Seed the demo data:

   ```
   docker compose exec app php artisan db:seed
   ```

4. Open http://localhost:8080. The API is under `/api/v1`.

Test accounts (password `password`): `admin@campus.edu`, `ahmed@campus.edu` (staff), `student1@campus.edu` (student).

## Run the tests

```
php artisan test
```