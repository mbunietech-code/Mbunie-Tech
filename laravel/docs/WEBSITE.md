# Managing the public website

**Administration sidebar → Website → Website content** (needs `website.manage`;
held by default by System Administrator, Managing Director and Marketing).

| Group | What can be changed |
|---|---|
| Whole website | Company name, logo, accent colour, menu, contact details, social links, WhatsApp button, footer, tab titles and search description |
| Home page | Banner, section headings, show/hide each section, client names, reasons, process steps, numbers, testimonials |
| Products, services and work | Products, services, case studies and the wording around them |
| About page | Introduction, mission, vision, team, history, values, approach |
| Other pages | Contact form wording, "page not found" |

- **Publish changes** makes the section live. Visitors see it the next time they
  load the site. There is no separate draft or preview step.
- **History** keeps the last 30 versions of each section; any can be restored.
  **Reset to original** brings back the shipped wording.
- Lists can be added to, removed from and reordered. An unticked product is not
  sent to the public site at all.
- Pictures: PNG, JPG or WebP up to 3 MB. Replaced pictures stay on disk.

**Website → Messages** is the inbox for the Contact form (`messages.view`;
`messages.manage` to change status, add notes and export). Staff with access get
an in-app notification. **No email is sent**, so someone must check the inbox.

## Still fixed in code

Layout and design, the drawn illustrations, form field labels and validation
messages, small button labels ("Learn more", "View project", "Ask on WhatsApp",
"Ask about this product", "Visit product"), the "unknown project" screen, and the
number of menu pages. New pages need a developer.

## How it connects

The website asks `GET /api/site` before it starts and posts enquiries to
`POST /api/contact`. If the system cannot be reached it shows the last content
that browser received, otherwise the wording built into the website (including
the original example content, so keep the system available in production).

To make something new editable, change three places: `config/site.php`,
`database/content/default-site.json`, and the defaults in
`../src/app/data/page-content.data.ts` (plus the template that shows it).

## In development

Run the system on port 8010 (`serve-demo.cmd` for demo data, or
`php artisan serve --port=8010` for your own) and the website with `npm start`.
`proxy.conf.json` forwards `/api` and `/uploads`. Restart `npm start` after
changing that file.

## In production

Serve the built website (`dist/tech/browser`) and forward `/api` and `/uploads`
on the same domain to this application's `public/` folder, with all other paths
falling back to `index.html`. Run the system itself on its own address (for
example a subdomain) and set `SITE_URL` to the public website. Behind a reverse
proxy, configure Laravel's trusted proxies, or every visitor shares one address
and one contact-form rate limit. Include `public/uploads` in backups.
This production arrangement has not been tested on a server yet.

Search engines and social previews read `index.html` before the content loads, so
the title and description there are the built-in ones. Update `src/index.html`
when the company's description changes.
