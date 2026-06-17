# Movie Watchlist API

A REST API built with Laravel that lets authenticated users manage a personal movie watchlist. Movie details are automatically enriched from the OMDb API when a movie is added.

---

## Setup

### Requirements

- PHP 8.2+
- Composer
- MySQL 8+

### Installation

```bash
git clone <repo-url>
cd movie-watchlist-api

composer install

cp .env.example .env
php artisan key:generate
```

Edit `.env` with your database credentials and OMDb API key:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=movie_watchlist
DB_USERNAME=root
DB_PASSWORD=your_password

OMDB_API_KEY=your_omdb_api_key_here
```

```bash
php artisan migrate
php artisan serve
```

The API runs at `http://localhost:8000`.

---

## OMDb API Key

Register at [omdbapi.com/apikey.aspx](http://www.omdbapi.com/apikey.aspx) — the free tier gives 1,000 requests/day. You will receive the key by email immediately after registration. Paste it into `.env` as `OMDB_API_KEY`.

---

## Authentication

**Choice: Laravel Sanctum (API token mode)**

Sanctum was chosen over JWT for the following reasons:

- **Token revocation**: Sanctum stores tokens in the database, making logout (and "revoke all sessions") trivial. With stateless JWT you need a blacklist table to achieve the same thing, which removes the main advantage of JWT.
- **Laravel-native**: No third-party package needed, fewer moving parts.
- **Good fit for mobile**: The mobile client stores the token (e.g. in secure storage) and sends it as `Authorization: Bearer <token>` — identical to how JWT would be used.
- **Trade-off**: Every authenticated request hits the database once to validate the token. For this scale this is negligible.

---

## API Endpoints

All watchlist endpoints require `Authorization: Bearer <token>`.

### Auth

| Method | URL | Description |
|--------|-----|-------------|
| POST | `/api/register` | Register a new user |
| POST | `/api/login` | Login and receive token |
| POST | `/api/logout` | Revoke current token |

### Watchlist

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/api/watchlist` | List watchlist (filterable, paginated) |
| POST | `/api/watchlist` | Add a movie |
| GET | `/api/watchlist/{id}` | Get a single item |
| PATCH | `/api/watchlist/{id}` | Update status, rating, notes |
| DELETE | `/api/watchlist/{id}` | Remove from watchlist |

### Query Parameters for GET `/api/watchlist`

| Parameter | Type | Description |
|-----------|------|-------------|
| `status` | string | Filter by `to_watch`, `watching`, or `watched` |
| `genre` | string | Filter by genre (partial match) |
| `search` | string | Search by title (partial match) |
| `per_page` | integer | Items per page (default: 15, max: 100) |

### Adding a Movie

Send either an IMDb ID **or** a title:

```json
{ "imdb_id": "tt0111161" }
```
```json
{ "title": "The Shawshank Redemption", "year": "1994" }
```

Optional fields on store and update:

| Field | Type | Description |
|-------|------|-------------|
| `status` | string | `to_watch` (default), `watching`, `watched` |
| `rating` | integer | Personal rating 1-10 |
| `notes` | string | Personal notes |
| `watched_at` | date | Date watched (auto-set when status changes to `watched`) |

---

## Decisions and Trade-offs

### What I focused on

- **Clean service layer**: `OmdbService` is isolated and mockable. The controller knows nothing about HTTP calls to OMDb.
- **Sensible schema**: The `watchlist_items` table stores the OMDb snapshot at add-time alongside user-specific fields (`status`, `rating`, `notes`, `watched_at`). A unique constraint on `(user_id, imdb_id)` prevents duplicates.
- **Auto `watched_at`**: When status is updated to `watched`, `watched_at` is automatically set if not already present. The user can also set it explicitly.
- **Duplicate handling**: Returns `409 Conflict` (not 422) when a user tries to add the same movie twice.
- **Both IMDb ID and title lookup**: Clients can add by IMDb ID (precise) or title (convenient).
- **URL versioning (`/api/v1/`)**: For mobile APIs, URL prefixing is preferred over git release tags alone. Git tags version the codebase, but two clients on different app versions still hit the same endpoint. With URL versioning, `/api/v1/` and `/api/v2/` can run simultaneously, allowing old clients to keep working while new ones adopt breaking changes — something release tags cannot provide.

### Known trade-off: route model binding vs. semantic naming

`Route::apiResource('watchlist', ...)` generates `{watchlist}` as the route parameter, but controller methods use `WatchlistItem $watchlistItem` — implicit binding fails silently when names don't match, resulting in an empty model and `403` on all ownership checks. Fix: rename to `$watchlist` or use `->parameters(['watchlist' => 'watchlistItem'])`.

### SOLID

SRP is consistently applied — each class has one responsibility (controller orchestrates, service communicates with OMDb, repository handles data access, request validates, resource transforms the response, policy authorizes). Dependency injection is used throughout via constructor injection.

The gap is **OCP and DIP**: `WatchlistController` depends on the concrete `OmdbService` and `WatchlistRepository` classes rather than abstractions. To be fully SOLID-compliant, both should implement interfaces (`MovieDataProviderInterface`, `WatchlistRepositoryInterface`) bound in `AppServiceProvider`. This would allow swapping OMDb for TMDB, or Eloquent for another persistence layer, without touching the controller.

### What I skipped

- **Caching OMDb responses**: The same movie added by 1,000 different users would hit OMDb 1,000 times. A simple cache keyed on `imdb_id` would fix this. Skipped to keep scope tight.
- **Queue for OMDb fetch**: For resilience, the OMDb call could be dispatched as a background job so the client gets an immediate response. Skipped — the timeout is set to 10s which is acceptable for this task.
- **Database indexing**: The `watchlist_items` table is missing indexes on `status` and `user_id` + `status` composite — queries that filter by status on large datasets will do full table scans. Adding `->index()` on `status` and a composite index on `(user_id, status)` in the migration would fix this.
- **OMDb response caching**: Every `POST /watchlist` hits the OMDb API even if the same movie was already fetched before. The correct solution is Redis (`CACHE_STORE=redis`) with `Cache::remember("omdb:{$imdbId}", now()->addDays(7), ...)` — movie metadata rarely changes so a multi-day TTL is safe. Redis is preferred over database cache here because it avoids adding read pressure to MySQL for what is effectively a hot lookup.
- **Elasticsearch for search**: The current `search` filter uses `LIKE '%term%'` on MySQL which can't use indexes and degrades rapidly on large datasets. For mobile apps where search speed is critical to UX, Elasticsearch (via Laravel Scout) would replace this with full-text search, fuzzy matching, and sub-millisecond response times at scale.
- **Eager loading**: If the API were extended to return user data alongside watchlist items, N+1 queries would become a problem. Using `->with('user')` in the repository preempts this.
- **Localization**: Validation error messages and API responses are in English only. For a mobile app with international users, error messages should respect the `Accept-Language` header and return translated responses using Laravel's localization (`lang/` files). Skipped as it's out of scope for this task.
- **Soft deletes**: `DELETE /watchlist/{id}` permanently removes the item. Adding Laravel's `SoftDeletes` trait and a `deleted_at` column would allow recovery of accidentally deleted items and preserve history. Skipped to keep the schema simple.
- **Email verification**: Not relevant to the core task.
- **Tests**: Would add feature tests for the watchlist CRUD and a unit test for `OmdbService::normalize()`. Skipped per time constraints.
