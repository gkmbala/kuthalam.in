<?php
declare(strict_types=1);

function h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function config_path(): string { return __DIR__ . '/config.php'; }
function is_installed(): bool { return file_exists(config_path()) && file_exists(__DIR__ . '/install.lock'); }
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    if (!file_exists(config_path())) { throw new RuntimeException('Not installed'); }
    $c = require config_path();
    $dsn = 'mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
function settings_all(): array {
    static $s = null;
    if ($s !== null) return $s;
    $s = [];
    try {
        foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $r) {
            $s[$r['setting_key']] = $r['setting_value'];
        }
    } catch (Throwable $e) { $s = []; }
    return $s;
}
function setting(string $k, string $default = ''): string {
    $s = settings_all();
    return isset($s[$k]) && $s[$k] !== '' ? (string)$s[$k] : $default;
}
function set_setting(string $k, string $v): void {
    $st = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    $st->execute([$k, $v]);
}
function lang(): string {
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['ta','en'], true)) {
        setcookie('kuthalam_lang', $_GET['lang'], ['expires'=>time()+31536000,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>is_https()]);
        $_COOKIE['kuthalam_lang'] = $_GET['lang'];
    }
    return (($_COOKIE['kuthalam_lang'] ?? 'en') === 'ta') ? 'ta' : 'en';
}
function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}
function t(array $pair): string { return lang() === 'en' ? $pair[1] : $pair[0]; }
function field(array $row, string $en, string $ta): string {
    if (lang() === 'ta' && !empty($row[$ta])) return (string)$row[$ta];
    return (string)($row[$en] ?? '');
}
function base_url(): string {
    $scheme = is_https() ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'kuthalam.in');
}
function url(string $path = '/'): string { return $path; }
function security_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; connect-src 'self' https://api.open-meteo.com https://air-quality-api.open-meteo.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self' mailto:");
    if (is_https()) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
