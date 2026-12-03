# CodeWarmup

Aplikasi web latihan coding: soal dibuat AI dari deskripsi atau materi kuliah pengguna, jawaban dinilai di sandbox (Piston), lalu tiap percobaan direview AI. Dibuat untuk IT Competition 2026, subtema Pendidikan dan Literasi.

- Brand guide: [`docs/brand.md`](docs/brand.md). Token warna ada di `resources/css/app.css`, file sumber brand di `resources/brand/`.
- Logo dimuat dari CDN (`VITE_ASSETS_URL`) di `assets/logo/codewarmup-*.svg`. File sumbernya ada di `resources/brand/logo/`.

Dibangun di atas [hackathon-scaffold](https://github.com/idanfath/hackathon-scaffold) (remote `scaffold`). Dokumentasi scaffold ada di bawah.

---

## Key Features

- **Authentication & Security:**
    - Email/password authentication, registration, email verification, and password reset.
    - Social login (OAuth) via Laravel Socialite.
    - Account ban protection middleware (`EnsureNotBanned`).
    - Rate-limited authentication attempts and security measures.
- **User & Profile Suite:**
    - Role-based authorization (`User`, `Admin`).
    - User profile management.
    - Avatar pipeline: client-side image compression and deterministic SVG fallback avatar generator.
- **Notification Engine:**
    - Message inbox with pagination and category filtering.
    - Push toast notifications and category-based preferences.
    - Realtime broadcast listening via Laravel Echo.
- **End-to-End Type Safety & Developer Experience (DX):**
    - **Laravel Wayfinder:** Backend routes automatically generated as typed TypeScript functions (`@/routes` & `@/actions`).
    - **Enum Synchronizer:** PHP Backed Enums auto-synced to TypeScript const and type definitions (`php artisan enum:types`).
    - **Strict Architectural Boundaries:** Modular feature-based structure documented in [`AGENTS.md`](AGENTS.md).

---

## Tech Stack

- **Backend:** PHP 8.4+ / Laravel 13, SQLite / MySQL / PostgreSQL
- **Frontend:** Inertia.js v3, React 19, TypeScript
- **Styling & UI:** Tailwind CSS v4, Radix UI / Shadcn primitives, Lucide Icons
- **Realtime:** Laravel Echo, Reverb / Pusher Channels
- **Testing & Tooling:** Pest 4, Laravel Pint, ESLint 9, Prettier, Wayfinder
- **Package Managers:** `pnpm` (Node.js) & `composer` (PHP)

---

## Getting Started

```bash
composer install
pnpm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
pnpm build
```

Start the local development servers:

```bash
php artisan serve
php artisan queue:work
pnpm dev
```

---

## Useful Commands

### Sync Enums to TypeScript

```bash
php artisan enum:types
```

### Create a New Backed Enum

```bash
php artisan enum:make Status --values="draft,published,archived"
```

### Quality Assurance & Testing

```bash
php artisan test --compact    # run pest test suite
pnpm types:check              # run typescript typecheck
pnpm lint:check               # run eslint
pnpm format:check             # check code formatting
vendor/bin/pint --dirty       # check php formatting
```
