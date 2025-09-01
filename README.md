# MyBazaria (PFE)

Monorepo with:
- **bazaria-api/** — Laravel API
- **bazaria-frontend/** — Vue 3 (Vite)

## Quick start

### API
1) `cp bazaria-api/.env.example bazaria-api/.env` and set DB creds.
2) `cd bazaria-api && composer install`
3) `php artisan key:generate`
4) `php artisan migrate`    # add `--seed` if you have seeders
5) `php artisan serve --port=8000`

### Frontend
1) `cd bazaria-frontend && npm install`
2) `npm run dev`            # Vite dev server

## Notes
- Secrets are **not** committed (`.env` ignored).
- Admin pages live under `bazaria-frontend/src/admin/`.
- API controllers for admin users: `app/Http/Controllers/Admin/UserController.php`.

