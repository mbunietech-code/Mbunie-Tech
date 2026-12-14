# MbunieTech Admin API: backend developer guide

The dashboard at `/admin` is finished on the front end (Angular, `src/app/admin/`).
It needs the JSON endpoints below. The client code that calls them is
`src/app/admin/admin-api.ts`; a runnable reference implementation of the shapes is
`tools/admin-mock/server.mjs`.

## 1. What already exists in `backend/` (Laravel)

Most of the logic is already written for the server-rendered admin. The new work is
mainly JSON controllers that reuse it.

| Need | Reuse |
|---|---|
| Public content and contact form | `PublicSiteController` (`GET /api/site`, `POST /api/contact`): already done |
| Content schema | `config/site.php` |
| Default content | `database/content/default-site.json` |
| Read, validate, publish, version | `App\Services\SiteContent` (`get`, `save`), `ContentVersion`, `SiteSection` |
| Picture upload | `WebsiteController::upload` (already returns JSON `{url}`) |
| Messages | `MessageController` (filters, export, update), `ContactMessage::STATUSES` |
| Users, roles, invitations | `AdminController`, `AccountService`, `Invitation::issue` |
| Sign-in rules | `AuthController::login` (active accounts only, session regeneration, audit) |
| Permissions and audit | `App\Support\Access`, `perm:` middleware, `App\Support\Audit` |

## 2. Conventions

- Base path: `/api/admin`. JSON in and out, except upload (`multipart/form-data`) and CSV export.
- Same origin as the website. In development `proxy.conf.json` forwards `/api` and `/uploads` to `http://127.0.0.1:8010`.
- **Authentication: session cookie** (`HttpOnly`, `SameSite=Lax`, `Secure` in production). No tokens in browser storage.
- **CSRF:** `GET /csrf` sets a readable `XSRF-TOKEN` cookie. The client sends it back as `X-XSRF-TOKEN` on every `POST`, `PUT` and `DELETE`. This is Laravel's standard behaviour.
- `routes/api.php` has no session or CSRF middleware by default. Register these routes with the `web` middleware group (prefix `api/admin`), or enable Sanctum's stateful API.
- Dates: ISO 8601 strings. Property names: `camelCase`, except the password body in 3.1.

### Errors

| Status | Meaning | Body |
|---|---|---|
| 401 | Not signed in (client returns to sign-in) | `{"message": "..."}` |
| 403 | Missing permission | `{"message": "..."}` |
| 404 | Unknown record or section | `{"message": "..."}` |
| 419 | CSRF mismatch or expired | `{"message": "..."}` |
| 422 | Validation | `{"message": "...", "errors": {"data.items.0.title": ["Name is required."]}}` |
| 429 | Rate limited | `{"message": "..."}` |

Content error keys must be the dotted field path starting with `data.`. `SiteContent::save` already produces exactly that.

## 3. Endpoints

### 3.1 Session

| Method and path | Body | Response | Notes |
|---|---|---|---|
| `GET /csrf` | | `204` + cookie | No sign-in needed |
| `POST /login` | `{email, password, remember}` | `200 {user}` | Wrong details: `422` on `email`. Throttle 6/min. Staff only |
| `GET /me` | | `200 {user}` or `401` | |
| `POST /logout` | | `204` | |
| `PUT /password` | `{current_password, password, password_confirmation}` | `204` | Throttle 6/min |

```json
{ "user": { "id": 1, "name": "Asha", "email": "asha@example.com",
  "permissions": ["website.manage", "messages.view", "messages.manage", "users.view", "users.manage", "roles.manage"] } }
```

`permissions` controls what the dashboard shows. The server must still check every request.

### 3.2 Dashboard

`GET /overview` (any signed-in staff). Return empty values for anything the user may not see.

```json
{
  "counts": { "newMessages": 3, "services": 6, "projects": 9, "products": 4 },
  "recentMessages": [ /* up to 5 Message objects */ ],
  "recentActivity": [ { "id": 10, "action": "website.published", "user": "Asha", "createdAt": "2026-12-03T08:00:00Z" } ]
}
```

