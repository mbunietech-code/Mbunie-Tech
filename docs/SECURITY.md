# MbunieTech Security Checklist

This document records the security controls implemented across the public site,
the Laravel admin/workspace and the Django file-sharing platform, plus what must
be configured on the production server.

## Implemented in the codebase

### Authentication and sessions
- Public login is unified for clients and staff (`/api/auth/*`, session cookie).
  - Session ID is regenerated on login and registration, invalidated on logout.
  - Session cookie is `HttpOnly` and `SameSite=Lax` (Laravel defaults).
  - Login errors are generic and failed attempts are audited.
  - Client registration validates password strength (min 10, letters + numbers,
    confirmed), requires Terms/Privacy consent and uses a honeypot field.
  - Rate limits: register 5/min, login 6/min, client requests 10/min.
- Admin API uses the same hardened session plus CSRF and permission checks.
- Django API uses short-lived JWT access tokens (2h) with rotating/blacklisted
  refresh tokens; password reset uses expiry-limited OTP; login/reset/link
  endpoints are throttled.
- SSO between MbunieEduHub, Laravel admin and Django:
  - HS256 tokens signed with a shared secret stored only in `.env`.
  - Audience-scoped (`admin` or `files`), 90-second lifetime, issuer checked.
  - One-time use enforced with a `jti` replay cache in both Laravel and Django.
  - Tokens are removed from the address bar/history immediately after use.
  - Only MbunieEduHub `admin` and `super_admin` accounts may launch SSO.
  - Auto-provisioned accounts receive least-privilege mapped roles.

### Authorization and input handling
- Admin endpoints require `staff` + permission middleware (`perm:*`).
- Client portal endpoints require an active client account and can only read or
  create their own service requests.
- File sharing enforces role/branch/department/document classification rules on
  the server for every request.
- All writes validate type, length and allowed values; uploaded files check MIME
  type, extension and size, are stored outside the public web root and are
  downloaded only through authenticated controllers.
- Uploaded filenames are stripped of control characters and stored under random
  generated names.
- Output is escaped by Angular/Blade/Django templates; no unsafe HTML injection
  was found in the Angular apps.

### Transport, headers and cookies
- Laravel sends `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`,
  `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` and
  HSTS when the request is HTTPS. Auth/admin/client API responses are marked
  `Cache-Control: no-store, private`.
- Django sets `SECURE_CONTENT_TYPE_NOSNIFF`, `X_FRAME_OPTIONS=DENY`,
  `Referrer-Policy=same-origin`, `SameSite=Lax` cookies, `Secure` cookies
  outside DEBUG, HTTPS redirect + HSTS defaults outside DEBUG, and refuses to
  boot in production with the development `SECRET_KEY`.
- Frontends include a strict-origin referrer policy meta tag.

### Data and operations
- Database access for Laravel and file sharing uses a dedicated MySQL user
  (`mbunie_app`) limited to the `mbunie_main` database, not `root`.
- Tables use InnoDB with foreign keys.
- Files in the Django platform are encrypted at rest (AES-256-GCM); the key must
  be backed up separately from the database/media.
- Sensitive operations are written to audit logs (logins, failures, content
  publishing, applications, ideas, file sharing, service requests).

## Required production configuration

1. **HTTPS everywhere** and redirect HTTP → HTTPS at the web server/proxy.
2. **Laravel** (`backend/.env`):
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`
   - `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`
   - `DB_CONNECTION=mysql`, dedicated database user with a strong password
   - Real SMTP settings; never `MAIL_MAILER=log`
3. **Django** (`filesharing/.env`):
   - `DJANGO_DEBUG=false`, long random `DJANGO_SECRET_KEY`
   - `DJANGO_ALLOWED_HOSTS` and `DJANGO_CORS_ALLOWED_ORIGINS` restricted to the
     real domains
   - `DJANGO_SECURE_HSTS_SECONDS=31536000`, HSTS subdomains/preload if safe
   - Strong `DOCUMENT_ENCRYPTION_KEY` backed up offline
   - SMTP and Twilio credentials via environment secrets, never source control
4. **SSO**: identical `SSO_SHARED_SECRET` (64+ random bytes) on all three apps;
   production `SSO_ADMIN_URL` / `SSO_FILES_URL` pointing to HTTPS URLs.
5. **MySQL**: bind to localhost/private network, keep root locked down, take
   encrypted backups of the database plus `backend/storage/app/private`,
   `backend/public/uploads`, `filesharing/media` and `.env` secrets.
6. **Web server headers** for the static Angular builds (Apache/Nginx): add
   `Content-Security-Policy` (allow `'self'` and required inline styles/scripts),
   `X-Content-Type-Options`, `Referrer-Policy` and `X-Frame-Options`; serve only
   `dist/tech/browser` and Laravel's `public/`.
7. **Monitoring**: enable Laravel/Django error logging, failed-login alerts,
   disk/quota alerts and regular dependency updates (`npm audit`, `composer
   audit`, `pip list --outdated`).
