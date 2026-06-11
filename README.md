# DevAura — Developer Platform API

<p align="center">
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-10.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel" /></a>
  <a href="https://php.net"><img src="https://img.shields.io/badge/PHP-8.1+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP" /></a>
  <a href="https://jwt.io"><img src="https://img.shields.io/badge/Auth-JWT-000000?style=for-the-badge&logo=json-web-tokens&logoColor=white" alt="JWT" /></a>
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" alt="MIT License" />
  <img src="https://img.shields.io/badge/API-RESTful-0096FF?style=for-the-badge" alt="REST API" />
  <img src="https://img.shields.io/badge/Status-Portfolio--Ready-brightgreen?style=for-the-badge" alt="Portfolio Ready" />
</p>

> A production-grade Laravel 10 REST API backend powering a curated developer learning platform — featuring dual-guard JWT authentication, RBAC, email verification with OTP, session-based view tracking, and a full content management system.

---

## Business Problem

The modern developer learning journey is fragmented across dozens of platforms. Developers, especially those early in their careers, struggle to find curated, trustworthy learning resources, understand which AI tools are worth investing time in, or identify structured paths to follow without guidance.

**DevAura** addresses this by providing a centralized platform where the team curates and organizes:

- **Learning Tracks** — structured multi-topic roadmaps for various development disciplines
- **Developer Resources** — vetted links to courses, documentation, and tools, grouped by category
- **AI Tool Directory** — a categorized index of AI-powered tools for developers

The platform serves two distinct audiences through a single backend: **end users** who consume the curated content via a public website, and **administrators** who manage all content through a protected dashboard.

---

## Solution

This repository is the **Laravel 10 REST API backend** that powers the DevAura platform. It exposes two separate API surfaces — one for the public-facing website and one for the administrative dashboard — each protected by its own JWT authentication guard.

The backend was built as a graduation project and has since been cleaned, security-audited, and prepared for public release as a portfolio demonstration of production-grade Laravel engineering.

---

## Features

### Public Website API (`/api/website/...`)

- User registration with OTP email verification (6-digit code, 15-minute TTL)
- JWT-based login and token refresh
- Google OAuth social login integration
- Password reset via tokenized email link
- Profile management (avatar upload, password change)
- Paginated learning tracks with slug-based routing
- Paginated resources with category filtering
- Session-based view tracking (deduplicates repeated views per session)
- Toggle-like for learning tracks and resources (authenticated users)
- User favorites (liked resources + liked tracks)
- Anonymous suggestion submission

### Admin Dashboard API (`/api/dashboard/...`)

- Separate admin authentication (JWT guard `api`)
- Fine-grained RBAC via **Spatie Laravel Permission**
- Full CRUD for: AI Tools, AI Tool Categories, Learning Tracks, Resources, Resource Categories, Team Members
- Admin user management with role assignment
- Website user listing, inspection, and deletion
- Suggestion inbox with status workflow (pending → accepted / rejected)
- Analytics summary endpoint: counts, registration growth, suggestion breakdown, resources by category

---

## Architecture Overview

```mermaid
graph TD
    Client["Client (Website / Dashboard SPA)"]

    subgraph Laravel_API["Laravel 10 API"]
        Router["Route Layer — routes/api.php"]
        MW["Middleware Stack — CORS · Throttle · JWT Auth · RBAC"]
        Auth["Auth Controllers — AuthController · WebsiteAuthController · PasswordResetController"]
        Dashboard["Dashboard Controllers — Users · Resources · Tracks · AI Tools · Teams · Suggestions · Summary"]
        Web["Website Controllers — Resources · Tracks · AI Tools · Suggestions"]
        Models["Eloquent Models — User · WebsiteUser · Resource · LearningTrack · AiTool · Team · Suggestion"]
        DB[("MySQL")]
        Storage["File Storage — public/uploads"]
        Mail["Mail Service — SMTP / Mailpit"]
    end

    Client -->|HTTP/JSON| Router
    Router --> MW
    MW --> Auth
    MW --> Dashboard
    MW --> Web
    Auth --> Models
    Dashboard --> Models
    Web --> Models
    Models --> DB
    Auth --> Mail
    Dashboard --> Storage
    Web --> Storage
```

---

