# Mandoob

Offline-first sales invoicing for field sellers. Plan: [docs/PLAN.md](docs/PLAN.md). Decisions: [docs/adr](docs/adr).

- `backend/`: Laravel API, modular monolith. PHP 8.4, MySQL or PostgreSQL. The live site runs on Vercel and Supabase ([ADR 0015](docs/adr/0015-hosting-vercel-supabase.md)).
- `seller-app/`: Vue PWA for the seller. Node 22+.
- `admin-panel/`: Vue web app for the admin. Node 22+.

## Backend

Create the databases once, with a password of your own:

```sql
CREATE DATABASE mandoob CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE mandoob_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'mandoob'@'localhost' IDENTIFIED BY '<password>';
GRANT ALL ON mandoob.* TO 'mandoob'@'localhost';
GRANT ALL ON mandoob_test.* TO 'mandoob'@'localhost';
```

Then, with PHP 8.4 (`php84` when it comes from Herd):

```sh
cd backend
composer install
cp -n .env.example .env      # then set DB_PASSWORD
php84 artisan key:generate   # new .env only
php84 artisan migrate --seed   # demo company; prints the seller's and the admin's login
php84 artisan serve
```

For a real company, instead of the demo one, leave out `--seed` and run `php84 artisan company:create`, then `php84 artisan admin:create`. The super admin, who manages companies and subscriptions at `/platform` of the panel, is added with `php84 artisan platform:admin`. An admin who lost the authenticator app and the recovery codes: `php84 artisan admin:reset-second-factor`.

Invoice photos are off ([ADR 0016](docs/adr/0016-invoice-photos-off.md)). To turn them on, set `MEDIA_ENABLED=true` for the backend and `VITE_INVOICE_PHOTOS=on` when building both apps. The offline day test below needs them on.

Photos then need a private bucket. In Supabase:

1. Storage > New bucket: `invoice-photos`, **not** public, 5 MB limit, allowed types `image/webp, image/jpeg`.
2. Storage settings > S3 connection: enable it and create an access key.
3. Put the endpoint, region, key id and secret in `backend/.env` (`AWS_*`). They bypass all storage policies, so they belong nowhere else.

Without a bucket everything else works, and the photos wait on the phone. To try the photos on your own machine, set `MEDIA_DISK=local_photos`: they go to `backend/storage/app/private/photos`. It is refused in production.

Checks: `php84 vendor/bin/pest`, `php84 vendor/bin/phpstan analyse --memory-limit=1G`, `php84 vendor/bin/pint --test`.
Tests use `mandoob_test` and empty it.

## Seller app

```sh
cd seller-app
npm install
npm run certs                # local HTTPS certificate, needs mkcert
npm run dev                  # https://localhost:5173, no service worker
```

Checks: `npm test`, `npm run lint`, `npm run build`. After changing `public/icons/icon.svg`: `npm run icons`.

## Admin panel

```sh
cd admin-panel
npm install
npm run dev                  # http://localhost:5174, needs the backend running
```

Checks: `npm test`, `npm run lint`, `npm run build`. Seeding again changes both demo passwords.

The two apps link to each other for admins. Set `VITE_SELLER_APP_URL` when building the panel and `VITE_ADMIN_PANEL_URL` when building the seller app; without them the links are hidden.

## Testing on a phone

The camera, GPS and offline mode need HTTPS, and offline mode needs the production build.

1. Install the root certificate on the phone. `npm run certs` prints its path. Only copy `rootCA.pem`, never `rootCA-key.pem`.
2. Run the backend, then `npm run build && npm run preview`.
3. On the same Wi-Fi open the address `npm run certs` printed. Run it again if the computer's IP changes.

## Before a release

The full offline day of the plan: 50 invoices with photos without internet, the app closed and reopened in the middle, then everything arrives once, even when the server's first answer is lost.

It makes real invoices, so run it only on a freshly seeded demo database with a photo bucket set up, never on a real company. It needs Google Chrome, the backend, and `npm run build && npm run preview` in `seller-app/`. Then, with the logins the seeder printed:

```sh
cd seller-app
SELLER_PHONE=... SELLER_PASSWORD=... ADMIN_PHONE=... ADMIN_PASSWORD=... npm run test:e2e
```

`SALES=4` makes it a quick try. It does not replace a day on a real phone: the camera, the GPS and the phone's own battery saving are not part of it.
