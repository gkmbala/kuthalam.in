# Kuthalam.in — cPanel Install Guide
# Kuthalam.in — cPanel நிறுவல் வழிகாட்டி

Simple English steps. Tamil headings are given for each part.
எளிய ஆங்கிலப் படிகள். ஒவ்வொரு பகுதிக்கும் தமிழ் தலைப்பு உள்ளது.

Website: **kuthalam.in** · Contact: **info@kuthalam.in** · Facebook: **fb/kuthalampage**
Server needed: **cPanel + PHP 8 + MySQL**. No extra paid service needed.

---

## 0. Before you start / தொடங்குவதற்கு முன்

- Keep your cPanel login safe. **Never send passwords in chat/email.**
- Make sure SSL is active for kuthalam.in in cPanel → **SSL/TLS Status**.
  If SSL is not active yet, first run **AutoSSL**, wait until it shows green.
- PHP version: cPanel → **Select PHP Version** → choose **PHP 8.1 or 8.2**.
  Enable extensions: `pdo_mysql`, `json`, `mbstring`, `fileinfo` (usually already on).

## 1. Backup old site first / பழைய தளத்தை முதலில் காப்புப் பிரதி எடுக்கவும்

1. cPanel → **File Manager** → open `public_html`.
2. Select all old files → **Compress** → save as `old-site-backup.zip`.
3. Download that backup zip to your computer.
4. cPanel → **phpMyAdmin**: if you have an old database, select it → **Export** → save the `.sql` file.
5. Only after backup, continue. Do not delete the backup.

## 2. Create MySQL database / MySQL தரவுத்தளம் உருவாக்கவும்

1. cPanel → **MySQL Databases**.
2. Create database, example: `kuthalam` → full name becomes like `youruser_kuthalam`.
3. Create user, example: `kuthalam` → full name like `youruser_kuthalam`.
   Use a strong password. Save it in your password manager.
4. **Add user to database** → select the database + user → tick **ALL PRIVILEGES** → Make Changes.
5. Note down: database host = `localhost`, database name, database user, database password.

## 3. Upload files / கோப்புகளைப் பதிவேற்றவும்

1. cPanel → **File Manager** → open `public_html`.
2. If old site files are there and backup is done, move them to a folder like `old-backup/` or delete them.
   **Warning:** do not delete folders like `.well-known` (SSL) if present.
3. Click **Upload** → upload `kuthalam-in-server-package.zip`.
4. Right-click the zip in `public_html` → **Extract**.
5. After extract, you should see in `public_html`:
   `index.php`, `admin.php`, `install.php`, `lib.php`, `.htaccess`, `robots.txt`,
   `assets/`, `uploads/`, `private/`, `cron/`, `INSTALL-README.md`.
   If files are inside an extra folder, move them up into `public_html` directly.
6. Folder permission: `uploads/` should be writable by PHP (usually `755` works on cPanel;
   if gallery upload fails, try `775` for `uploads/` only).

## 4. Run installer / நிறுவியை இயக்கவும்

1. Open in browser: **https://kuthalam.in/install.php**
2. Enter database host `localhost`, database name, database user, database password.
3. Create your admin: username (example `balaji`) + strong password (minimum 10 characters).
   This is the **only** admin created now. Maximum 2 admins total.
4. Click **Install Kuthalam.in**.
5. Success page shows a **cron token**. Copy and save it safely.
6. **Delete `install.php` now** in cPanel File Manager. This is very important for security.
   The installer also locks itself, but deleting is safest.

## 5. Login to Admin / நிர்வாகியில் உள்நுழையவும்

- Admin URL only: **https://kuthalam.in/admin**
- There is **no Admin menu link** on the public website. Bookmark `/admin`.
- Login with the username/password you created in the installer.
- No public registration. No forgot-password page (for hacker protection).

Admin sections:
- **Content / Listings** — add/edit/delete temples, trains, bus, hospital, medical, grocery,
  shops, vendors, hotels, schools, banks, government, news, events, offers, banners.
  Tamil + English fields for every item.
- **💰 Paid / Contact** — show/hide commercial contact info by category.
  Emergency, hospital, government, temple, train, bus always show.
  Hidden listings show “Contact Admin” → info@kuthalam.in.
  Per-listing: Default / Show / Hide / Paid-Featured in the Content editor.
- **Site Settings** — contact email, contact mode (email only now; later mobile/WhatsApp),
  Facebook URL, hero title/text/image, announcement, gold rate.