function start_secure_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>is_https()]);
    session_start();
    if (!empty($_SESSION['admin_id'])) {
        if (time() - (int)($_SESSION['last_seen'] ?? time()) > 1800) {
            $_SESSION = [];
            session_destroy();
            session_start();
        } else {
            $_SESSION['last_seen'] = time();
        }
    }
}
function csrf_token(): string {
    start_secure_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_check(): void {
    start_secure_session();
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('Invalid security token. Please go back and try again.');
    }
}
function audit(string $action, string $detail = ''): void {
    try {
        $st = db()->prepare('INSERT INTO audit_log (admin_id, action, detail, ip_address) VALUES (?,?,?,?)');
        $st->execute([$_SESSION['admin_id'] ?? null, $action, $detail, $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable $e) {}
}
function categories(): array {
    // slug => [Tamil, English, icon, group, contact_default(show|hide|always)]
    return [
        'temple'=>['கோயில்கள்','Temples','🛕','places','always'],
        'navagraha'=>['நவகிரக கோயில்கள்','Navagraha Temples','🪐','places','always'],
        'nearby'=>['அருகிலுள்ள சுற்றுலா இடங்கள்','Nearby Tourist Places','🗺️','places','show'],
        'tourist'=>['சுற்றுலா இடங்கள்','Tourist Places','📍','places','show'],
        'cinema'=>['சினிமா திரையரங்குகள்','Cinemas','🎬','places','hide'],
        'worship'=>['வழிபாட்டு இடங்கள்','Churches & Mosques','🕌','places','show'],
        'train-ktm'=>['குத்தாலம் ரயில்','Kuthalam Trains (KTM)','🚆','travel','always'],
        'train-mv'=>['மயிலாடுதுறை ரயில்','Mayiladuthurai Trains (MV)','🚆','travel','always'],
        'train-kmu'=>['கும்பகோணம் ரயில்','Kumbakonam Trains (KMU)','🚆','travel','always'],
        'bus'=>['பேருந்து','Bus Routes','🚌','travel','always'],
        'auto'=>['ஆட்டோ & டாக்சி','Auto & Taxi','🚗','travel','hide'],
        'hospital'=>['மருத்துவமனைகள்','Hospitals & Clinics','🏥','directory','always'],
        'medical'=>['மருந்துக் கடைகள்','Medical Shops','💊','directory','show'],
        'grocery'=>['மளிகைக் கடைகள்','Grocery & Supermarkets','🛒','directory','hide'],
        'shops'=>['உள்ளூர் கடைகள்','Local Shops','🏪','directory','hide'],
        'vendors'=>['அருகிலுள்ள விற்பனையாளர்கள்','Nearby Vendors & Services','🧑‍🔧','directory','hide'],
        'hotels'=>['ஹோட்டல் & உணவு','Hotels, Lodges & Food','🏨','directory','hide'],
        'schools'=>['பள்ளிகள் & கல்லூரிகள்','Schools & Colleges','🏫','directory','show'],
        'banks'=>['வங்கி & ATM','Banks & ATM','🏦','directory','show'],
        'govt'=>['அரசு அலுவலகங்கள்','Government Offices','🏛️','directory','always'],
        'safety'=>['காவல், தீ & ஆம்புலன்ஸ்','Police, Fire & Ambulance','🚔','directory','always'],
        'post-courier'=>['அஞ்சல் & கூரியர்','Post Office & Courier','📮','directory','show'],
        'petrol'=>['பெட்ரோல் பங்க்','Petrol Bunks','⛽','directory','hide'],
        'ration'=>['ரேஷன் கடைகள்','Ration Shops (PDS)','🌾','directory','show'],
        'offers'=>['சலுகைகள்','Offers','🎉','live','hide'],
    ];
}
function cat_label(string $slug): string {
    $c = categories();
    if (!isset($c[$slug])) return $slug;
    return $c[$slug][2] . ' ' . (lang() === 'en' ? $c[$slug][1] : $c[$slug][0]);
}
function contact_is_hidden(array $item): bool {
    $cats = categories();
    $cat = (string)($item['category'] ?? '');
    $default = $cats[$cat][4] ?? 'show';
    if ($default === 'always' || in_array($item['kind'] ?? '', ['emergency','temple'], true)) return false;
    $vis = (string)($item['contact_visibility'] ?? 'default');
    if ($vis === 'show' || $vis === 'paid') return false;
    if ($vis === 'hide') return true;
    // category override from DB
    static $overrides = null;
    if ($overrides === null) {
        $overrides = [];
        try {
            foreach (db()->query('SELECT category, mode FROM category_contact') as $r) $overrides[$r['category']] = $r['mode'];
        } catch (Throwable $e) {}
    }
    $mode = $overrides[$cat] ?? $default;
    return $mode === 'hide';
}
function public_item(array $item): array {
    if (contact_is_hidden($item)) {
        $item['phone'] = ''; $item['whatsapp'] = ''; $item['contact_hidden'] = 1;
    } else {
        $item['contact_hidden'] = 0;
    }
    return $item;
}
function get_items(string $where, array $params = [], string $order = 'sort_order ASC, id ASC', int $limit = 500): array {
    $sql = "SELECT * FROM items WHERE visible=1 AND ($where) ORDER BY $order LIMIT " . (int)$limit;
    $st = db()->prepare($sql); $st->execute($params);
    return array_map('public_item', $st->fetchAll());
}
function disclaimer_text(): array {
    return [
        'ta' => 'இந்த இணையதளத்தில் வழங்கப்படும் தகவல்கள் நல்லெண்ணத்துடன், பொதுவான வழிகாட்டுதலுக்காக மட்டுமே பகிரப்படுகின்றன. துல்லியத்தை உறுதிப்படுத்த முயற்சித்தாலும், அனைத்து உள்ளடக்கமும் தற்போதையது, முழுமையானது அல்லது பிழையற்றது என்று உறுதியளிக்க முடியாது. முக்கியமான விஷயங்களுக்கு — குறிப்பாக மருத்துவ ஆலோசனை, நேரங்கள், பயணம் அல்லது அவசரநிலைகள் தொடர்பானவை — சம்பந்தப்பட்ட அதிகாரிகள் அல்லது அதிகாரப்பூர்வ இணையதளங்களில் நேரடியாக விவரங்களைச் சரிபார்க்கவும். இந்த தளம் எந்த அரசு அமைப்புடனும் இணைக்கப்படவில்லை; பொதுமக்கள் / உள்ளூர் மக்களுக்கு ஆதரவளிக்கவும் தகவல் அளிக்கவும் உதவும் மனப்பான்மையுடன் உருவாக்கப்பட்டது.',
        'en' => 'The information provided on this website is shared in good faith and intended for general guidance only. While we strive to ensure accuracy, we cannot guarantee that all content is current, complete, or error-free. For critical matters—especially those related to medical advice, timings, travel, or emergencies—please verify details directly with the relevant authorities or official websites. This platform is not affiliated with any government body; it is created with a helping mindset to support and inform the public / local.',
    ];
}
function official_links_html(): string {
    $links = [
        ['NTES — Live Train Status','https://enquiry.indianrail.gov.in/mntes/'],
        ['Indian Railways','https://indianrailways.gov.in/'],
        ['IRCTC','https://www.irctc.co.in/'],
        ['TNSTC Bus','https://www.tnstc.in/'],
        ['Tamil Nadu Government','https://www.tn.gov.in/'],
        ['TN Health','https://www.tnhealth.tn.gov.in/'],
        ['TN Fire & Rescue','https://www.tnfrs.tn.gov.in/'],
        ['HR&CE Temples','https://hrce.tn.gov.in/'],
    ];
    $out = '<div class="official-links">';
    foreach ($links as $l) $out .= '<a href="' . h($l[1]) . '" target="_blank" rel="noopener">' . h($l[0]) . ' ↗</a>';
    return $out . '</div>';
}
function disclaimer_box(): string {
    $d = disclaimer_text();
    return '<aside class="disclaimer"><strong>' . h(t(['⚠️ முக்கிய குறிப்பு','⚠️ Important note'])) . '</strong><p>'
        . h(lang() === 'en' ? $d['en'] : $d['ta']) . '</p>' . official_links_html() . '</aside>';
}

/** ---- Free Tamil news feed display helpers ---- */
function news_area_groups(): array {
    return [
        'kuthalam' => ['kuthalam'],
        'nearby' => ['mayiladuthurai','thanjavur','nagapattinam','thiruvarur','karaikal'],
        'tamilnadu' => ['tamilnadu'],
    ];
}
function news_items_for(string $group, int $limit = 30, int $offset = 0): array {
    $groups = news_area_groups();
    $areas = $groups[$group] ?? $groups['kuthalam'];
    try {
        $in = implode(',', array_fill(0, count($areas), '?'));
        $st = db()->prepare("SELECT * FROM news_feed_items WHERE visible=1 AND area IN ($in) ORDER BY published_at DESC, id DESC LIMIT " . (int)$limit . ' OFFSET ' . (int)$offset);
        $st->execute($areas);
        return $st->fetchAll();
    } catch (Throwable $e) { return []; }
}
function news_count_for(string $group): int {
    $groups = news_area_groups();
    $areas = $groups[$group] ?? $groups['kuthalam'];
    try {
        $in = implode(',', array_fill(0, count($areas), '?'));
        $st = db()->prepare("SELECT COUNT(*) FROM news_feed_items WHERE visible=1 AND area IN ($in)");
        $st->execute($areas);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
function news_time_ago(?string $publishedAt): string {
    if (!$publishedAt) return '';
    $tz = new DateTimeZone('Asia/Kolkata');
    try {
        $dt = new DateTime($publishedAt, $tz);
    } catch (Throwable $e) { return $publishedAt; }
    $diff = time() - $dt->getTimestamp();
    $ta = lang() === 'ta';
    if ($diff < 3600) {
        $m = max(1, (int)floor($diff / 60));
        return $ta ? $m . ' நிமிடங்களுக்கு முன்' : $m . ' min ago';
    }
    if ($diff < 86400) {
        $h = (int)floor($diff / 3600);
        return $ta ? $h . ' மணி நேரத்திற்கு முன்' : $h . ' hours ago';
    }
    $d = (int)floor($diff / 86400);
    if ($d < 7) return $ta ? $d . ' நாட்களுக்கு முன்' : $d . ' days ago';
    return $dt->format('d M Y, h:i A') . ' IST';
}
function news_card(array $n): string {
    $areaLabels = [
        'kuthalam'=>['குத்தாலம்','Kuthalam'],'mayiladuthurai'=>['மயிலாடுதுறை','Mayiladuthurai'],
        'thanjavur'=>['தஞ்சாவூர்','Thanjavur'],'nagapattinam'=>['நாகப்பட்டினம்','Nagapattinam'],
        'thiruvarur'=>['திருவாரூர்','Thiruvarur'],'karaikal'=>['காரைக்கால்','Karaikal'],
        'tamilnadu'=>['தமிழ்நாடு','Tamil Nadu'],
    ];
    $area = (string)($n['area'] ?? '');
    $label = isset($areaLabels[$area]) ? (lang() === 'en' ? $areaLabels[$area][1] : $areaLabels[$area][0]) : $area;
    $out = '<article class="card news-card"><span class="badge">📍 ' . h($label) . '</span> ';
    if (!empty($n['source_name'])) $out .= '<span class="badge">' . h($n['source_name']) . '</span>';
    $out .= '<h3><a href="' . h($n['link']) . '" target="_blank" rel="noopener">' . h($n['title']) . '</a></h3>';
    if (!empty($n['snippet'])) $out .= '<p>' . h($n['snippet']) . '</p>';
    $out .= '<div class="muted">🕐 ' . h(news_time_ago($n['published_at'] ?? null)) . '</div>';
    $out .= '<p><a class="btn btn-white" href="' . h($n['link']) . '" target="_blank" rel="noopener">'
        . h(t(['மூலத்தில் படிக்கவும்','Read at source'])) . ' ↗</a></p></article>';
    return $out;
}
function news_disclaimer_box(): string {
    return '<aside class="disclaimer"><strong>' . h(t(['📰 செய்தி குறிப்பு','📰 News note'])) . '</strong><p>'
        . h(t([
            'இந்தத் தலைப்புச் செய்திகள் வெளி செய்தி மூலங்களிலிருந்து (Google News மற்றும் தமிழ் செய்தி நிறுவனங்கள்) தானாகப் பெறப்படுகின்றன. முழு செய்தியையும் உறுதிப்படுத்த மூல இணையதளத்தில் படிக்கவும். Kuthalam.in இந்த செய்திகளை எழுதுவதில்லை.',
            'These headlines are fetched automatically from external news sources (Google News and Tamil news publishers). Please read and verify the full story at the source website. Kuthalam.in does not write these news items.',
        ])) . '</p></aside>';
}