## Technology Stack

| Layer          | Technology                       | Purpose                                          |
| -------------- | -------------------------------- | ------------------------------------------------ |
| Framework      | Laravel 10                       | Application core, routing, ORM, middleware       |
| Language       | PHP 8.1+                         | Type-safe, modern PHP                            |
| Authentication | `php-open-source-saver/jwt-auth` | Stateless JWT for two independent guards         |
| Authorization  | `spatie/laravel-permission`      | Role and permission management for the dashboard |
| Social Auth    | `laravel/socialite`              | Google OAuth integration                         |
| HTTP Client    | GuzzleHTTP 7                     | External HTTP calls                              |
| Database       | MySQL 8                          | Primary relational store                         |
| Mail           | Laravel Mail + Notifications     | OTP email verification, password reset           |
| File Storage   | Local disk (`public/uploads`)    | Avatar and media uploads                         |
| Dev Tools      | Laravel Sail, Pint, Ignition     | Docker, code style, error reporting              |

---

## System Design

### Application Layers

```
┌─────────────────────────────────────────────────────────┐
│                      Route Layer                         │
│  routes/api.php — two top-level prefixes                 │
│  /api/website      → public consumer API                 │
│  /api/dashboard    → protected admin API                 │
└──────────────────────────┬──────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────┐
│                   Middleware Layer                        │
│  HandleCors · ThrottleRequests (60 req/min)              │
│  auth:api (admin) · auth:website (public user)           │
│  permission (Spatie, JSON-first responses)               │
└──────────────────────────┬──────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────┐
│                  Controller Layer                         │
│  app/Http/Controllers/                                   │
│  ├── Auth/          Registration, login, reset           │
│  ├── Dashboard/     CRUD + admin operations              │
│  └── Web/           Public content consumption           │
└──────────────────────────┬──────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────┐
│                   Model Layer                            │
│  Eloquent models with:                                   │
│  - $fillable / $hidden / $casts                          │
│  - Computed $appends (image_url, views_count, is_liked)  │
│  - Local query scopes for filtering                      │
│  - Relationship definitions                              │
└──────────────────────────┬──────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────┐
│                  Database Layer                          │
│  MySQL with foreign keys and composite indexes           │
│  20 migrations covering the full domain schema           │
└─────────────────────────────────────────────────────────┘
```

---

## API Overview

### Authentication Endpoints

| Method | Endpoint                           | Description             |
| ------ | ---------------------------------- | ----------------------- |
| `POST` | `/api/login`                       | Admin dashboard login   |
| `POST` | `/api/refresh`                     | Refresh admin JWT       |
| `POST` | `/api/website/register`            | Register a website user |
| `POST` | `/api/website/verify-email`        | Verify 6-digit OTP code |
| `POST` | `/api/website/resend-verification` | Resend OTP              |
| `POST` | `/api/website/login`               | Website user login      |
| `POST` | `/api/website/forgot-password`     | Initiate password reset |
| `POST` | `/api/website/verify-reset-token`  | Validate reset token    |
| `POST` | `/api/website/reset-password`      | Apply new password      |

### Website — Public Content

| Method | Endpoint                                   | Auth Required | Description                |
| ------ | ------------------------------------------ | ------------- | -------------------------- |
| `GET`  | `/api/website/learning-tracks`             | Optional      | Paginated track list       |
| `GET`  | `/api/website/learning-tracks/{slug}`      | Optional      | Single track detail        |
| `POST` | `/api/website/learning-tracks/{slug}/view` | —             | Record session view        |
| `POST` | `/api/website/learning-tracks/{slug}/like` | Yes           | Toggle like                |
| `GET`  | `/api/website/resources`                   | Optional      | Paginated resource list    |
| `GET`  | `/api/website/resources/{slug}`            | Optional      | Single resource detail     |
| `POST` | `/api/website/resources/{slug}/view`       | —             | Record session view        |
| `POST` | `/api/website/resources/{slug}/like`       | Yes           | Toggle like                |
| `GET`  | `/api/website/ai-tools`                    | —             | AI tools list              |
| `GET`  | `/api/website/getAllAiCategories`          | —             | AI tool categories         |
| `GET`  | `/api/website/team`                        | —             | Team members               |
| `POST` | `/api/website/suggestions`                 | —             | Submit suggestion          |
| `GET`  | `/api/website/me`                          | Yes           | Authenticated user profile |
| `GET`  | `/api/website/favorites`                   | Yes           | Liked content              |

