# Bridge In – Confidential reporting MVP

MVP for the BRIDGE IN Fullstack challenge: internal confidential reporting for EU companies (managers create magic links; employees submit reports anonymously or confidentially).

## High-level architecture

```
┌─────────────────────────────────────────────────────────────────────────┐
│                           FRONTEND (React + Vite)                        │
├─────────────────────────────────────────────────────────────────────────┤
│  Manager flow                    │  Employee flow (no login)             │
│  • Login / Register              │  • Open magic link URL                 │
│  • Create / manage magic links   │  • Submit report (anon or with email) │
│  • List reports, update status   │  • See confirmation                   │
│  • View report detail            │                                        │
└──────────────────────────────────┴──────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                           API (Lumen / PHP)                              │
├─────────────────────────────────────────────────────────────────────────┤
│  Public:  POST /auth/register, /auth/login                               │
│           GET  /report/link/{token}   POST /report/submit                │
│  Auth:    GET  /auth/me  │  CRUD /magic-links  │  GET/PATCH /reports     │
└─────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────┐
│  DB: companies → users (managers); magic_links → reports                  │
│  Data segregation: reports filtered by company_id (via magic_links)       │
└─────────────────────────────────────────────────────────────────────────┘
```

## Tech stack

| Layer   | Choice    | Tradeoff |
|---------|-----------|----------|
| Backend | Lumen     | Lightweight API-only; auth via API token (no Passport/Sanctum for MVP). |
| Frontend| React + Vite | Fast dev UX; SPA with client-side routing. |
| Auth    | Bearer token in `users.api_token` | Simple; no refresh flow for MVP. |
| DB      | SQLite or MySQL | SQLite for zero-setup; MySQL for production. |
| Notifications | [Resend](https://resend.com) | Email to company managers when a new report is submitted. |

## How to run locally

### Prerequisites

- PHP 8.2+ (with extensions: pdo, mbstring, openssl, json)
- Composer
- Node.js 18+
- MySQL

### Backend (Lumen)

```bash
cd backend
cp .env.example .env
```

Edit `.env`:

- **MySQL:** set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
- **Email (Resend):** set `RESEND_API_KEY` (from [Resend](https://resend.com)) so managers receive an email when a new report is submitted. Optionally set `MAIL_FROM` (default `onboarding@resend.dev` for testing; use a verified domain in production).
- **Frontend URL:** set `FRONTEND_URL` (e.g. `http://localhost:5173`) so notification emails link correctly to the dashboard; optional, defaults to `http://localhost:5173`.

Generate app key (optional but recommended):

```bash
php -r "echo 'APP_KEY=base64:'.base64_encode(random_bytes(32)).PHP_EOL;" >> .env
```

Run migrations and serve:

```bash
php artisan migrate
php -S localhost:8000 -t public
```

API base: **http://localhost:8000**

### Frontend (React)

```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

App: **http://localhost:5173**

Ensure `VITE_API_URL=http://localhost:8000` in `frontend/.env` so the app talks to the Lumen API. Optionally set `VITE_APP_URL` (e.g. `http://localhost:5173`) so copied magic-link URLs use the correct base; if unset, the app uses the current origin.

### Quick test

1. Open http://localhost:5173 → redirects to login.
2. Register (name, email, password, company name) → dashboard.
3. Create a “Reporting link” → copy the URL.
4. Open that URL in an incognito window → submit a report (anonymous or with email).
5. Back in the manager dashboard, open “Reports” and update status / view detail.

## Project structure

```
bridge-in/
├── backend/          # Lumen API
│   ├── app/
│   │   ├── Http/Controllers/   # AuthController, MagicLinkController, ReportController
│   │   ├── Models/            # User, Company, MagicLink, Report
│   │   └── ...
│   ├── database/migrations/
│   └── routes/web.php
├── frontend/         # React SPA
│   ├── src/
│   │   ├── api.js             # API client
│   │   ├── context/AuthContext.jsx
│   │   └── pages/             # Login, Register, Dashboard, ReportForm, ReportView
│   └── ...
└── README.md
```

## Security (MVP)

- **Data segregation:** Reports are always scoped by the authenticated user’s `company_id` (via `magic_links.company_id`).
- **Public report form:** Only the magic link token is required; no auth. Token is long and unguessable.
- **Passwords:** Hashed with bcrypt (Lumen default).
- **CORS:** Enabled for the frontend origin (configurable via env).

## Tests

### Backend (PHPUnit)

Uses the same database as `.env` (e.g. MySQL). Each test runs inside a transaction and rolls back.

```bash
cd backend
./vendor/bin/phpunit
```

**Coverage:** Auth (register, login, me), Magic links (CRUD, company scoping), Reports (public submit, linkInfo, list/show/updateStatus, data segregation), and auth required for protected routes.

### Frontend (Vitest + React Testing Library)

```bash
cd frontend
npm run test        # watch mode
npm run test:run    # single run
```

**Coverage:** Login and Register (render, submit, error handling), Dashboard (header, links section, create link), ReportForm (loading, invalid link, valid form, success after submit).

## Implemented extras (from optional next steps)

- **Rate limiting on report submission:** Middleware `ThrottleReportSubmit` limits to 10 submissions per IP per 60 seconds (see `app/Http/Middleware/ThrottleReportSubmit.php`). Applied to `POST /report/submit` in `routes/web.php`.
- **Optional file attachment on reports:** Reports can include one attachment (PDF, JPG, PNG, DOC, DOCX; max 5 MB). Backend: migration adds `attachment_path` and `attachment_original_name` to `reports`; `ReportController::submit` accepts multipart/form-data and stores files under `storage/app/report-attachments/`. Managers download via `GET /reports/{id}/attachment` (auth + company-scoped). Frontend: optional file input in `ReportForm.jsx`; download button in `ReportView.jsx` when an attachment exists.