- **About / Terms / Privacy** — edit legal pages in Tamil + English.
- **Hero & Gallery** — upload live Kuthalam pictures.
- **Enquiries** — read contact/Add Business enquiries, mark done, delete.
- **🔒 Security** — change password, see audit log.

## 6. Cron jobs for live refresh / நேரலை புதுப்பிப்புக்கான Cron

cPanel → **Cron Jobs** → add:

**Weather / AQI / gold refresh — every hour:**
```
0 * * * * /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/cron/refresh.php >/dev/null 2>&1
```
Replace `YOUR_CPANEL_USER` with your cPanel username.
If PHP path is different, use the path shown in cPanel → Cron Jobs examples,
or use the web URL cron (some hosts allow wget):
```
0 * * * * wget -q -O /dev/null "https://kuthalam.in/cron/refresh.php?token=YOUR_CRON_TOKEN"
```

**Gold rate morning/evening (optional, if you set a gold source URL in Admin):**
```
15 10,18 * * * /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/cron/refresh.php >/dev/null 2>&1
```
Note: cPanel server time may not be IST. Check cPanel time, or simply update
gold rate manually in Admin → Site Settings (morning/evening). Weather and sunrise
also load live in the visitor's browser from Open-Meteo (free, no key).

**Trains — honest note:** timetable times are real seeded data and admin-editable.
There is no free official Indian Railways timetable/live API to embed, so live running
status opens official **NTES** links on the Train page. If Indian Railways changes a
time, edit that train in Admin → Content (category train-ktm / train-mv / train-kmu).

## 7. Test checklist / சோதனைப் பட்டியல்

Check on mobile and desktop:

- [ ] https://kuthalam.in opens, hero temple photo shows, no black theme
- [ ] Tamil is default; tap **English** — whole site switches; tap **தமிழ்** — back to Tamil
- [ ] 5 main menus open with sub-menus
- [ ] Train page: KTM / MV / KMU tabs, search a train number, NTES link opens
- [ ] Bus page shows K1–K6 routes
- [ ] Navagraha page shows 9 temples
- [ ] Hospital/emergency numbers show; grocery/shop contact follows Paid/Contact setting
- [ ] Contact form: send a test enquiry → check Admin → Enquiries, and check info@kuthalam.in inbox
      (if email does not arrive, check spam; cPanel mail must be working for info@kuthalam.in)
- [ ] https://kuthalam.in/admin login works; wrong password 5 times locks for 15 minutes
- [ ] https://kuthalam.in/sitemap.xml opens; https://kuthalam.in/robots.txt opens
- [ ] `install.php` is deleted; opening it shows 404/locked
- [ ] Old backup zip is saved on your computer

## 8. Google Search Console / Google தேடல்

1. Go to Google Search Console → add property **kuthalam.in** (Domain property is best).
2. Verify using the DNS TXT record Google gives you (add it in cPanel → Zone Editor,
   or at your domain registrar if DNS is there).
3. After verification: **Sitemaps** → submit `sitemap.xml`.
4. **URL Inspection** → test `https://kuthalam.in/` → Request Indexing.
5. Optional: add Google Analytics later; then update Privacy Policy page in Admin.

## 9. Add second admin / reset password / இரண்டாவது நிர்வாகி

Only 1–2 admins. No public reset page.

Option A — cPanel Terminal (best):
```
cd ~/public_html
php private/create-admin.php secondadmin 'StrongPassword123'
```
Same command with an existing username resets that admin's password.

Option B — phpMyAdmin: ask a trusted developer; password must be stored as a
`password_hash` value, never plain text. Option A is safer and simpler.

## 10. Security checklist / பாதுகாப்புப் பட்டியல்

- [ ] `install.php` deleted after install
- [ ] Strong admin password (10+ characters, unique), cPanel password also strong + 2FA if available
- [ ] SSL active, site forces HTTPS
- [ ] `config.php`, `private/`, seed SQL are blocked from web access by `.htaccess`
- [ ] Uploads folder cannot run PHP scripts (`.htaccess` inside `uploads/`)
- [ ] Weekly backup: cPanel → Backup, or download `public_html` zip + database export
- [ ] Keep PHP on a supported 8.x version
- [ ] Never share admin/cPanel/database passwords in chat, email or WhatsApp

## 11. Troubleshooting / சிக்கல் தீர்வு

**White page / 500 error**
- Check PHP version is 8.1/8.2 and `pdo_mysql` is enabled.
- Temporarily check cPanel → **Errors** for the exact message.

