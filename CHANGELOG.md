# Release Notes

## 2.0.1

- Fixed: `OutdatedPackagesCheck` crashed with "The HOME or COMPOSER_HOME environment variable must be set" where
  the web server has neither (PHP-FPM pools, `php artisan serve`, supervisor workers). Composer then gets
  `storage/framework/composer` as its home.

## 2.0.0 (unreleased)

- Requires PHP 8.2+, Laravel 12 or 13, Nova 5, spatie/laravel-health 1.43+.
- The page works without a scheduled `health:check`: when no results are stored, the checks run (results are
  stored, no notifications are sent). Before, the page stayed empty and logged a JSON error.
- The refresh button runs the checks again (it only re-read the stored results).
- Messages when no checks are registered and when the request fails.
- `SslCheck`: days until expiration were negative and fractional on Carbon 3; a missing domain is reported
  instead of crashing the run; `getName()` without a domain is `Ssl`.
- `OutdatedPackagesCheck`: runs composer in the project directory (a web request runs in `public/`),
  with a 120 s timeout; `composerBinary()` to set the binary.
- CPU load is shown as a load average, not a percentage.
- Build: Vite 8, Tailwind 3.4 (Nova 5's major). Tests: PHPUnit with a Nova stub, a JSDOM test of the page, CI.
- The Nova Composer repository is now `https://nova.laravel.com`.
