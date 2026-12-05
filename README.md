<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Finding ProjectLink features

## Adaptive login protection

Before deploying the login protection, create a Cloudflare Turnstile widget for the production host and configure `TURNSTILE_SITE_KEY` and the secret `TURNSTILE_SECRET_KEY` in the production environment. Use a shared, persistent Laravel cache store across all application instances; verify the cache and lock tables exist when using the database store. Never commit the secret or use Cloudflare's test keys in production. Suspicious login attempts fail closed if the widget is unconfigured or Cloudflare verification is unavailable. Maintain an administrator support and account recovery process for those cases.

Password failures trigger Turnstile after three failures and a cooldown after five. MFA and recovery-code failures share their own counter. Cooldowns begin at five minutes, increase to fifteen minutes, and then one hour for repeated cycles within a day; successful verification resets the applicable counter. Broad IP request throttling remains in place. Cloudflare's server verification also checks the login action and requesting hostname.

Role-specific Blade screens are grouped under `resources/views` by role:

- `PARTICIPANT/` contains the participant dashboard, activity feed, applications, and scanner.
- `STUDENT_ORGANIZATION_PRESIDENT/` contains organization dashboards and organizer-only screens, including project submission, attendance management, volunteers, and profile editing.
- `CELP/secretary/`, `CELP/coordinator/`, and `CELP/head/` contain screens unique to each CELP role.
- `CSA_DIRECTOR/` contains the CSA Director dashboard and sidebar.

Screens shared by multiple roles stay in feature folders such as `activities/`, `organizations/`, `projects/`, `templates/`, `notifications/`, `evaluations/`, and `attendance/`. For example, project review uses shared views because each reviewing role uses the same screen with a different review stage. This avoids maintaining duplicate copies.

The sidebar partials are in each role folder; `layouts/admin.blade.php` selects the appropriate one. Backend request handling remains in `app/Http/Controllers`, and URL definitions remain in `routes/web.php`.

## Calendar reminders

Timed personal calendar entries in the Reminder category create a private notification at their start time (Philippine time). Laravel schedules `calendar:send-reminders` every minute; the command is idempotent and stores notifications in the database, so they appear in the existing notification bell.

On DigitalOcean App Platform, configure a dedicated worker component to run `php artisan schedule:work` with the same application build, environment, database, and persistent cache as the web component. On a Droplet, configure a cron entry to run `php artisan schedule:run` once per minute from the application directory. Apply database migrations during deployment before starting the scheduler.

## Frontend updates

Local CSS and JavaScript links use `@versionedAsset('css/example.css')` in Blade so their URLs change with the file contents, including deployments that preserve timestamps. Continue using `@vite` for bundled entry points. Page HTML and the stateless `/app/version` endpoint are sent with no-store headers. Shared layouts check the frontend fingerprint once per minute while visible and show a dismissible update notice; users save their work and choose when to refresh. Checks send no session cookies, do not extend inactivity deadlines, and retry quietly after connection failures. The fingerprint covers frontend sources, Blade views, and the Vite manifest; uploaded documents do not affect it.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