**Installer says database connection failed**
- Re-check database name/user include your cPanel prefix, e.g. `youruser_kuthalam`.
- Confirm user was added to database with ALL PRIVILEGES.

**Clean URLs / pages show 404, home works**
- Confirm `.htaccess` is present in `public_html` (File Manager → Settings → Show Hidden Files).
- Ask hosting support: “Please enable mod_rewrite for my account.”

**Admin page 404**
- Confirm `admin.php` and `.htaccess` are in `public_html`. Open `https://kuthalam.in/admin.php` to test.

**Enquiry email not arriving**
- Enquiry is still saved in Admin → Enquiries.
- Check info@kuthalam.in mailbox exists in cPanel → Email Accounts, check spam,
  and ask hosting if PHP `mail()` is enabled. For best delivery, set up SPF/DKIM in
  cPanel → Email Deliverability.

**Gallery upload fails**
- Image must be JPG/PNG/WebP/GIF, under 5 MB. Set `uploads/` permission to `775` if needed.

**Gold/weather not updating**
- Weather loads live in browser; check internet/Open-Meteo.
- Gold: update manually in Admin, or set a reliable gold source URL + cron.
  Cron never overwrites gold with a doubtful number.

**HTTPS loop / site not secure**
- Activate AutoSSL first. If SSL is not ready, temporarily remove the 2 HTTPS-force
  lines in `.htaccess`, then add them back after SSL is green.

---

## Data included / உள்ளடக்கிய தரவு

Seed database imports all **298 items** from the approved website:
trains KTM 18 + MV 84 + KMU 52, Navagraha 9, nearby tourist 29, cinemas 8,
hospitals 10, medical shops 9, grocery 8, schools 9, bus routes incl. K1–K6,
temples, government, safety/emergency, news, events and banners, plus settings.
Hero photo: Sri Uthavedeeswarar Temple gopuram (`assets/temple-hero.jpg`).
Painted gallery images from the prototype are not in this package; upload your
live pictures in Admin → Hero & Gallery.

Contact for site visitors: **info@kuthalam.in** only (no mobile/WhatsApp shown).
Official Facebook only: **https://www.facebook.com/kuthalampage**.

Disclaimer is included on About/Terms and sensitive/travel pages in Tamil + English.

---

## 12. WSL + GitHub workflow / WSL + GitHub முறை

Balaji's workflow: test in local WSL → push to **private** GitHub repo →
deploy to cPanel server (cPanel Git, or manual upload of changed files only).

Full steps: **`GITHUB-WSL-README.md`** in this package.
Quick commands:

```bash
# WSL test
bash scripts/test-local.sh lint
php -S localhost:8080 router.php

# GitHub push
git add .
git commit -m "Describe your change"
git push
```

Safety: `.gitignore` stops `config.php`, `install.lock`, `uploads/` photos
and `.env` from going to GitHub. `private/seed.sql` is committed on purpose
(installer needs it, no secrets). Never overwrite `config.php`,
`install.lock` or `uploads/` photos on the live server, and never re-upload
`install.php` after first install.


## Free Tamil daily news feed (செய்திகள்)

Daily Tamil headlines are fetched free from Google News Tamil search feeds
(குத்தாலம், மயிலாடுதுறை, தஞ்சாவூர், நாகப்பட்டினம், திருவாரூர், காரைக்கால், தமிழ்நாடு)
plus verified Tamil publisher RSS (Oneindia Tamil, ABP Nadu).
Only headline, source, time and link are stored — full stories stay at the source.

- News page: `/news` with tabs குத்தாலம் / அருகில் மாவட்டங்கள் / தமிழ்நாடு / Local Admin News.
- Homepage shows a Daily News section (Kuthalam + nearby).
- Admin → **📰 News Feed**: add/edit/enable/disable sources, Refresh Now,
  hide/delete headlines, headlines-per-page and homepage count.
- Existing installs: run `private/migration-news-feed.sql` once in phpMyAdmin
  (safe to run again). Fresh installs get the tables from the installer seed.
- Hourly cron (cPanel → Cron Jobs), either the combined refresh:
  `0 * * * * /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/cron/refresh.php >/dev/null 2>&1`
  or news only:
  `5 * * * * /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/cron/news-refresh.php >/dev/null 2>&1`
- WSL test: `php cron/news-refresh.php` then open `http://localhost:8080/news`.
- Headlines older than 90 days are pruned automatically (Kuthalam headlines are sparse).