### Admin Dashboard

All dashboard routes require the `auth:api` guard **and** the matching Spatie permission.

| Resource            | Endpoints                                                          |
| ------------------- | ------------------------------------------------------------------ |
| Users               | `GET/POST /dashboard/user` · `GET/PUT/DELETE /dashboard/user/{id}` |
| Roles               | Full CRUD                                                          |
| Permissions         | Full CRUD                                                          |
| AI Tools            | Full CRUD + `GET /getAllAiCategories`                              |
| AI Tool Categories  | Full CRUD                                                          |
| Learning Tracks     | Full CRUD                                                          |
| Resources           | Full CRUD                                                          |
| Resource Categories | Full CRUD + `GET /getAllResourceCategories`                        |
| Teams               | Full CRUD                                                          |
| Website Users       | `GET /webusers` · `GET /webusers/{id}` · `DELETE /webusers/{id}`   |
| Suggestions         | `GET/PATCH/DELETE /suggestions/{id}`                               |
| Summary             | `GET /summary` — analytics payload for charts                      |

---

## Authentication & Authorization

### Dual-Guard JWT Architecture

Two completely independent JWT guards eliminate any possibility of cross-contamination between admin and public user sessions:

| Guard     | Model         | Route Prefix     | Token Claims                        |
| --------- | ------------- | ---------------- | ----------------------------------- |
| `api`     | `User`        | `/api/dashboard` | Standard JWT                        |
| `website` | `WebsiteUser` | `/api/website`   | `+ type: website_user, email, name` |

### Registration & Email Verification Flow

```mermaid
sequenceDiagram
    participant C as Client
    participant API as Laravel API
    participant DB as Database
    participant Mail as SMTP

    C->>API: POST /api/website/register
    API->>API: Validate (name, email, password strength regex)
    API->>DB: INSERT website_users (email_verified_at = null)
    API->>DB: INSERT email_verification_tokens (6-digit OTP, 15min TTL)
    API->>Mail: Send VerifyEmailNotification
    API-->>C: 201 {requires_verification: true}

    C->>API: POST /api/website/verify-email {email, token}
    API->>DB: DELETE expired tokens
    API->>DB: SELECT token WHERE email AND token match
    API->>DB: UPDATE email_verified_at = NOW()
    API->>DB: DELETE verification token
    API-->>C: 200 {token: JWT}
```

### Password Reset Flow

```mermaid
sequenceDiagram
    participant C as Client
    participant API as Laravel API
    participant DB as Database
    participant Mail as SMTP

    C->>API: POST /api/website/forgot-password {email}
    API->>DB: Lookup WebsiteUser (silently succeed if not found)
    API->>DB: DELETE old password_reset_tokens for email
    API->>DB: INSERT hashed token
    API->>Mail: Send ResetPasswordMail (FRONTEND_URL + token)
    API-->>C: 200 (always — prevents user enumeration)

    C->>API: POST /api/website/verify-reset-token {email, token}
    API->>DB: Verify hash, check 60-min expiry
    API-->>C: 200 {valid: true}

    C->>API: POST /api/website/reset-password {email, token, password}
    API->>DB: Verify token, update password hash, delete token
    API-->>C: 200 {message: "Password updated"}
```

### Role-Based Access Control (Dashboard)

Every dashboard controller constructor binds Spatie permissions to specific HTTP actions:

```php
// From AiToolsController — all dashboard controllers follow this pattern
public function __construct()
{
    $this->middleware('permission:view aiTools')->only('index');
    $this->middleware('permission:add aiTool')->only('store');
    $this->middleware('permission:edit aiTool')->only('update');
    $this->middleware('permission:delete aiTool')->only('destroy');
}
```

A custom `CheckPermissionApi` middleware intercepts permission failures and returns a structured JSON 403 response — not an HTML redirect — keeping the API contract clean for frontend clients.

---

## Database Design

