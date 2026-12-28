<?php
declare(strict_types=1);
/**
 * Kuthalam.in free Tamil news feed fetcher.
 * Included by cron/news-refresh.php, cron/refresh.php and Admin "Refresh Now".
 * Expects db(), setting() and set_setting() from lib.php to already be loaded.
 * Stores headline + source + link + short snippet only. Never copies full articles.
 */

function news_areas(): array {
    // slug => [Tamil label, English label, group]
    return [
        'kuthalam'      => ['குத்தாலம்', 'Kuthalam', 'kuthalam'],
        'mayiladuthurai'=> ['மயிலாடுதுறை', 'Mayiladuthurai', 'nearby'],
        'thanjavur'     => ['தஞ்சாவூர்', 'Thanjavur', 'nearby'],
        'nagapattinam'  => ['நாகப்பட்டினம்', 'Nagapattinam', 'nearby'],
        'thiruvarur'    => ['திருவாரூர்', 'Thiruvarur', 'nearby'],
        'karaikal'      => ['காரைக்கால்', 'Karaikal', 'nearby'],
        'tamilnadu'     => ['தமிழ்நாடு', 'Tamil Nadu', 'tamilnadu'],
    ];
}
function news_area_label(string $area): string {
    $areas = news_areas();
    if (!isset($areas[$area])) return $area;
    return (function_exists('lang') && lang() === 'en') ? $areas[$area][1] : $areas[$area][0];
}
function news_tables_exist(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        db()->query('SELECT 1 FROM news_sources LIMIT 1');
        db()->query('SELECT 1 FROM news_feed_items LIMIT 1');
        $ok = true;
    } catch (Throwable $e) { $ok = false; }
    return $ok;
}

/** SSRF-safe feed URL validation: http/https only, host must resolve to public IPs only. */
function news_validate_feed_url(string $url): array {
    $url = trim($url);
    if ($url === '' || strlen($url) > 1000) return [false, 'Feed URL is empty or too long.'];
    $parts = parse_url($url);
    if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http','https'], true)) {
        return [false, 'Only http:// or https:// feed URLs are allowed.'];
    }
    $host = strtolower((string)($parts['host'] ?? ''));
    if ($host === '' || $host === 'localhost' || substr($host, -6) === '.local' || substr($host, -8) === '.invalid') {
        return [false, 'Local/private feed hosts are not allowed.'];
    }
    if (!empty($parts['user']) || !empty($parts['pass'])) return [false, 'Feed URL must not contain a username/password.'];
    $ips = [];
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ips[] = $host;
    } else {
        $v4 = gethostbynamel($host);
        if (is_array($v4)) $ips = array_merge($ips, $v4);
        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaa)) foreach ($aaaa as $r) if (!empty($r['ipv6'])) $ips[] = $r['ipv6'];
        }
    }
    // If the PHP resolver cannot resolve the host (some shared hosts / proxies),
    // let cURL's resolver decide. Literal private IPs and hosts that DO resolve
    // to private/reserved IPs are blocked below. Sources are admin-only input.
    if (!$ips && filter_var($host, FILTER_VALIDATE_IP)) return [false, 'Feed host IP is not allowed: ' . $host];
    foreach ($ips as $ip) {
        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (strpos($ip, ':') !== false) $flags |= FILTER_FLAG_IPV6; else $flags |= FILTER_FLAG_IPV4;
        if (filter_var($ip, FILTER_VALIDATE_IP, $flags) === false) {
            return [false, 'Feed host resolves to a private/reserved IP and was blocked: ' . $host];
        }
    }
    return [true, ''];
}

/** Fetch one feed with manual redirect handling (each hop re-validated), size + time limits. */
function news_fetch_url(string $url): array {
    $current = $url;
    for ($hop = 0; $hop <= 3; $hop++) {
        [$ok, $err] = news_validate_feed_url($current);
        if (!$ok) return [false, '', $err];
        if (!function_exists('curl_init')) return [false, '', 'PHP cURL extension is not available on this server.'];
        $body = '';
        $ch = curl_init($current);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; Kuthalam.in News Reader; +https://kuthalam.in)',
            CURLOPT_HTTPHEADER => ['Accept: application/rss+xml, application/atom+xml, application/xml, text/xml, */*;q=0.5'],
            CURLOPT_ENCODING => '',
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body) {
                $body .= $chunk;
                return strlen($body) > 2097152 ? 0 : strlen($chunk); // 2 MB cap
            },
        ]);
        $okExec = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $redirect = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        $curlErr = curl_error($ch);
        curl_close($ch);
        if ($status >= 300 && $status < 400 && $redirect !== '') { $current = $redirect; continue; }
        if ($okExec === false) return [false, '', 'Fetch failed: ' . $curlErr];
        if ($status < 200 || $status >= 300) return [false, '', 'Feed returned HTTP ' . $status];
        if ($body === '') return [false, '', 'Feed returned empty response.'];
        return [true, $body, ''];
    }
    return [false, '', 'Too many redirects.'];
}

function news_clean_text(string $s, int $max = 500): string {
    $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
    if (mb_strlen($s) > $max) $s = rtrim(mb_substr($s, 0, $max - 1)) . '…';
    return $s;
}

