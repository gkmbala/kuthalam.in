# Kuthalam.in — WSL + GitHub + Server Guide
# Kuthalam.in — WSL + GitHub + சர்வர் வழிகாட்டி

Simple English steps. Tamil headings for each part.
எளிய ஆங்கிலப் படிகள். ஒவ்வொரு பகுதிக்கும் தமிழ் தலைப்பு உள்ளது.

**Your workflow / உங்கள் முறை:**

```
WSL (your computer, test)  →  GitHub (private repo)  →  cPanel server (live kuthalam.in)
```

Only code files go in git. Secrets and live data never go in git:
- `config.php` (database password) — **server + WSL only, never GitHub**
- `install.lock` — server/WSL only
- `uploads/` photos — server/WSL only
- Database content (Admin edits) — MySQL only, git never changes it
- `private/seed.sql` — **is** in git on purpose (installer needs it, no secrets inside)

---

## 1. WSL setup one time / WSL ஒரு முறை அமைப்பு

Open **Ubuntu** in WSL, then:

```bash
sudo apt update
sudo apt install -y git php8.2-cli php8.2-mysql php8.2-mbstring php8.2-xml mysql-server unzip curl
php -v
git --version
```

If `php8.2` is not found on your Ubuntu, use the default PHP:

```bash
sudo apt install -y git php-cli php-mysql php-mbstring php-xml mysql-server unzip curl
```

MariaDB also works instead of MySQL:

```bash
sudo apt install -y mariadb-server
```

Start MySQL and make it start when WSL opens (optional):

```bash
sudo service mysql start
# MariaDB: sudo service mariadb start
```

Set your git name/email one time:

```bash
git config --global user.name "Balaji"
git config --global user.email "info@kuthalam.in"
git config --global init.defaultBranch main
```

## 2. Put files in WSL / கோப்புகளை WSL-இல் வைக்கவும்

Keep the project inside WSL home, not in `/mnt/c/...` (faster + fewer permission problems):

```bash
mkdir -p ~/projects
cd ~/projects
unzip /mnt/c/Users/YOUR_WINDOWS_USER/Downloads/kuthalam-in-server-package.zip -d kuthalam.in
cd kuthalam.in
ls
```

You should see `index.php`, `admin.php`, `install.php`, `lib.php`, `router.php`,
`.gitignore`, `GITHUB-WSL-README.md`, `assets/`, `private/`, `uploads/`, `cron/`, `scripts/`.

## 3. Local database in WSL / உள்ளூர் தரவுத்தளம்

```bash
sudo service mysql start
sudo mysql
```

Inside MySQL, run (change the password):

```sql
CREATE DATABASE kuthalam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kuthalam'@'localhost' IDENTIFIED BY 'LocalTestPassword123';
GRANT ALL PRIVILEGES ON kuthalam.* TO 'kuthalam'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## 4. Test in WSL / WSL-இல் சோதனை

First check PHP syntax for all files:

```bash
bash scripts/test-local.sh lint
```

Then start the local server (router.php makes clean URLs, /admin and /sitemap.xml work):

```bash
php -S localhost:8080 router.php
# or: bash scripts/test-local.sh
```

Open in your Windows browser:

- Website: http://localhost:8080
- Installer first time: http://localhost:8080/install.php
  - DB host `localhost`, DB name `kuthalam`, DB user `kuthalam`, your local DB password
  - Create admin username + password (local only, different from live server)
- Admin: http://localhost:8080/admin
- Sitemap: http://localhost:8080/sitemap.xml
- Robots: http://localhost:8080/robots.txt

After local install, delete or rename local `install.php` only if you want;
`install.lock` already blocks it. **Do not commit `config.php` or `install.lock`**
— `.gitignore` already stops that.

**Local test checklist / உள்ளூர் சோதனை:**
- [ ] Home opens, temple hero photo shows, Tamil default
- [ ] English switch works, back to தமிழ் works
- [ ] Train page KTM/MV/KMU, search train number
- [ ] Navagraha 9 temples, Bus K1–K6, Hospital numbers show
- [ ] Grocery/shop contact follows Paid/Contact setting
- [ ] http://localhost:8080/admin login works
- [ ] Enquiry form saves in Admin → Enquiries (email may not send from WSL, that is normal)
- [ ] `bash scripts/test-local.sh lint` passes with no syntax errors

Stop server: `Ctrl+C`.

> Note: local WSL test uses PHP built-in server + `router.php`.
> Live server uses Apache + `.htaccess`. `router.php` is blocked on the live server.

## 5. Git init + first commit / முதல் commit

```bash
cd ~/projects/kuthalam.in
git init
git status
```

Check `git status` carefully. You must **NOT** see:
`config.php`, `install.lock`, `.env`, `uploads/` photos.

You **should** see `private/seed.sql` (needed for installer, no secrets).

```bash
git add .
git status
git commit -m "Kuthalam.in website first version"
```

## 6. Create PRIVATE GitHub repo + push / GitHub-இல் push

1. Go to github.com → **New repository**
2. Name: `kuthalam.in` (or `kuthalam-in`)
3. **Private** — very important. Do not make it public.
4. Do **not** tick “Add a README” (your files already have README)
5. Create repository, copy the repo URL

Then in WSL:

```bash
git remote add origin https://github.com/YOUR_GITHUB_USER/kuthalam.in.git
git branch -M main
git push -u origin main
```

GitHub will ask login. Use a **Personal Access Token** as password
(GitHub → Settings → Developer settings → Personal access tokens),
or set up SSH keys. Never put your GitHub password/token inside project files.

Check on GitHub website: files are there, `config.php` is **not** there.
GitHub Actions **PHP lint** will run automatically on every push.

## 7. Daily workflow / தினசரி முறை

```bash
cd ~/projects/kuthalam.in
# edit files, test in WSL first
bash scripts/test-local.sh lint
php -S localhost:8080 router.php   # test in browser, Ctrl+C to stop