### 3.3 Website content (permission `website.manage`)

| Method and path | Body | Response |
|---|---|---|
| `GET /schema` | | Schema (below) |
| `GET /content/{key}` | | Content |
| `PUT /content/{key}` | `{data}` | Content, or `422` |
| `GET /content/{key}/versions` | | `{versions: [{id, createdAt, user, note}]}`, newest first |
| `POST /content/{key}/versions/{id}/restore` | | Content. `404` if the version belongs to another key |
| `POST /content/{key}/reset` | | Content (defaults published) |
| `POST /media` | multipart field `file` | `201 {"url": "/uploads/abc.png"}`. PNG, JPG, WebP, max 3 MB |

Content:

```json
{ "key": "services", "data": { "items": [ ] }, "updatedAt": "2026-12-03T08:00:00Z", "updatedBy": "Asha" }
```

Schema is `config/site.php` serialised as JSON (see `tools/admin-mock/schema.json` for the full output):

```json
{ "siteUrl": "/", "groups": { "Whole website": ["brand", "..."] },
  "sections": { "services": { "label": "Services", "help": "...", "fields": { } } },
  "icons": ["arrowRight", "..."] }
```

Keep the order of object keys: it is the order on screen.

Field types: `text`, `textarea`, `email`, `link`, `image`, `color`, `number` (`min`, `max`),
`toggle`, `select` (`options`), `icon`, `slug` (`from`; generate when empty), `strings`
(array of strings), `group` (`fields`), `list` (`fields`, `item`, `title`).

Section keys: `brand`, `appearance`, `navigation`, `contact_info`, `whatsapp`, `footer`, `seo`,
`home`, `clients`, `why_us`, `process_steps`, `stats`, `testimonials`, `products`, `products_page`,
`services`, `services_page`, `projects`, `projects_page`, `project_detail`, `about`, `team`,
`milestones`, `core_values`, `approach`, `careers` (page toggle + wording), `ideas` (page toggle + wording), `contact_page`, `not_found`.

**Adding a new editable item later:** add it to `config/site.php` and `default-site.json`. The
dashboard draws it automatically. Showing it on the public website still needs front-end work.

`GET /api/site` must return the published content of all sections, without unpublished products.

### 3.4 Messages (`messages.view`; changes and export need `messages.manage`)

| Method and path | Query or body | Response |
|---|---|---|
| `GET /messages` | `status`, `q`, `page` (20 per page). No `status` means all except `spam` | Paged list of Message |
| `PUT /messages/{id}` | `{status, notes}` (`notes` max 5000) | Message |
| `GET /messages/export` | `status`, `q` | CSV download. Neutralise cells starting `= + - @` |

```json
{ "id": 1, "name": "Juma", "email": "juma@example.com", "service": "Cloud Solutions",
  "message": "...", "status": "new", "notes": null, "createdAt": "2026-12-03T08:00:00Z" }
```

`status`: `new`, `in_progress`, `replied`, `closed`, `spam`.

Paged list:

```json
{ "data": [ ], "meta": { "currentPage": 1, "lastPage": 3, "total": 52 } }
```

### 3.4b Applications and ideas (`messages.view`; changes need `messages.manage`)

Public endpoints (multipart form data, throttled):

- `POST /api/careers/apply` — `name, email, phone?, role, portfolio?, message, consent, website` (honeypot) + `cv` (PDF/DOC/DOCX, max 5 MB). Returns `404` while the `careers` content section has `enabled: false`. CVs are stored privately on the local disk.
- `POST /api/ideas/submit` — `name, email, phone?, category, title, description, consent, website` (honeypot) + optional `attachment` (PDF/image/DOC/DOCX, max 5 MB). Returns `404` while the `ideas` content section has `enabled: false`.

Admin endpoints:

| Method and path | Body | Response |
|---|---|---|
| `GET /applications?status=&q=&page=` | | Paged list of Application `{id, name, email, phone, role, portfolio, message, status, notes, cvName, createdAt}` |
| `PUT /applications/{id}` | `{status, notes}` | Application |
| `GET /applications/{id}/cv` | | Private CV download |
| `GET /ideas?status=&q=&page=` | | Paged list of Idea `{id, name, email, phone, category, title, description, status, notes, attachmentName, createdAt}` |
| `PUT /ideas/{id}` | `{status, notes}` | Idea |
| `GET /ideas/{id}/attachment` | | Private attachment download |

Statuses use the same set as messages: `new`, `in_progress`, `replied`, `closed`, `spam`.

### 3.4c Admin file sharing (`messages.view`; upload/delete need `messages.manage`)

Private admin-to-admin file sharing inside the dashboard:

| Method and path | Body | Response |
|---|---|---|
| `GET /files?q=&page=` | | Paged list of files shared with everyone, to you, or by you |
| `GET /files/recipients` | | Active staff accounts for the recipient picker |
| `POST /files` | multipart: `title`, `note?`, `recipient_id?`, `file` (max 20 MB) | `201` SharedFile |
| `GET /files/{id}/download` | | Private download, only for sender, recipient or all-staff files |
| `DELETE /files/{id}` | | `204`; only the uploader may remove a file |

### 3.5 Users

| Method and path | Permission | Body | Response |
|---|---|---|---|
| `GET /users?q=&page=` | `users.view` | | Paged list of Account (staff only) |
| `GET /roles` | `roles.manage` | | `{data: [{id, name}]}` |
| `POST /users` | `users.manage` | `{name, email}` | `201 {user, inviteLink}` |
| `POST /users/{id}/invite` | `users.manage` | | `{inviteLink}` (only while `invited`) |
| `PUT /users/{id}/status` | `users.manage` | `{status: "active" or "suspended"}` | Account |
| `PUT /users/{id}/roles` | `roles.manage` | `{roles: [1, 2]}` | Account |

```json
{ "id": 2, "name": "Neema", "email": "neema@example.com", "status": "invited",
  "roles": [ { "id": 2, "name": "Marketing" } ], "lastLoginAt": null }
```

Keep the existing rules: nobody changes their own roles or status, the last administrator
cannot be removed or suspended, and suspending ends that user's sessions.

## 4. Security requirements

1. Check permission on the server for every endpoint.
2. Rebuild saved content from the schema (as `SiteContent` does): drop unknown keys, reject `javascript:` links.
3. Uploads: verify the real file type, generate the file name, never accept SVG or executable files.
4. Throttle login, password change, upload and contact.
5. Write an audit event for sign-in, publish, restore, reset, upload, message change and user change.
6. Never return password hashes, tokens or the sender's IP address in these responses.

## 5. Deployment

- Serve the Angular build (`dist/tech/browser`) and fall back to `index.html` for unknown paths, so `/admin/...` works on reload.
- Route `/api/*` and `/uploads/*` to Laravel.
- The old Blade admin also has URLs under `/admin/` (`/admin/users`, `/admin/roles`, `/admin/settings`, `/admin/audit`). If both run on one domain, move the Blade admin to a subdomain or another prefix.
- The invitation link must open a page that exists (today: Laravel's `/invitation/{token}`), so route that path to Laravel or tell us to build the page.
- Do not deploy `tools/admin-mock/`.

## 6. Running it locally

Without a backend:

```sh
npm run mock-api    # terminal 1, port 8010, data kept in memory only
npm start           # terminal 2, then open http://localhost:4200/admin
```

The mock sign-in is `admin@example.test` / `demo-password`. With the real backend, stop the
mock and run Laravel on port 8010: `php artisan serve --port=8010`.

## 7. Done when

- [ ] Sign in, reload, sign out all work; a signed-out request returns `401`
- [ ] A request without the CSRF header is rejected
- [ ] Adding a service and publishing shows it on `/services` after reload
- [ ] An empty required field returns `422` and the dashboard highlights it
- [ ] Restore and reset work, and appear in the version list
- [ ] A picture upload returns a URL that loads
- [ ] A contact form submission appears under Messages
- [ ] A user without a permission gets `403` from that endpoint
