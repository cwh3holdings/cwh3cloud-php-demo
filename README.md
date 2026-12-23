# cwh3cloud-php-demo

Demo Laravel PHP app to test CWH3 Cloud. It does the same things as the Laravel Rust demo, [cwh3cloud-rs-demo](https://github.com/cwh3holdings/cwh3cloud-rs-demo): deployments, environment, database, queue, scheduler, S3 storage, CDN, email, live updates, local files, logs and failed requests, each on its own card.

## How it deploys

Every push to `main` runs `.github/workflows/build.yml` in GitHub Actions. It installs the PHP packages, builds the frontend, audits the packages, and attaches `site-build.tar.gz` to a release named `build-<commit>`. CWH3 Cloud deploys from those releases. Nothing is built on the server. The workflow is copied unchanged from the [PHP Site template](https://github.com/cwh3holdings/cwh3cloud-rs/tree/main/templates/site-php).

The app needs PHP 8.5 and Postgres. The queue, cache and sessions use the database, so it needs no Redis.

## Signing in

Every page except `/up` needs an account, and there is no public sign-up. To create an account, or to choose a new password for one, run this command with the person's email address:

```
php artisan users:invite someone@example.com
```

On the server, run it from the Site's Commands page in the Console. It prints a link that opens a page to choose a password. The link works once, for 30 minutes, and a new link replaces the last one. The password itself is never typed into a command, because the Console keeps each command and its output.

To open the demo to everyone, remove the `auth` middleware in `routes/web.php`.

## Local development

Create a Postgres database, copy `.env.example` to `.env` and set `DB_` in it. Then:

```
composer install
php artisan key:generate
php artisan migrate
npm ci && npm run build
php artisan serve
```

To see the queue and the scheduler work, also run `php artisan queue:work` and `php artisan schedule:work`.

Tests use a separate Postgres database named `cwh3cloud_php_demo_test`. Create it, then run `php artisan test`.

## Contributing

This repo is public. Install the secret-scanning hooks before your first commit:

```
pip install pre-commit && pre-commit install
```

## License

MIT. See [LICENSE](LICENSE).