git status
git add .
git commit -m "Describe your change"
git push
```

Release tag for live versions (good for rollback):

```bash
git tag v1.0.1
git push origin v1.0.1
```

## 8. First deploy to cPanel server / முதல் முறை சர்வரில்

First time only, manual upload is simplest and safest.
Full detail: `INSTALL-README.md`.

1. Backup old site + old database in cPanel.
2. cPanel → MySQL Databases: create DB + user, ALL PRIVILEGES.
3. Upload ZIP (or git files) to `public_html`, extract there.
   Files must be directly in `public_html`, not in an extra folder.
4. Open https://kuthalam.in/install.php, enter DB details, create admin.
5. **Delete `install.php` on server immediately.**
6. Login https://kuthalam.in/admin, test checklist in `scripts/deploy-checklist.md`.
7. Add cron job + Google Search Console sitemap (see INSTALL-README).

## 9. Update deploy — Option A: cPanel Git / Git வழியாக புதுப்பிப்பு

Use only if your cPanel has **Git Version Control** and you are comfortable with it.

1. Edit `.cpanel.yml` in WSL: replace `YOUR_CPANEL_USER` with your real cPanel username.
   Commit and push that change.
2. cPanel → **Git Version Control** → **Create**:
   - Clone URL: your private GitHub repo URL
     (private repo needs a deploy key / access token set up in cPanel — follow cPanel help)
   - Repository path: e.g. `/home/YOUR_CPANEL_USER/repositories/kuthalam.in`
     (**not** `public_html` directly)
3. After each `git push` from WSL:
   cPanel → Git Version Control → your repo → **Pull or Deploy** →
   **Update from Remote**, then **Deploy HEAD Commit**.
4. `.cpanel.yml` copies code files to `public_html` only.
   It never overwrites `config.php`, `install.lock`, `uploads/` photos,
   and it does not re-add `install.php`.
5. Test live site + admin after every deploy.

If cPanel Git feels difficult, use Option B. Both are fine.

## 10. Update deploy — Option B: manual upload changed files only
## கைமுறையாக மாறிய கோப்புகள் மட்டும்

This is Balaji's simple method: push code to GitHub for safety/history,
then manually upload only required changed files to the server.

1. In WSL, see what changed since last live version:

```bash
git diff --name-only v1.0.0..HEAD
# or simply: git status
```

2. cPanel → File Manager → `public_html` → upload **only those changed files**
   to the same folders. Overwrite when asked.
3. **Never upload / never overwrite on server:**
   - `config.php`
   - `install.lock`
   - `uploads/` photos
   - `install.php` (after first install it must stay deleted)
   - Database (Admin content lives in MySQL, not in files)
4. If you changed `private/seed.sql`, note: seed only affects **new** installs.
   Live content changes must be done in Admin, or by a careful SQL update with backup first.
5. Test live site + admin. See `scripts/deploy-checklist.md`.

## 11. Rollback if something breaks / திரும்பச் செல்ல

1. Do not panic. First check cPanel → Errors.
2. Re-upload the previous good version of the changed file(s) from GitHub
   (open file → History → older version), or in WSL:

```bash
git checkout v1.0.0 -- index.php
# upload that file manually to server, then restore your branch:
git checkout main -- index.php
```

3. If database was changed: restore database backup in phpMyAdmin.
   **Always take DB backup before any SQL/seed change on live server.**
4. Test home, train page and admin login again.

## 12. Safety rules / பாதுகாப்பு விதிகள்

- GitHub repo must stay **Private**.
- Never commit passwords, tokens, `config.php`, `.env`, database dumps with live data.
- Never send cPanel/GitHub/admin passwords in chat, email or WhatsApp.
- `install.php` deleted on live server, always.
- Admin URL only: https://kuthalam.in/admin — no public admin menu.
- Before server update: files backup + database backup.
- Test in WSL first, push to GitHub second, deploy to server last.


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
