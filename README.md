# Online Document Sharing System (Cloudflare D1 Edition)

A secure, Docker-ready PHP web application for uploading, organizing, searching, and sharing documents with role-based access control — backed by **Cloudflare D1 (SQLite)** via the REST API and ready for one-click deployment on **Render**.

## Features

- **Cloudflare D1 (SQLite) Backend**: Parameterized REST API client (`includes/D1Client.php`) with atomic `batch()` execution, cURL + TLS stream fallback, and live `/health.php` check.
- **Role-Based Access Control**:
  - **Admin (`type = 1`)**: Manage all users (create/edit/view/delete with atomic document cascade) and manage/share all documents.
  - **User (`type = 2`)**: Self-register, manage own profile, upload/edit/search/share/delete own documents.
- **Secure Share Links**: Each document receives a cryptographically random 32-character hex `share_token` for `/share.php?id=<token>` and authorized file downloads via `/download.php?f=<file>&t=<token>`.
- **Multi-File Upload**: Drag-and-drop uploads via Dropzone with server-side extension, size (15 MB max), and MIME validation.
- **Rich Text Descriptions**: Summernote editor with server-side HTML sanitization to prevent stored XSS.
- **Search & DataTables**: Server-side SQLite search (`?q=`) plus client-side sorting and filtering.

## Demo Login Credentials

> Change these passwords immediately after deploying to production.

| Role  | Email               | Password   |
|-------|---------------------|------------|
| Admin | `admin@admin.com`   | `admin123` |
| User  | `jsmith@sample.com` | `jsmith123` |

## Security Highlights

- **Passwords**: Hashed with bcrypt (`password_hash` / `password_verify`).
- **SQL Injection Protection**: 100% parameterized `?` bindings via Cloudflare D1 REST API.
- **Authentication & RBAC**: Server-side session checks + admin role enforcement on every protected page and AJAX endpoint.
- **CSRF Protection**: Per-session CSRF tokens verified on all state-changing `POST` endpoints (`X-CSRF-Token` header or form field).
- **LFI & Path Traversal Protection**: Strict allowlist for `?page=` routing; `realpath()` containment and DB ownership verification on `download.php` and `remove_file`.
- **XSS Mitigation**: Output escaping with `htmlspecialchars()` and safe HTML tag/attribute sanitization for rich descriptions.
- **Hardened Sessions & Apache**: `HttpOnly`, `SameSite=Lax`, proxy-aware `Secure` cookies, plus `.htaccess` rules blocking `.env`, `schema.sql`, `includes/`, and PHP execution in `assets/uploads/`.

## Project Structure

```text
.
├── assets/                 # AdminLTE, plugins (jQuery, Bootstrap, DataTables, Dropzone, etc.), uploads
├── includes/
│   ├── D1Client.php        # Cloudflare D1 REST API client (parameterized + batch + ping)
│   ├── env.php             # .env loader (supports CF_* / API_TOKEN and CLOUDFLARE_* names)
│   └── security.php        # Sessions, CSRF, RBAC, escaping, HTML sanitization, upload guards
├── admin_class.php         # Backend action handlers
├── ajax.php                # CSRF-protected AJAX router
├── db_connect.php          # Central D1 bootstrap
├── document_list.php       # Document listing & search
├── download.php            # Authorized attachment download endpoint
├── edit_document.php       # Edit document wrapper
├── edit_user.php           # Admin edit user wrapper
├── footer.php              # Shared scripts & preloader auto-hide fallback
├── header.php              # Shared head, CSRF meta, non-blocking Google Fonts
├── health.php              # JSON health check endpoint (pings D1)
├── home.php                # Role-aware dashboard
├── index.php               # Main authenticated layout & allowlisted router
├── login.php               # Sign-in page
├── manage_user.php         # Account settings modal
├── modal_share_link.php    # Share URL generator modal
├── new_document.php        # Create/edit document form + Dropzone
├── new_user.php            # Admin create/edit user form
├── register.php            # Public self-registration page
├── share.php               # Public shared document viewer
├── sidebar.php             # Navigation sidebar
├── topbar.php              # Navigation header
├── user_list.php           # Admin user management list
├── view_document.php       # Document details & download grid
├── view_user.php           # Admin user details modal
├── schema.sql              # SQLite / Cloudflare D1 schema + seed data
├── Dockerfile              # PHP 8.2 Apache container for Render
├── render.yaml             # Render Blueprint configuration
├── .htaccess               # Apache hardening rules
└── .env.example            # Environment variable template
```

## Environment Variables

Copy `.env.example` to `.env` for local development (never commit `.env`):

```env
CF_ACCOUNT_ID=your_cloudflare_account_id
API_TOKEN=your_cloudflare_d1_api_token
CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
APP_ENV=production
```

`includes/env.php` also recognizes `CLOUDFLARE_ACCOUNT_ID`, `CLOUDFLARE_API_TOKEN`, `CF_API_TOKEN`, `CLOUDFLARE_D1_DATABASE_ID`, and `D1_DATABASE_ID`. Existing runtime environment variables (such as those set in Render) are never overwritten by `.env`.

## Database Setup (Cloudflare D1)

1. Create a D1 database in your Cloudflare dashboard.
2. Execute `schema.sql` against the database (via Wrangler CLI, Cloudflare Console, or the D1 REST API).
3. `schema.sql` contains no `BEGIN TRANSACTION`/`COMMIT` statements because Cloudflare D1 manages transactions automatically.

## Local Development

```bash
cp .env.example .env
# Edit .env with your Cloudflare D1 credentials
php -S 127.0.0.1:8000
```

Open `http://127.0.0.1:8000/health.php` to verify live D1 connectivity, then visit `http://127.0.0.1:8000/login.php`.

## Deploying on Render (Docker)

1. Push this repository to GitHub (`main` branch).
2. In Render, create a **New Web Service** from this repository (or use `render.yaml` Blueprint).
3. Choose **Docker** as the runtime and set **Health Check Path** to `/health.php`.
4. Under **Environment**, click **Add from .env** and paste your Cloudflare D1 credentials (`CF_ACCOUNT_ID`, `API_TOKEN`, `CF_D1_DATABASE_ID`, `APP_ENV=production`).
5. Deploy and verify `/health.php` returns `{"status":"ok","database":"connected"}`.

> **Note on Ephemeral Storage**: Render's free Docker filesystem is ephemeral. For permanent storage of newly uploaded files across redeploys, consider attaching a Render Disk mounted at `/var/www/html/assets/uploads` or integrating S3/R2 object storage.