/** Parse RSS 2.0 / Atom into rows: title, link, snippet, source_name, published_at (IST string). */
function news_parse_feed(string $xml, string $fallbackSource): array {
    libxml_use_internal_errors(true);
    $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    if ($doc === false) return [];
    $rows = [];
    $items = [];
    if (isset($doc->channel->item)) {
        foreach ($doc->channel->item as $it) $items[] = $it;
    } elseif (isset($doc->item)) {
        foreach ($doc->item as $it) $items[] = $it;
    } else {
        $ns = $doc->getNamespaces(true);
        if (!empty($ns['']) && isset($doc->children($ns[''])->entry)) {
            foreach ($doc->children($ns[''])->entry as $it) $items[] = $it;
        } elseif (isset($doc->entry)) {
            foreach ($doc->entry as $it) $items[] = $it;
        }
    }
    foreach ($items as $it) {
        $title = news_clean_text((string)($it->title ?? ''), 480);
        $link = trim((string)($it->link ?? ''));
        if ($link === '' && isset($it->link)) { // Atom <link href="...">
            foreach ($it->link as $l) {
                $attrs = $l->attributes();
                if (!empty($attrs['href'])) { $link = trim((string)$attrs['href']); break; }
            }
        }
        if ($title === '' || $link === '' || !preg_match('#^https?://#i', $link)) continue;
        $sourceName = news_clean_text((string)($it->source ?? ''), 160);
        // Google News titles end with " - Publisher"; split it into source_name.
        if ($sourceName === '' && preg_match('/^(.*\S)\s+-\s+([^-]{2,60})$/u', $title, $m)) {
            $title = trim($m[1]);
            $sourceName = trim($m[2]);
        }
        if ($sourceName === '') $sourceName = $fallbackSource;
        // Strip trailing " - Publisher" when it repeats the source name.
        $suffix = ' - ' . $sourceName;
        if (mb_substr($title, -mb_strlen($suffix)) === $suffix) $title = trim(mb_substr($title, 0, -mb_strlen($suffix)));
        $snippet = news_clean_text((string)($it->description ?? $it->summary ?? ''), 220);
        // Google News descriptions are usually just a link list; drop link-only snippets.
        if ($snippet !== '' && mb_strlen($snippet) < 25) $snippet = '';
        $dateRaw = (string)($it->pubDate ?? $it->published ?? $it->updated ?? '');
        $ts = $dateRaw !== '' ? strtotime($dateRaw) : false;
        $published = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
        $rows[] = [
            'title' => $title,
            'link' => mb_substr($link, 0, 1000),
            'snippet' => $snippet,
            'source_name' => $sourceName,
            'published_at' => $published,
        ];
        if (count($rows) >= 50) break;
    }
    return $rows;
}

/** Refresh all enabled sources. Returns [total_new_or_updated, per-source result lines]. */
function news_refresh_all(): array {
    date_default_timezone_set('Asia/Kolkata');
    if (!news_tables_exist()) {
        return [0, ['News tables not found. Run private/migration-news-feed.sql first (see PATCH-README).']];
    }
    $sources = db()->query('SELECT * FROM news_sources WHERE enabled=1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    $lines = [];
    $total = 0;
    $find = db()->prepare('SELECT id FROM news_feed_items WHERE link_hash=? OR (area=? AND title_hash=?) LIMIT 1');
    $insert = db()->prepare('INSERT INTO news_feed_items (source_id,area,title,link,link_hash,title_hash,source_name,snippet,published_at,fetched_at,visible) VALUES (?,?,?,?,?,?,?,?,?,?,1)');
    $update = db()->prepare('UPDATE news_feed_items SET source_id=?,area=?,title=?,link=?,source_name=?,snippet=?,published_at=?,fetched_at=? WHERE id=?');
    $srcStatus = db()->prepare('UPDATE news_sources SET last_fetched_at=?, last_status=? WHERE id=?');
    foreach ($sources as $src) {
        $now = date('Y-m-d H:i:s');
        [$ok, $body, $err] = news_fetch_url((string)$src['url']);
        if (!$ok) {
            $srcStatus->execute([$now, 'Error: ' . $err, (int)$src['id']]);
            $lines[] = $src['name'] . ' (' . $src['area'] . '): FAILED - ' . $err;
            continue;
        }
        $rows = news_parse_feed($body, (string)$src['name']);
        if (!$rows) {
            $srcStatus->execute([$now, 'Error: no items parsed from feed', (int)$src['id']]);
            $lines[] = $src['name'] . ' (' . $src['area'] . '): FAILED - no items parsed';
            continue;
        }
        $saved = 0;
        foreach ($rows as $r) {
            $linkHash = hash('sha256', strtolower(trim($r['link'])));
            $titleHash = hash('sha256', mb_strtolower($r['title']));
            $find->execute([$linkHash, $src['area'], $titleHash]);
            $existing = $find->fetch();
            if ($existing) {
                $update->execute([(int)$src['id'], $src['area'], $r['title'], $r['link'], $r['source_name'], $r['snippet'], $r['published_at'], $now, (int)$existing['id']]);
            } else {
                $insert->execute([(int)$src['id'], $src['area'], $r['title'], $r['link'], $linkHash, $titleHash, $r['source_name'], $r['snippet'], $r['published_at'], $now]);
            }
            $saved++;
        }
        $total += $saved;
        $srcStatus->execute([$now, 'OK: ' . $saved . ' headlines', (int)$src['id']]);
        $lines[] = $src['name'] . ' (' . $src['area'] . '): OK ' . $saved . ' headlines';
    }
    // Prune older than 90 days (Kuthalam headlines are sparse; 30 days would
    // leave the Kuthalam tab almost empty). Dates are always shown honestly.
    $cutoff = date('Y-m-d H:i:s', time() - 90 * 86400);
    try {
        $del = db()->prepare('DELETE FROM news_feed_items WHERE published_at < ?');
        $del->execute([$cutoff]);
        $lines[] = 'Pruned old headlines: ' . $del->rowCount();
    } catch (Throwable $e) {}
    try {
        set_setting('news_last_refresh', date('Y-m-d H:i:s'));
        set_setting('news_last_status', implode("\n", $lines));
    } catch (Throwable $e) {}
    return [$total, $lines];
}
