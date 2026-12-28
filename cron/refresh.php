<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib.php';
$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    security_headers();
    $token = (string)($_GET['token'] ?? '');
    $expected = '';
    try { $expected = setting('cron_token'); } catch (Throwable $e) {}
    if ($expected === '' || !hash_equals($expected, $token)) { http_response_code(403); exit('Forbidden'); }
}
$results = [];
function fetch_json(string $url) {
    $ctx = stream_context_create(['http'=>['timeout'=>15,'header'=>"User-Agent: Kuthalam.in refresh\r\n"]]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) return null;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}
function cache_set(string $k, string $v): void {
    db()->prepare('INSERT INTO live_cache (cache_key,cache_value) VALUES (?,?) ON DUPLICATE KEY UPDATE cache_value=VALUES(cache_value)')->execute([$k,$v]);
}
// Weather + sunrise (Open-Meteo, free, no key)
$weather = fetch_json('https://api.open-meteo.com/v1/forecast?latitude=11.06&longitude=79.55&current=temperature_2m,relative_humidity_2m,weather_code&daily=sunrise,sunset&timezone=Asia%2FKolkata');
if ($weather) { cache_set('weather', json_encode($weather)); $results[] = 'weather ok'; } else { $results[] = 'weather failed (site JS fetch still works)'; }
// Air quality
$aqi = fetch_json('https://air-quality-api.open-meteo.com/v1/air-quality?latitude=11.06&longitude=79.55&current=us_aqi&timezone=Asia%2FKolkata');
if ($aqi) { cache_set('aqi', json_encode($aqi)); $results[] = 'aqi ok'; }
// Optional gold refresh: admin sets gold_source_url to a page/API containing the 22K gram rate.
// We only accept a plausible number and never overwrite with garbage.
$goldUrl = setting('gold_source_url');
if ($goldUrl !== '' && preg_match('#^https://#', $goldUrl)) {
    $ctx = stream_context_create(['http'=>['timeout'=>15,'header'=>"User-Agent: Kuthalam.in gold refresh\r\n"]]);
    $raw = @file_get_contents($goldUrl, false, $ctx);
    if ($raw !== false && preg_match('/(?:22\s*K|22K|gram)[^0-9]{0,80}(?:₹|Rs\.?)?\s*([0-9]{1,2},[0-9]{3}|[0-9]{4,5})/i', $raw, $m)) {
        $rate = (int)str_replace(',', '', $m[1]);
        if ($rate >= 5000 && $rate <= 30000) {
            set_setting('gold_rate_gram', (string)$rate);
            set_setting('gold_rate_date', date('Y-m-d'));
            $results[] = 'gold updated ' . $rate;
        } else { $results[] = 'gold value rejected'; }
    } else { $results[] = 'gold source could not be parsed; admin value kept'; }
} else {
    $results[] = 'gold: admin-editable value kept (set gold_source_url in Admin to enable auto-fetch)';
}
// Trains: timetable is seeded real data + admin editable. Live running status is via official NTES links.
// No free official timetable API exists, so cron does not invent or scrape unstable times.
set_setting('train_cron_last_run', date('c'));
$results[] = 'trains: seeded timetable kept; live status via NTES links; edit times in Admin if railway changes them';
// Free Tamil news feed refresh (hourly cron can run this file alone,
// or cron/news-refresh.php separately). Skips cleanly before migration.
try {
    require dirname(__DIR__) . '/private/news-fetch.php';
    if (news_tables_exist()) {
        [$newsTotal, $newsLines] = news_refresh_all();
        $results[] = 'news: ' . $newsTotal . ' headlines saved/updated';
        foreach ($newsLines as $line) $results[] = 'news: ' . $line;
    } else {
        $results[] = 'news: tables not found yet, run private/migration-news-feed.sql';
    }
} catch (Throwable $e) {
    $results[] = 'news: refresh failed - ' . $e->getMessage();
}
cache_set('refresh_log', implode("\n", $results) . "\n" . date('c'));
echo implode("\n", $results) . "\n";