### Entity Relationship Overview

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email
        string password
    }

    website_users {
        bigint id PK
        string name
        string email
        string password "nullable for Google users"
        string google_id
        string provider
        string avatar
        string phone
        enum status
        timestamp email_verified_at
        timestamp last_login_at
    }

    email_verification_tokens {
        bigint id PK
        string email
        string token "6-digit OTP"
        timestamp expires_at
    }

    ai_tool_categories {
        bigint id PK
        string name
    }

    ai_tools {
        bigint id PK
        bigint ai_tool_category_id FK
        string name
        string image
        string link
    }

    learning_tracks {
        bigint id PK
        string name
        string slug
        string image
        text description
        json topics
    }

    track_views {
        bigint id PK
        bigint learning_track_id FK
        string session_id
        string ip_address
        text user_agent
        timestamp viewed_at
    }

    track_likes {
        bigint id PK
        bigint website_user_id FK
        bigint learning_track_id FK
    }

    resource_categories {
        bigint id PK
        string name
    }

    resources {
        bigint id PK
        bigint category_id FK
        string name
        string slug
        string image
        json resources_data
    }

    resource_views {
        bigint id PK
        bigint resource_id FK
        string session_id
        string ip_address
        text user_agent
        timestamp viewed_at
    }

    resource_likes {
        bigint id PK
        bigint website_user_id FK
        bigint resource_id FK
    }

    suggestions {
        bigint id PK
        string name
        string email
        string subject
        text suggestion
        enum status "pending|accepted|rejected"
    }

    teams {
        bigint id PK
        string name
        string image
        string job
    }

    ai_tool_categories ||--o{ ai_tools : "has many"
    resource_categories ||--o{ resources : "has many"
    learning_tracks ||--o{ track_views : "has many"
    learning_tracks ||--o{ track_likes : "has many"
    resources ||--o{ resource_views : "has many"
    resources ||--o{ resource_likes : "has many"
    website_users ||--o{ track_likes : "has many"
    website_users ||--o{ resource_likes : "has many"
```

### Key Design Decisions

| Decision                                    | Rationale                                                                                                                                                                                         |
| ------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Separate `users` and `website_users` tables | Eliminates role-pollution. Admin accounts and public accounts have different lifecycles, auth flows, and attribute sets. A single users table with a `type` column would tangle permission logic. |
| `resources_data` as JSON column             | Resources contain a variable-length list of sub-links (Course, Documentation, Tool). JSON avoids an over-normalized pivot table for content that is always read with its parent.                  |
| `topics` as JSON on `learning_tracks`       | Topics are always queried with their parent track. Storing them inline removes a JOIN and simplifies the CRUD surface without sacrificing query flexibility.                                      |
| Session-ID-based view deduplication         | One session ID = one counted view per content item. Mirrors large-platform view deduplication and is enforced at the model layer so controllers stay thin.                                        |
| Composite unique index on likes             | `(website_user_id, resource_id)` enforces idempotent likes at the database level, eliminating the need for application-layer duplicate checking.                                                  |
| Slug auto-generation via model boot         | Slugs are derived from `name` on create/update in the model's `boot()` method. The API consumer never supplies slugs, reducing client error surface.                                              |

---

## Folder Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   │   ├── AuthController.php           # Admin login / logout / refresh / change-password
│   │   │   ├── WebsiteAuthController.php    # Registration, OTP, profile, social login
│   │   │   └── PasswordResetController.php  # Forgot / verify-token / reset
│   │   ├── Dashboard/
│   │   │   ├── AiToolCategoryController.php
│   │   │   ├── AiToolsController.php
│   │   │   ├── LearningTrackController.php
│   │   │   ├── PermissionController.php
│   │   │   ├── ResourceCategoryController.php
│   │   │   ├── ResourceController.php
│   │   │   ├── RoleController.php
│   │   │   ├── SuggestionController.php
│   │   │   ├── SummaryController.php        # Analytics aggregation
│   │   │   ├── TeamController.php
│   │   │   ├── UserController.php
│   │   │   └── WebsiteUsersController.php
│   │   └── Web/
│   │       ├── AiToolWebController.php
│   │       ├── LearningTrackWebController.php
│   │       ├── ResourceWebController.php
│   │       └── SuggestionWebController.php
│   ├── Middleware/
│   │   └── CheckPermissionApi.php           # JSON-first Spatie permission gate
│   └── Kernel.php
├── Mail/
│   ├── ResetPasswordMail.php
│   └── VerifyEmailMailable.php
├── Models/
│   ├── User.php                             # Admin — implements JWTSubject
│   ├── WebsiteUser.php                      # Public user — JWT + OAuth + filter scopes
│   ├── AiTool.php
│   ├── AiToolCategory.php
│   ├── EmailVerificationToken.php           # OTP with expiry helpers
│   ├── LearningTrack.php                    # View/like tracking + slug
│   ├── Resource.php                         # View/like tracking + auto-slug via boot()
│   ├── ResourceCategory.php
│   ├── ResourceLike.php
│   ├── ResourceView.php
│   ├── Suggestion.php
│   ├── Team.php
│   ├── TrackLike.php
│   └── TrackView.php
├── Notifications/
│   └── VerifyEmailNotification.php          # OTP delivery
└── Providers/
    ├── AuthServiceProvider.php
    └── RouteServiceProvider.php             # Rate limiter: 60 req/min per user/IP

config/
├── auth.php       # Two JWT guards: api + website
├── cors.php       # Env-driven allowed origins (CORS_ALLOWED_ORIGINS)
└── jwt.php        # TTL, refresh, blacklist configuration

database/
├── migrations/    # 20 migrations, fully reversible
└── seeders/
    ├── UserSeeder.php       # Admin user (credentials from .env)
    └── TestUserSeeder.php   # Sample website user for local testing

routes/
└── api.php        # All routes — public, website-auth, dashboard
```

---

## Installation

### Prerequisites

- PHP 8.1+
- Composer 2.x
- MySQL 8.0+
- A local mail catcher ([Mailpit](https://github.com/axllent/mailpit) recommended)

### Step-by-Step Setup

```bash
# 1. Clone the repository
git clone https://github.com/aymanbismail/DevAura-Backend.git
cd DevAura-Backend

# 2. Install PHP dependencies
composer install

# 3. Copy environment file
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Generate JWT secret
php artisan jwt:secret

# 6. Edit .env — set DB credentials, MAIL settings, and FRONTEND_URL
#    At minimum configure: DB_DATABASE, DB_USERNAME, DB_PASSWORD, FRONTEND_URL

# 7. Create the database, then run migrations
php artisan migrate

# 8. Seed sample data (optional)
php artisan db:seed

# 9. Create storage symlink for file uploads
php artisan storage:link

# 10. Start the development server
php artisan serve
```

The API will be available at `http://localhost:8000/api`.

### Using Laravel Sail (Docker)

```bash
# Start Docker containers
./vendor/bin/sail up -d

# Run migrations
./vendor/bin/sail artisan migrate

# Generate secrets
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan jwt:secret
```

---

## Environment Variables

All variables are documented and explained in [`.env.example`](.env.example). Key variables:

| Variable               | Required | Description                                                |
| ---------------------- | -------- | ---------------------------------------------------------- |
| `APP_KEY`              | Yes      | Laravel application key — `php artisan key:generate`       |
| `JWT_SECRET`           | Yes      | JWT signing secret — `php artisan jwt:secret`              |
| `DB_*`                 | Yes      | MySQL connection credentials                               |
| `MAIL_*`               | Yes      | SMTP credentials (use Mailpit locally)                     |
| `FRONTEND_URL`         | Yes      | Frontend base URL — used to construct password-reset links |
| `CORS_ALLOWED_ORIGINS` | Yes      | Comma-separated list of permitted frontend origins         |
| `GOOGLE_CLIENT_ID`     | No       | Google OAuth credentials (optional — for social login)     |
| `GOOGLE_CLIENT_SECRET` | No       | Google OAuth secret                                        |
| `AWS_*`                | No       | S3 credentials (optional — defaults to local disk storage) |
| `ADMIN_SEED_*`         | No       | Override default seeder values for the admin user          |

---

## Portfolio Mode

This repository is in **portfolio mode**. The following production-specific values have been sanitized before public release:

| Item                            | Status          | Action Taken                                                   |
| ------------------------------- | --------------- | -------------------------------------------------------------- |
| Production database credentials | ✅ Removed      | `.env` is git-ignored; `.env.example` uses placeholders        |
| Real admin email in seeder      | ✅ Removed      | `UserSeeder` now reads `ADMIN_SEED_*` env vars                 |
| Hardcoded Vercel production URL | ✅ Replaced     | Was `dev-aura-two.vercel.app`; now uses `FRONTEND_URL` env var |
| Google OAuth secrets            | ✅ Removed      | Client ID/secret are empty in `.env.example`                   |
| CORS hardcoded origins          | ✅ Externalized | Driven by `CORS_ALLOWED_ORIGINS` env var                       |
| JWT secret                      | ✅ Removed      | Generate locally with `php artisan jwt:secret`                 |

The full feature implementation is preserved and reviewable. The application runs locally with only a `.env` file configured.

---

## Security Considerations

### Authentication Design

- **Dual JWT guards** — Admin and public users are completely isolated at the auth layer. A compromised website user token cannot be used on dashboard endpoints.
- **Token invalidation on logout** — `JWTAuth::invalidate()` blacklists the token server-side immediately on logout, before its natural expiry.
- **OTP expiry** — Email verification tokens expire after 15 minutes and are purged on each verification attempt.
- **User enumeration prevention** — The `forgotPassword` endpoint always returns HTTP 200 regardless of whether the email exists in the system.
- **Google OAuth / password isolation** — The system detects Google-sourced accounts (`provider = 'google'`) and blocks them from the email password reset flow to prevent account hijacking.

### Authorization Design

- **Route-level permission enforcement** — Every dashboard controller constructor binds `permission:{action}` middleware per HTTP verb.
- **JSON-first 403 responses** — The custom `CheckPermissionApi` middleware returns structured JSON, not HTML redirects, on authorization failure.
- **Rate limiting** — Laravel's default throttle middleware (60 req/min per user ID or IP) applies globally to all `api` routes.

### Data Protection

- **Password hashing** — All passwords use bcrypt via `Hash::make()` and the `'password' => 'hashed'` model cast.
- **`$hidden` serialization** — `password` and `remember_token` are excluded from all model JSON output.
- **Mass assignment protection** — All models define explicit `$fillable` arrays.
- **Upload validation** — File uploads are validated for MIME type (`image`), size (max 1 MB), and minimum pixel dimensions before storage.

---

## Scalability Considerations

| Concern       | Current State          | Recommended Evolution                                            |
| ------------- | ---------------------- | ---------------------------------------------------------------- |
| File Storage  | Local `public/uploads` | Migrate to S3 — env vars already scaffolded in `.env.example`    |
| Queue         | Synchronous            | Move email dispatch to `database` or `redis` queue workers       |
| Cache         | File-based             | Redis for shared cache in multi-server deployments               |
| Session       | File-based             | Redis for horizontal scaling                                     |
| Rate Limiting | 60 req/min globally    | Stricter per-route limits on auth endpoints (5 req/min on login) |
| Database      | Single MySQL node      | Read replica for analytics queries; connection pooling for scale |
| Media Serving | Direct from `public/`  | CDN with edge caching for uploaded images                        |

---

## Challenges & Solutions

### Challenge 1 — Dual Authentication Without Session Collision

**Problem**: A single Laravel API serving two user populations with different models, guards, and token claim requirements.

**Solution**: Configured two separate JWT guards (`api` for `User`, `website` for `WebsiteUser`) in `config/auth.php`. Both models implement the `JWTSubject` contract. `WebsiteUser::getJWTCustomClaims()` injects a `type: website_user` claim, allowing the backend to distinguish token origin without an additional DB lookup.

---

### Challenge 2 — Session-Based View Deduplication

**Problem**: Incrementing view counts on every page load inflates metrics and misrepresents actual engagement.

**Solution**: Each content item tracks views in a dedicated table (`track_views`, `resource_views`) keyed by `session_id`. Before recording a new view, `wasViewedInSession()` checks for an existing row with the same session. This mirrors large-platform view deduplication and is enforced at the model layer — controllers stay thin.

---

### Challenge 3 — Isomorphic Like State for Anonymous and Authenticated Users

**Problem**: The `is_liked` attribute must be `false` for unauthenticated users and accurately reflect the authenticated user's state within the same paginated response.

**Solution**: Controllers resolve the optional guard with `Auth::guard('website')->user()` without throwing. If a user is authenticated, their liked IDs are bulk-fetched in a single query and compared with `in_array` on the collection — eliminating N+1 queries. Anonymous requests get `false` injected across the entire collection.

---

### Challenge 4 — Permission-Gated JSON API (No HTML Redirects)

**Problem**: Spatie Laravel Permission's default middleware is designed for web applications and returns an HTML redirect on failure — breaking API clients that expect JSON.

**Solution**: Custom `CheckPermissionApi` middleware intercepts the permission check and returns a structured JSON 403 response. It is registered as an alias in `Kernel.php` and used across all dashboard controllers in place of Spatie's default.

---

## Performance Optimizations

- **Eager loading** — All index actions eager-load relationships (`with('category:id,name')`) to prevent N+1 queries on paginated responses.
- **`withCount()`** — View and like counts are computed by the database engine, not by loading full relationship collections into memory.
- **Selective column loading** — Eager loads use `with('relation:id,name')` to fetch only needed columns, reducing data transfer.
- **Composite indexes on likes** — `(website_user_id, resource_id)` unique composite indexes serve as both uniqueness constraints and covering indexes for toggle-like lookups.
- **Time-indexed view tables** — `viewed_at` and `(content_id, session_id)` are indexed for efficient deduplication and range-based analytics queries.
- **JSON data columns** — `resources_data` and `topics` eliminate JOIN operations for data always read with its parent record.
- **Inline expired token cleanup** — `EmailVerificationToken::deleteExpired()` runs on each verification attempt, keeping the table lean without a scheduled job.

---

## Future Improvements

- [ ] **API Resources / Transformers** — Replace direct `response()->json($model)` with Laravel API Resource classes for consistent, versioned response contracts
- [ ] **Rate limiting on auth endpoints** — Stricter throttle (5 req/min) on login, register, and forgot-password routes
- [ ] **Feature tests** — PHPUnit feature tests covering all auth flows and critical CRUD endpoints
- [ ] **S3 cloud storage** — Migrate file uploads from local disk, serve via CDN
- [ ] **Queue-based email** — Move mail dispatch to background queues with retry logic
- [ ] **Admin audit log** — Record who created/modified/deleted each content item
- [ ] **API versioning** — Prefix routes with `/v1/` to support non-breaking evolution
- [ ] **OpenAPI / Swagger** — Auto-generated API documentation from route definitions
- [ ] **Full-text search** — Meilisearch or Algolia integration for resources and learning tracks
- [ ] **Soft deletes** — Add `SoftDeletes` to content models for recoverable admin mistakes

---

## Learning Outcomes

Building DevAura reinforced and extended several engineering fundamentals:

**1. Dual-guard JWT in a single application** — Understanding how Laravel's auth providers, guards, and `JWTSubject` contracts interact to support multiple isolated user populations without session state.

**2. RBAC design trade-offs** — Choosing Spatie Laravel Permission over custom role tables and understanding how middleware-level permission checking differs from policy-level authorization.

**3. Database-level constraints as a defense layer** — Enforcing uniqueness (idempotent likes) and cascading deletes at the schema level rather than relying solely on application logic.

**4. N+1 prevention in paginated responses** — Recognizing the pattern early and applying `withCount()`, eager loading, and bulk ID lookups to maintain a constant query count regardless of page size.

**5. Security by design on auth endpoints** — Implementing user enumeration prevention, token expiry, token invalidation on logout, and OAuth/email flow isolation as first-class features, not afterthoughts.

---

## Author

**Ayman Ismail** — Backend Engineer

- Portfolio: [aymanismail.com](https://aymanismail.com)
- Email: [hi@aymanismail.com](mailto:hi@aymanismail.com)
- LinkedIn: [linkedin.com/in/aymanbismail](https://www.linkedin.com/in/aymanbismail/)
- GitHub: [github.com/aymanbismail](https://github.com/aymanbismail)

---

## License

This project is open source under the [MIT License](LICENSE).

You are free to use this repository as a reference, fork it for learning, or build upon it for your own projects. Attribution is appreciated but not required.

---

<p align="center">Built with Laravel 10 · PHP 8.1 · JWT · Spatie · MySQL</p>
