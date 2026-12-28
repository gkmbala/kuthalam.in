<?php
declare(strict_types=1);
/**
 * Free Tamil news feed refresh — run hourly.
 * cPanel cron (CLI, recommended):
 *   /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/cron/news-refresh.php
 * WSL test:
 *   php cron/news-refresh.php
 * Web cron URL (only if CLI cron is unavailable):
 *   https://kuthalam.in/cron/news-refresh.php?token=YOUR_CRON_TOKEN
 */
require dirname(__DIR__) . '/lib.php';
$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    security_headers();
    $token = (string)($_GET['token'] ?? '');
    $expected = '';
    try { $expected = setting('cron_token'); } catch (Throwable $e) {}
    if ($expected === '' || !hash_equals($expected, $token)) { http_response_code(403); exit('Forbidden'); }
    header('Content-Type: text/plain; charset=utf-8');
}
require dirname(__DIR__) . '/private/news-fetch.php';
[$total, $lines] = news_refresh_all();
echo "News refresh finished. Headlines saved/updated: $total\n";
echo implode("\n", $lines) . "\n";
