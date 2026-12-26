# Project Context: LudoTest

## Overview
LudoTest is a board game database and review toy app built with Laravel 12 and React (Inertia). It fetches and synchronizes game data from external providers, starting with BoardGameGeek (BGG). This app is designed for Toy Libraries and their umbrella associations to share informations about their feedback on each game specifically linked to a toy library environment. Futur iterations will allow specific users to add their own games. Extend the model to include game shops and game clubs. An additionnal goal of this project is to synthesize the main remarks from different users writing in different languages to a single paragraph available in all of these languages. As such it is designed as a multilingual website with no gating on any language.

## Access model
- **Login-only:** All web routes use `auth` middleware. Guests are redirected to login.
- **Invite-only registration:** A new account needs a one-time `registration_tokens` value. Any signed-in member can create invite tokens from the profile page, up to 5 unused tokens. The token is deleted when it is used. New accounts receive the `user` role.
- **Roles:** `user`, `admin`, and `super-admin` on `roles` / `role_user`. `User::isAdmin()` is true for `admin` or `super-admin`. The `admin` middleware and the `admin` gate use that check.
- **Super-admin:** Only a super-admin can grant or remove the `admin` role, from `/admin/users`. The super-admin role itself is not granted from that page. Assign it with `php artisan user:make-super-admin {email}` on an existing account, or locally via `LocalDevelopmentSeeder` (`test0@example.com`).
- **Account actions:** Admins and super-admins can suspend, reactivate, delete, or force a password change on another account. They cannot act on their own account. A regular admin cannot act on a super-admin. The last super-admin cannot be suspended or deleted.
- **Suspension:** `users.suspended_at` blocks login and logs out an open session.
- **Forced password change:** `users.must_change_password` logs the account out, emails an administrator password-reset link, and blocks login until the password is reset from that email. The account is not suspended. A login attempt redirects to `/password/forced`, which tells the user to follow the email and links to `/forgot-password` if they cannot find it.

## Locale
- Supported locales are `de`, `fr`, `en`, and `it`. The fallback is `de`.
- Each request resolves locale in this order: a valid `X-Locale` header from `localStorage`, then a valid `locale` cookie, then a signed-in user’s valid `users.lang`, then the first matching `Accept-Language` value, then the fallback. Translation files loaded for that request are cleared before the next request, so one route does not keep another route’s strings or language.
- Clicking a language writes that code to `localStorage` and the `locale` cookie immediately, flushes prefetched Inertia pages, then posts `/lang`. Later Inertia visits and `/api/*` fetches send `X-Locale` from `localStorage`, so every route uses the same chosen language even if `users.lang` has not been saved yet. Comment writes use that resolved request locale.
- Guests keep the Laravel session cookie and `XSRF-TOKEN` so login and registration forms stay protected. A guest who explicitly picks a language stores only that code in `localStorage` and the `locale` cookie. The `locale` cookie is readable by JavaScript so a click can replace it immediately. Detecting the browser language does not set the cookie.
- `POST /lang` is available to guests and signed-in users. Guests receive the cookie. Signed-in users also update `users.lang`.
- After login or registration, an empty `users.lang` is filled from a valid `locale` cookie. Browser detection is not written to the user.
- Guest pages show the language choice as a dropdown. The signed-in user menu still uses language buttons. Guest pages and settings screens load their strings through `syncLangFiles`. Signed-in pages also load `search` so the header search field can show `search.placeholder`. Password reset and forced-reset emails use the recipient language, with mail chrome strings in `lang/{locale}.json`.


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

### Comments
- A signed-in user may keep one active comment per game. After deleting it, the author may post a new one.
- `GET /api/comments/{game_id}` returns comments for that game and every other version of the same game (`version_of` parent and sibling versions). Unrelated games are excluded.
- The header is `{username} • {short locale date}`. When the comment belongs to another version, it adds the localized “written for version” text and a link to that version’s page.
- Editing happens in place. An edit by the author is labeled “Edited by {name}”. An edit by someone else is labeled “Edited by moderator {name}”.
- Delete asks for confirmation, then sets `deleted_at` and `deleted_by`. The card stays visible and the original text is removed. The author sees “Deleted at {date}”. Anyone else who deleted it is shown as “Moderated by {name} at {date}”. Dates use the reader’s short locale format.
- `CommentPolicy`: a deleted comment cannot be edited or deleted again. The author and any super-admin can modify a comment that is not deleted. An admin can modify a comment that is not deleted unless the author or the last editor is a super-admin. The `super-admin` check uses that role slug, so other roles such as `user` do not block moderation.
- API: `POST /api/comment`, `PUT /api/comment/{comment}`, `DELETE /api/comment/{comment}`.

### Background sync
- `App\Jobs\SyncGameFromSource`: Re-fetches a single `GameSource`.
- `php artisan games:sync-stale`: Syncs sources with `last_sync_at` older than 7 days.
- Scheduled daily via `routes/console.php` — run `php artisan schedule:run` in production (cron).

## Data Model
- `Game`, `Source`, `GameSource`, `Language`, `LanguageMapping`, `GameRole`
- `TranslationKey` / `Translation` for multi-language text
- `Comment` (`writer`, `editor`, `deleted_at`, `deleted_by`), `Answer`, `Question` for social features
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
- `app/Http/Controllers/CommentController.php`, `app/Policies/CommentPolicy.php`
- `resources/js/components/CommentDisplay.tsx`, `CommentManager.tsx`, `CommentForm.tsx`
- `app/Http/Resources/SearchResultResource.php`
- `app/Http/Middleware/AdminMiddleware.php`, `EnsureAccountIsActive.php`
- `resources/js/pages/search.tsx`, `welcome.tsx`, `dashboard.tsx`, `admin/users.tsx`
- `routes/api.php`, `routes/web.php`, `routes/admin.php`

## Pending / future
- Real translation API (replace mock `lt_translate`)
- Advanced search filter UI
- True server-side pagination for external providers
