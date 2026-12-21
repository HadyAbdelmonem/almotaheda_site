# Deploying الصفا للتوريدات الكهربائية (Al Safa Electric) to InfinityFree

This is the exact procedure for the free InfinityFree account. It assumes no
SSH, no Composer and no `php artisan` on the server — everything that needs a
shell is done locally before uploading.

The rules below come from InfinityFree's own documentation, not from guessing:
their Laravel guide (forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578),
their 10 MB upload limit notice (forum.infinityfree.com/t/how-to-upload-big-files-archives/49305),
their cron-job shutdown announcement (forum.infinityfree.com/t/cron-job-feature-is-now-disabled/80495)
and their MySQL setup guide (forum.infinityfree.com/t/how-to-setup-a-new-mysql-database/49342).

---

## 0. What is already prepared

`deploy/infinityfree/prepare.sh` produced an upload tree with:

- `vendor/` installed with `--no-dev`, autoloader **unoptimized** and patched so
  no PHP file exceeds the host's 1 MB limit (see `patch-autoloader.php`);
- `laravel/tinker` removed (useless without a shell, and it pushed the
  autoloader over the limit);
- `public/build/` compiled assets (`npm run build` already run);
- `deploy/infinityfree/install.php` — a one-time installer that runs the
  migrations, the production seeders and creates the admin user through the
  browser. It is **not** copied into `public/`: upload it there by hand for the
  setup window and delete it right after (step 6);
- `.htaccess` for `htdocs/` (rewrites into `public/` and maps `/storage/`);
- `.env.example` with the production settings for this host.

Result: ~128 MB, ~15.7k files, largest PHP file ~436 KB.

---

## 1. Sign up (Hady)

- Email: the shop email address (not a personal one — it becomes the account
  login and receives the verification link).
- Password: chosen at signup.
- No credit card is required. Their homepage states "no credit card, no ads on
  your site, free forever".
- Email verification is required: the client area is inactive until the link in
  that email is clicked.
- Check the signup form for a captcha: the page is a JavaScript app, so it has
  to be looked at in a real browser before promising the exact steps.

## 2. Create the hosting account and subdomain

1. Client area → **Create Account**.
2. Pick a free subdomain (25+ extensions, e.g. `something.infinityfreeapp.com`)
   or attach a domain later.
3. Wait for the account to become active, then **Control Panel**.
4. In the control panel, enable **Free SSL** for the subdomain (needed for the
   `https://` in `APP_URL`; without it use `http://`).

## 3. Create the MySQL database

1. Control panel → **MySQL Databases**.
2. Under *New Database* type a short name (letters and numbers only) → **Create**.
3. Copy from *Current Databases*: **MySQL DB Name**, **MySQL User Name**,
   **MySQL Host Name** (looks like `sql123.infinityfree.com`, not `localhost`).
4. The database password is the **account password**: client area → the account
   → *Account Password* → **Show**.

## 4. Fill in `.env`

Locally, in the upload tree:

```bash
cp .env.example .env
```

Then set:

| Key | Value |
| --- | --- |
| `APP_KEY` | the key `prepare.sh` prints at the end (it is not written to any file) |
| `APP_URL` | `https://YOUR-SUBDOMAIN.infinityfreeapp.com` |
| `DB_HOST` | the MySQL Host Name from step 3 |
| `DB_DATABASE` | the MySQL DB Name |
| `DB_USERNAME` | the MySQL User Name |
| `DB_PASSWORD` | the account password |
| `INSTALL_KEY` | a long random string you choose |

Keep `APP_DEBUG=false`, `SESSION_DRIVER=file`, `CACHE_STORE=file`,
`QUEUE_CONNECTION=sync` — the host has no Redis and no background workers.

## 5. Upload

Use an FTP client (FileZilla, or Cyberduck on macOS). The control panel shows
the FTP host, username and password.

1. Connect and open the **`htdocs`** folder — that is the web root and it cannot
   be changed.
2. Upload **the contents of the upload tree** into `htdocs/` so that
   `htdocs/app`, `htdocs/public`, `htdocs/vendor`, `htdocs/.htaccess` and
   `htdocs/.env` all sit directly in `htdocs`.
3. Turn on showing hidden files in the FTP client — `.htaccess` and `.env` are
   dotfiles and are skipped silently otherwise.
4. Do **not** upload `node_modules` (it is not in the tree) and do not upload
   `database/database.sqlite`.

Notes:
- 15.7k files over FTP takes a while. Let it finish and re-check the file count
  when it stops.
- The host rejects PHP files over 1 MB **silently** (the file simply never
  appears). The build already guarantees the biggest PHP file is ~436 KB, but if
  something behaves like a missing class, compare the file count first.
- `storage/`, `bootstrap/cache/` must be writable. InfinityFree runs PHP as the
  account user, so this normally just works; if a page 500s with a permissions
  error, set those folders to 755/775 through the file manager.

## 6. Install through the browser (no SSH needed)

Upload `deploy/infinityfree/install.php` to `public/` **for this step only**.
It is not part of the normal upload tree any more.

Open, in this order:

1. `https://YOUR-SITE/install.php?key=YOUR-INSTALL-KEY`
   → shows environment checks and table counts. **Check `ext-bcmath: yes`** —
   the whole money layer is BCMath-based. If it says NO, stop and report it.
2. `...&action=migrate` → runs all migrations.
3. `...&action=seed` → production seeders: settings, shipping rates, category
   tree, brands, static pages. **No demo products, no demo orders.**
4. `...&action=admin&email=you@example.com` → creates the admin user and prints
   a generated password **once**. Log in at `/admin` and change it immediately.
5. `...&action=cache` → caches config, routes and views.
6. **Delete `public/install.php`** from the server and remove `INSTALL_KEY`
   from `.env`. Check `https://YOUR-SITE/install.php` answers 404 afterwards.

Products are added from `/admin` → الكتالوج → المنتجات. Images uploaded there
go to `storage/app/public` and are served through the `/storage/` rewrite rule,
so `php artisan storage:link` is never needed (the host has no symlinks).

## 7. Verify after deploy

- `/` loads with images (if images 404, the `storage/` rewrite rule is missing
  or out of order in `htdocs/.htaccess`).
- A product page opens, add to cart, checkout, and the order appears in
  `/admin` → الطلبات.
- Admin login works and a new product shows up on the storefront.
- `https://` works (SSL active) and `APP_URL` matches it exactly — image and
  asset URLs are built from `APP_URL`.

## 8. What cannot work on this host

- **Scheduled tasks**: cron was disabled platform-wide in August 2023 and they
  block workarounds. Anything that depends on `schedule:run` (automatic
  backups, alert evaluation, digests, e-invoice retries) will not run.
- **Queue workers**: `QUEUE_CONNECTION=sync` only.
- **`php artisan` from a shell**: everything is done through `install.php` or
  locally.
- **Email**: no mail service; `MAIL_MAILER=log` until an external SMTP provider
  is configured.
- **Uploads over 10 MB** per file (product images are far smaller, so fine).
- **Inode/CPU limits**: ~15.7k files is a lot for a free account. If the account
  hits a file-count limit, the first thing to drop is `maatwebsite/excel` +
  `phpoffice/phpspreadsheet` (catalog import/export in the admin).

## 9. Future changes

There is no way to run `migrate` after the fact. For a schema change: rebuild
with `prepare.sh`, upload the changed files, and either run `install.php`
again (with `action=migrate`) or export/import through phpMyAdmin. For content
changes (products, prices, pages) nothing needs re-uploading — that is what the
admin panel is for.
