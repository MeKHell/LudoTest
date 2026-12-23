# Project Context: LudoTest

## Overview
LudoTest is a board game database and review toy app built with Laravel 12 and React (Inertia). It fetches and synchronizes game data from external providers, starting with BoardGameGeek (BGG). This app is designed for Toy Libraries and their umbrella associations to share informations about their feedback on each game specifically linked to a toy library environment. Futur iterations will allow specific users to add their own games, allow moderations from the admins. Extend the model to include game shops and game clubs. An additionnal goal of this project is to synthesize the main remarks from different users writing in different languages to a single paragraph available in all of these languages. As such it is designed as a multilingual website with no gating on any language.

## Access model
- **Login-only:** All web routes use `auth` middleware. Guests are redirected to login.
- **Invite-only registration:** A new account needs a one-time `registration_tokens` value. Any signed-in member can create invite tokens from the profile page, up to 5 unused tokens. The token is deleted when it is used. New accounts receive the `user` role.
- **Roles:** `user`, `admin`, and `super-admin` on `roles` / `role_user`. `User::isAdmin()` is true for `admin` or `super-admin`. The `admin` middleware and the `admin` gate use that check.
- **Super-admin:** Only a super-admin can grant or remove the `admin` role, from `/admin/users`. The super-admin role itself is not granted from that page. Assign it with `php artisan user:make-super-admin {email}` on an existing account, or locally via `LocalDevelopmentSeeder` (`test0@example.com`).
- **Account actions:** Admins and super-admins can suspend, reactivate, delete, or force a password change on another account. They cannot act on their own account. A regular admin cannot act on a super-admin. The last super-admin cannot be suspended or deleted.
- **Suspension:** `users.suspended_at` blocks login and logs out an open session.
- **Forced password change:** `users.must_change_password` logs the account out, emails an administrator password-reset link, and blocks login until the password is reset from that email. The account is not suspended. A login attempt redirects to `/password/forced`, which tells the user to follow the email and links to `/forgot-password` if they cannot find it.


## Key Technologies
- **Backend:** Laravel 12, PHP 8.2+
- **Frontend:** React, TypeScript, Inertia.js, Tailwind, Shadcn/UI
- **Database:** SQLite (default for Docker/local), pgsql on prod
- **External APIs:** BoardGameGeek (BGG), optional `stub` demo provider

## Core Architecture
### Multi-Source System
- `App\Contracts\GameProviderInterface`: Contract for external data providers.
- `App\Providers\GameSources\BggProvider`: BGG fetch/search.
- `App\Providers\GameSources\StubProvider`: Minimal demo provider (`stub` slug).
- `App\Services\GameService`: Provider resolution, unified search, `ensureGameInDb`, persistence.

### Search badges
- `is_local` on API results means the game exists in the **app database** (cached/synced), not the user's personal library.
- `in_user_library` / `list_types` reflect the authenticated user's owned/wishlist entries.

### User library
- `library_entries` table: `user_id`, `game_id`, `list_type` (`owned` | `wishlist`).
- API: `GET/POST /api/library`, `DELETE /api/library/{id}`.

### Background sync
- `App\Jobs\SyncGameFromSource`: Re-fetches a single `GameSource`.
- `php artisan games:sync-stale`: Syncs sources with `last_sync_at` older than 7 days.
- Scheduled daily via `routes/console.php` — run `php artisan schedule:run` in production (cron).

## Data Model
- `Game`, `Source`, `GameSource`, `Language`, `LanguageMapping`, `GameRole`
- `TranslationKey` / `Translation` for multi-language text
- `Comment`, `Answer`, `Question` for social features
- `Role` / `role_user` for authorization (`user`, `admin`, `super-admin`)
- `User` also stores `suspended_at` and `must_change_password`
- `RegistrationToken` for one-time invite codes
- `LibraryEntry` for per-user collections

## Deployment (Docker)
Files in repo root: `Dockerfile`, `docker/entrypoint.sh`, `docker-compose.yml`, optional `docker-compose.immich.yml`.

- `docker compose up` is the **production** stack: app + nginx + postgres + redis + queue.
- Secrets only: `LUDOTEST_APP_KEY`, `LUDOTEST_DB_PASSWORD` (see `.env.docker.example`).
- Optional: `docker-compose.immich.yml` reuses Immich Postgres/Valkey (separate `ludotest` DB).
- Local development: `composer dev` on the host (not Docker).
- Multi-stage build: Composer + npm build, PHP-FPM + nginx runtime.
- Extensions: `pdo_pgsql`, `curl`, `gd`, etc.
- **Entrypoint**: waits for DB when `WAIT_FOR_DB=true`, runs migrations when `RUN_MIGRATIONS=true`, optional cron.
- Production `DatabaseSeeder` seeds roles (`super-admin`, `admin`, `user`), languages, sources only. Test users (`test0@example.com` / `password`) are created by `LocalDevelopmentSeeder` when `APP_ENV=local`. `test0@example.com` is the local super-admin; the other test users have the `user` role.

## API rate limits
- Search: 30 requests/minute per user or IP.
- Registration: 5 requests/minute per IP.

## Key Files
- `app/Services/GameService.php`
- `app/Http/Controllers/GameController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Http/Resources/SearchResultResource.php`
- `app/Http/Middleware/AdminMiddleware.php`, `EnsureAccountIsActive.php`
- `resources/js/pages/search.tsx`, `welcome.tsx`, `dashboard.tsx`, `admin/users.tsx`
- `routes/api.php`, `routes/web.php`, `routes/admin.php`

## Pending / future
- Real translation API (replace mock `lt_translate`)
- Advanced search filter UI
- True server-side pagination for external providers
