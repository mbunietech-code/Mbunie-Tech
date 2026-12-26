# Deployment ya mt.co.tz (Hostinger)

`main` -> GitHub Actions inajenga Angular na Laravel -> tawi `deploy` -> Hostinger `public_html/mbunietech`.

## Mara ya kwanza

1. **PHP:** hPanel -> Advanced -> PHP Configuration: chagua **8.4** au zaidi.
2. **Database:** hPanel -> Databases: unda MySQL database na mtumiaji.
3. **Merge** tawi hili kwenda `main`, subiri Actions "Build for Hostinger" imalizike. Tawi `deploy` litatokea.
4. **hPanel -> Git:** badilisha tawi kutoka `main` kwenda `deploy`, install directory `public_html/mbunietech`, kisha deploy. Halafu weka faili `deploy/root.htaccess` kama `public_html/.htaccess` (kwa mkono, File Manager); ikiwepo ya zamani, ibadilishe jina kwanza.
5. **`.env`:** kwenye File Manager nakili `public_html/mbunietech/laravel/.env.example` iwe `public_html/mbunietech/laravel/.env`, kisha weka:

   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://mt.co.tz
   SITE_URL=https://mt.co.tz
   LOG_LEVEL=warning
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD=...
   SESSION_SECURE_COOKIE=true
   QUEUE_CONNECTION=sync
   SSO_SHARED_SECRET=...
   ```

   Weka pia MAIL_* za kweli, vinginevyo email haziendi. Usiweke `.env` kwenye GitHub.
6. **SSH** (hPanel -> SSH Access):

   ```
   cd domains/mt.co.tz/public_html/mbunietech/laravel
   php artisan key:generate --force
   php artisan migrate --force
   php artisan app:create-admin
   ```

## Kila siku

Merge kwenda `main`; Actions inajenga, Hostinger inachukua `deploy` (washa **Auto deployment** na uweke webhook yake kwenye GitHub -> Settings -> Webhooks).

- Mabadiliko ya database: endesha `php artisan migrate --force` kupitia SSH.
- **Usiendeshe `php artisan config:cache`**: itaharibu njia ya `uploads/`.
- Baada ya deploy ya pili, hakikisha `laravel/.env` na `uploads/` bado zipo, na uwe na backup.
- Kurasa za zamani za Blade (`/dashboard` n.k.) hazijafunguliwa; tovuti inatumia `/admin` ya Angular.
