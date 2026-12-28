# Kuthalam.in — Free Tamil News Feed Patch

## செய்தி பேட்ச் — என்ன புதிது? / What is new?

Free daily Tamil news headlines on Kuthalam.in, fetched automatically:

- **குத்தாலம்** (Kuthalam) — Google News Tamil search feed
- **அருகில் மாவட்டங்கள்** (Nearby districts) — மயிலாடுதுறை, தஞ்சாவூர்,
  நாகப்பட்டினம், திருவாரூர், காரைக்கால்
- **தமிழ்நாடு** (Tamil Nadu) — Google News + Oneindia Tamil + ABP Nadu RSS
- **Local Admin News** — your existing CMS news, unchanged

News page `/news` has these 4 tabs. Homepage gets a Daily News section.
Admin → **📰 News Feed** manages sources, Refresh Now, hide/delete headlines.
Only headline + source + time + link are stored. Full story opens at the source.
No full article copying. Headlines older than 90 days are removed automatically
(Kuthalam headlines are few, so 90 days keeps the Kuthalam tab useful).

All 9 seeded feeds were tested live on 28 Dec 2026 and returned real Tamil headlines.

---

## Files in this patch (only changed/new files)

```
.gitignore                        (allow private/migration-news-feed.sql in git)
GITHUB-WSL-README.md
INSTALL-README.md
PATCH-README.md                   (this file)
admin.php                         (Admin → News Feed tab)
cron/news-refresh.php             (NEW: hourly news cron)
cron/refresh.php                  (combined cron also refreshes news)
index.php                         (/news tabs + homepage Daily News)
lib.php                           (news display helpers)
private/migration-news-feed.sql   (NEW: run once on existing installs)
private/news-fetch.php            (NEW: feed fetcher, SSRF-safe)
private/seed.sql                  (fresh installs include news tables)
kuthalam-news-feed.patch          (unified diff, for reference / git apply)
```

Never overwrite on the server: `config.php`, `install.lock`, `uploads/` photos,
your database. Do **not** re-upload `install.php` (it is not in this patch).

---

## Step 0 — Backup first (முதலில் பேக்கப்)

1. cPanel → Backup / File Manager: download a copy of `public_html`.
2. phpMyAdmin → your Kuthalam database → Export → save the SQL file.
3. In WSL, commit your current code before applying the patch:

```bash
cd ~/projects/kuthalam.in
git status
git add .
git commit -m "Backup before news feed patch"
git tag before-news-feed
```

## Step 1 — Apply patch in WSL

```bash
cd ~/projects/kuthalam.in
unzip -o ~/Downloads/kuthalam-news-feed-patch.zip
git status
```

`git status` must show only the patch files above. It must **not** show
`config.php`, `install.lock` or `uploads/` photos.

Alternative (git apply): `git apply kuthalam-news-feed.patch` — use either
unzip **or** git apply, not both.

## Step 2 — Run the migration in WSL (local database)

The news tables must be created once. The migration is safe to run again.

MySQL CLI (use your local WSL database name/user):

```bash
mysql -u kuthalam_user -p kuthalam < private/migration-news-feed.sql
```

Or phpMyAdmin: select your database → SQL tab → paste the file → Go.

## Step 3 — Test in WSL

```bash
php -l index.php && php -l admin.php && php -l lib.php
php -l cron/news-refresh.php && php -l private/news-fetch.php
php cron/news-refresh.php
php -S localhost:8080 router.php
```

Expected: `News refresh finished. Headlines saved/updated: ...` with OK lines
per source. Then open:

- http://localhost:8080/news — குத்தாலம் tab
- http://localhost:8080/news?area=nearby — nearby districts
- http://localhost:8080/news?area=tamilnadu — Tamil Nadu
- http://localhost:8080/ — Daily News section on homepage
- http://localhost:8080/admin → 📰 News Feed → Refresh News Now

Note: Kuthalam headlines are genuinely few (only a handful in 90 days).
That is real — nearby districts and Tamil Nadu update daily.

## Step 4 — Commit and push to GitHub

```bash
cd ~/projects/kuthalam.in
git add .gitignore GITHUB-WSL-README.md INSTALL-README.md PATCH-README.md \
  admin.php cron/news-refresh.php cron/refresh.php index.php lib.php \
  private/migration-news-feed.sql private/news-fetch.php private/seed.sql
git status
git commit -m "Add free Tamil daily news feed (Kuthalam, nearby districts, Tamil Nadu)"
git push
git tag v1.1.0-news-feed
git push origin v1.1.0-news-feed
```

Keep the GitHub repository **private**.

## Step 5 — Upload changed files to cPanel server

Upload **only** these files to `public_html` (same folder paths),
using cPanel File Manager or your usual manual method:

```
.gitignore  GITHUB-WSL-README.md  INSTALL-README.md  PATCH-README.md
admin.php  index.php  lib.php
cron/news-refresh.php  cron/refresh.php
private/migration-news-feed.sql  private/news-fetch.php  private/seed.sql
```

Do not touch server `config.php`, `install.lock`, `uploads/` or the database yet.

## Step 6 — Run migration on the server database

cPanel → phpMyAdmin → select your Kuthalam database → **SQL** tab →
paste the contents of `private/migration-news-feed.sql` → **Go**.

Safe to run more than once. It creates `news_sources` + `news_feed_items`
and seeds the 9 verified feeds. It does not delete existing content.

## Step 7 — First refresh + hourly cron

Admin → **📰 News Feed** → **🔄 Refresh News Now**. Check headline counts.

Then cPanel → **Cron Jobs** → add hourly (choose ONE):

Combined refresh (weather + gold + news), if not already set:

```
0 * * * * /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/cron/refresh.php >/dev/null 2>&1
```

Or news only:

```
5 * * * * /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/cron/news-refresh.php >/dev/null 2>&1
```

Replace `YOUR_CPANEL_USER` with your cPanel username. If your existing hourly
`cron/refresh.php` job already runs, news refresh is included automatically —
no second cron needed.

## Step 8 — Test live checklist

- [ ] https://kuthalam.in/news shows குத்தாலம் headlines with source + time
- [ ] Nearby districts and Tamil Nadu tabs show today's headlines
- [ ] Homepage Daily News section shows latest headlines
- [ ] "Read at source" opens the publisher website in a new tab
- [ ] Admin → News Feed shows sources, counts, last refresh time
- [ ] Tamil default, English switch works on /news
- [ ] After 1 hour, cron updated the last-refresh time

## Rollback (திரும்பச் செல்ல)

Code rollback in WSL:

```bash
cd ~/projects/kuthalam.in
git checkout before-news-feed -- .
git commit -m "Rollback news feed patch"
git push
```

Then re-upload the rolled-back files to the server (same file list as Step 5).
The news tables can stay in the database harmlessly, or drop them in phpMyAdmin:

```sql
DROP TABLE IF EXISTS news_feed_items;
DROP TABLE IF EXISTS news_sources;
```

Remove the news cron line in cPanel if you added a separate one.
Restore the Step 0 backup only if something else broke.

## Managing sources later

Admin → 📰 News Feed → Add news source. Any public RSS feed URL works.
Examples to add a new keyword feed (Google News Tamil search):

```
https://news.google.com/rss/search?q=YOUR_TAMIL_KEYWORD&hl=ta&gl=IN&ceid=IN:ta
```

URL-encode the Tamil keyword, or copy an existing source URL and change the
`q=` part. Private/local URLs are blocked for security.
