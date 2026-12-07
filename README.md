# Distant Learning

A PHP 8.1+ learning platform backed by PostgreSQL. It has no framework or Composer dependencies and can run on Render with a Supabase PostgreSQL database.

## Run locally

1. Create a PostgreSQL database and apply the schema:

   ```bash
   psql "$DATABASE_URL" -f database/schema.sql
   ```

2. Copy `.env.example` to `.env` and set your database connection. For a Supabase database, use its PostgreSQL connection string and include `sslmode=require`.

3. Start the PHP development server:

   ```bash
   php -S localhost:8000 -t public
   ```

4. Create an administrator account:

   ```bash
   php bin/create-admin.php you@example.com "Your Name"
   ```

   Enter a password of at least 10 characters when prompted.

## Deploy to Supabase and Render

1. Create a Supabase project. In **Project Settings → Database**, copy a PostgreSQL connection string. Use the direct connection host/port, or the session pooler if your network requires it; ensure the URL includes `sslmode=require`. Keep the database password private.
2. In the Supabase SQL Editor (or with `psql`), run `database/schema.sql` once against the new, empty database. This creates the tables and seed catalogue. This schema is PostgreSQL-specific; existing MySQL records are not automatically migrated.
3. In Render, choose **New → Blueprint**, connect this repository, and deploy using `render.yaml` (or create a Docker Web Service for this repository). The Docker image serves only `public/` and includes PHP's `pdo_pgsql` extension.
4. In the Render service environment, set `DATABASE_URL` to the Supabase PostgreSQL connection string. Render sets `RENDER_EXTERNAL_URL`; the app uses it for links unless you explicitly set `APP_URL`. Keep credentials in Render's environment settings—never commit them.
5. After deployment, open the Render Shell and create the administrator:

   ```bash
   php bin/create-admin.php admin@example.com "Site Admin"
   ```

   Type a strong password when prompted. The health endpoint is `/health.php`.

### Environment variables

- `DATABASE_URL` — PostgreSQL URL, for example `postgresql://postgres:<password>@<host>:5432/postgres?sslmode=require`.
- `APP_ENV` — set to `production` on Render.
- `APP_URL` — optional override; Render's `RENDER_EXTERNAL_URL` is used when omitted.

Alternatively, configure separate `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `DB_SSLMODE` values. The default SSL mode is `require`.

## Structure

```
config/app.php        settings + navigation map
src/bootstrap.php     environment, sessions and autoload
src/Auth.php          registration, sign-in, roles and guardian consent
src/Database.php      PostgreSQL PDO connection and query helpers
templates/            shared page templates
public/               web document root and PHP pages
bin/create-admin.php  CLI administrator setup
 database/schema.sql  PostgreSQL tables, constraints and seed data
Dockerfile            Render PHP/Apache image
render.yaml           Render Blueprint configuration
```

Placeholder pages (learn, tutor, games, community, live, challenges, profile) use `templates/coming_soon.php`; replace each as features are built.
