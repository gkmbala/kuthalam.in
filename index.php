<?php
require __DIR__ . '/lib.php';
security_headers();
if (!is_installed()) {
    header('Location: /install.php'); exit;
}
$lang = lang();
$path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$parts = $path === '' ? [] : explode('/', $path);
$page = $parts[0] ?? 'home';
$arg = $parts[1] ?? '';
$email = setting('email', 'info@kuthalam.in');
$facebook = setting('facebookUrl', 'https://www.facebook.com/kuthalampage');
$siteName = setting('siteName', 'Kuthalam.in');

function page_title(string $en, string $ta): string { return lang() === 'en' ? $en : $ta; }
function render_head(string $title, string $desc, string $canonicalPath): void {
    global $siteName;
    $canonical = base_url() . $canonicalPath;
    echo '<!DOCTYPE html><html lang="' . h(lang()) . '"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($title) . ' | ' . h($siteName) . '</title>';
    echo '<meta name="description" content="' . h($desc) . '">';
    echo '<link rel="canonical" href="' . h($canonical) . '">';
    echo '<link rel="alternate" hreflang="ta" href="' . h($canonical . '?lang=ta') . '">';
    echo '<link rel="alternate" hreflang="en" href="' . h($canonical . '?lang=en') . '">';
    echo '<link rel="alternate" hreflang="x-default" href="' . h($canonical) . '">';
    echo '<meta property="og:type" content="website"><meta property="og:title" content="' . h($title) . '">';
    echo '<meta property="og:description" content="' . h($desc) . '">';
    echo '<meta property="og:image" content="' . h(base_url() . '/assets/temple-hero.jpg') . '">';
    echo '<meta name="theme-color" content="#fff7e6">';
    echo '<link rel="icon" href="/assets/temple-thumb.jpg">';
    echo '<style>' . css() . '</style>';
    $ld = ['@context'=>'https://schema.org','@type'=>'Place','name'=>'Kuthalam','address'=>['@type'=>'PostalAddress','addressLocality'=>'Kuthalam','addressRegion'=>'Tamil Nadu','postalCode'=>'609801','addressCountry'=>'IN'],'url'=>base_url() . '/'];
    echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
    echo '</head><body>';
}
function css(): string {
    return <<<'CSS'
*{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans Tamil",sans-serif;background:#fffaf0;color:#431407;line-height:1.55}
a{color:#9a3412;text-decoration:none}a:hover{text-decoration:underline}
.topbar{background:linear-gradient(120deg,#fff3d6,#ffe3ec 55%,#e0f2fe);padding:8px 14px;font-size:13px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}
header.site{position:sticky;top:0;z-index:50;background:rgba(255,250,240,.97);border-bottom:2px solid #f0d9a8;padding:10px 14px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.logo{font-size:22px;font-weight:900;color:#7c2d12}.logo small{display:block;font-size:11px;font-weight:600;color:#b45309}
.langswitch{margin-left:auto}.langswitch a{padding:6px 12px;border:1px solid #f0d9a8;border-radius:999px;background:#fff;font-weight:700}.langswitch a.on{background:#f59e0b;color:#fff}
.language-prompt{width:min(390px,calc(100% - 28px));border:1px solid #e8d4af;border-radius:16px;padding:0;color:#431407;box-shadow:0 12px 40px rgba(67,20,7,.2)}
.language-prompt::backdrop{background:rgba(67,20,7,.3)}
.language-prompt-inner{padding:18px;background:#fffaf0;border-radius:inherit}
.language-prompt strong{display:block;color:#7c2d12;font-size:17px}
.language-prompt p{margin:5px 0 14px;color:#765c49;font-size:14px}
.language-prompt-actions{display:flex;gap:8px;flex-wrap:wrap}
.language-prompt-actions a{flex:1;text-align:center;white-space:nowrap}
nav.main{display:flex;gap:6px;flex-wrap:wrap;width:100%}
nav.main details{position:relative}nav.main summary{cursor:pointer;list-style:none;padding:8px 13px;border-radius:999px;background:#fff;border:1px solid #f0d9a8;font-weight:800;font-size:14px}
nav.main .drop{position:absolute;left:0;top:110%;background:#fff;border:1px solid #f0d9a8;border-radius:14px;box-shadow:0 10px 30px rgba(124,45,18,.15);padding:8px;min-width:230px;z-index:60}
nav.main .drop a{display:block;padding:8px 10px;border-radius:9px;color:#431407}nav.main .drop a:hover{background:#fff3d6;text-decoration:none}
main{max-width:1120px;margin:0 auto;padding:16px 14px 96px}
.hero{display:grid;grid-template-columns:1fr;gap:16px;background:linear-gradient(120deg,#fff3d6,#ffe3ec 55%,#e0f2fe);border:1px solid #f0d9a8;border-radius:22px;padding:18px}
@media(min-width:820px){.hero{grid-template-columns:1.15fr .85fr}}
.hero img{width:100%;height:100%;max-height:520px;object-fit:cover;border-radius:18px}
.hero h1{font-size:32px;line-height:1.15;margin:6px 0;color:#7c2d12}
.chips{display:flex;gap:7px;flex-wrap:wrap;margin:12px 0}.chip{background:#fff;border:1px solid #f0d9a8;border-radius:999px;padding:6px 11px;font-size:13px;font-weight:700}
.btn{display:inline-block;padding:10px 16px;border-radius:999px;font-weight:800;border:0;cursor:pointer;font-size:15px}
.btn-green{background:#16a34a;color:#fff}.btn-gold{background:#f59e0b;color:#fff}.btn-white{background:#fff;color:#7c2d12;border:1px solid #f0d9a8}.btn-rose{background:#be185d;color:#fff}
.searchbox{display:flex;gap:8px;margin:14px 0}.searchbox input{flex:1;padding:12px 14px;border:2px solid #fbbf24;border-radius:999px;font-size:16px;background:#fff}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:13px;margin:14px 0}
.card{background:#fff;border:1px solid #f3e2bb;border-radius:16px;padding:14px;box-shadow:0 2px 10px rgba(124,45,18,.06)}
.card h3{margin:4px 0 6px;font-size:17px}.muted{color:#92600f;font-size:13px}.badge{display:inline-block;background:#fef3c7;color:#92400e;border-radius:999px;padding:2px 9px;font-size:11px;font-weight:800}
.badge-paid{background:#be185d;color:#fff}
.listing-card{display:flex;flex-direction:column;gap:10px;border:1px solid #e8d4af;border-top:3px solid #f59e0b;border-radius:15px;box-shadow:0 3px 12px rgba(124,45,18,.08)}
.listing-heading{display:flex;align-items:flex-start;gap:10px}
.listing-icon{flex:0 0 42px;height:42px;display:grid;place-items:center;border:1px solid #f1d89e;border-radius:13px;background:linear-gradient(135deg,#fff7e6,#fde7b0);font-size:21px}
.listing-title{flex:1;min-width:0}.listing-category{display:block;color:#a16207;font-size:11px;font-weight:800;letter-spacing:.03em;text-transform:uppercase}
.listing-title h3{margin:1px 0 0;color:#431407;line-height:1.3;overflow-wrap:anywhere}
.listing-badges{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:4px}
.listing-description{margin:0;color:#624638;font-size:14px;line-height:1.55;overflow-wrap:anywhere}
.listing-details{display:grid;gap:7px;border-top:1px solid #f1e4ce;padding-top:9px}
.listing-detail{display:grid;grid-template-columns:22px minmax(0,1fr);gap:5px;color:#765c49;font-size:13px;overflow-wrap:anywhere}
.listing-detail span:first-child{text-align:center}
.listing-actions{display:flex;flex-wrap:wrap;gap:7px;margin-top:auto}
.listing-action{display:inline-flex;align-items:center;gap:6px;max-width:100%;padding:8px 11px;border:1px solid #e8d4af;border-radius:999px;background:#fffaf0;color:#7c2d12;font-size:13px;font-weight:800;overflow-wrap:anywhere}
.listing-action-call{border-color:#16a34a;background:#16a34a;color:#fff}
.listing-action-whatsapp{border-color:#86efac;background:#effaf2;color:#166534}
.tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;margin:14px 0}
.tile{background:#fff;border:1px solid #f3e2bb;border-radius:16px;padding:16px 10px;text-align:center;font-weight:800;color:#431407}.tile span{font-size:26px;display:block}
h2.sec{color:#7c2d12;margin:26px 0 6px;font-size:24px}
.disclaimer{background:#fff7ed;border:1px solid #fed7aa;border-radius:16px;padding:14px;margin:18px 0;font-size:14px}
.official-links{display:flex;gap:7px;flex-wrap:wrap;margin-top:9px}.official-links a{background:#fff;border:1px solid #fed7aa;border-radius:999px;padding:5px 10px;font-size:13px;font-weight:700}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:14px;overflow:hidden}
th,td{padding:9px 10px;border-bottom:1px solid #f3e2bb;text-align:left;font-size:14px}th{background:#fff3d6}
.tabs{display:flex;gap:7px;flex-wrap:wrap;margin:12px 0}.tabs a{padding:8px 14px;background:#fff;border:1px solid #f0d9a8;border-radius:999px;font-weight:800}.tabs a.on{background:#f59e0b;color:#fff}
.gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}.gallery figure{margin:0;background:#fff;border:1px solid #f3e2bb;border-radius:16px;overflow:hidden}.gallery img{width:100%;height:230px;object-fit:cover}.gallery figcaption{padding:9px 11px;font-size:13px}
form.enquiry{background:#fff;border:1px solid #f3e2bb;border-radius:18px;padding:16px;display:grid;gap:10px}
form.enquiry input,form.enquiry textarea,form.enquiry select{padding:11px 12px;border:1px solid #e7c98a;border-radius:11px;font-size:15px;width:100%}
footer.site{background:#fff3d6;border-top:2px solid #f0d9a8;padding:22px 14px 110px;font-size:14px}
footer.site .cols{max-width:1120px;margin:0 auto;display:flex;gap:26px;flex-wrap:wrap}
.stickybar{position:fixed;left:0;right:0;bottom:0;z-index:70;background:#fffaf0;border-top:2px solid #f0d9a8;display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;padding:9px}
.stickybar a{text-align:center;padding:11px 6px;border-radius:999px;font-weight:900}
@media(min-width:820px){.stickybar{left:auto;right:16px;bottom:16px;border:1px solid #f0d9a8;border-radius:999px;grid-template-columns:auto auto auto}}
.live-strip{display:flex;gap:9px;flex-wrap:wrap;margin:12px 0}.live-card{background:#fff;border:1px solid #f3e2bb;border-radius:14px;padding:10px 14px;font-weight:700}
.empty{background:#fff;border:1px dashed #e7c98a;border-radius:16px;padding:22px;text-align:center;color:#92600f}
.hp{position:absolute;left:-9999px}
.news-card h3 a{color:#431407}.news-card h3{line-height:1.4}
CSS;
}
function nav_html(): string {
    $menus = [
        [t(['🏠 முகப்பு','🏠 Home']), [['/local-info', t(['ℹ️ உள்ளூர் தகவல்','ℹ️ Local Info'])],['/category/hospital',cat_label('hospital')],['/emergency',t(['🚨 அவசரம்','🚨 Emergency'])],['/about',t(['பற்றி','About'])]]],
        [t(['🛕 கோயில்கள் & இடங்கள்','🛕 Temples & Places']), [['/category/temple',cat_label('temple')],['/navagraha',cat_label('navagraha')],['/nearby',cat_label('nearby')],['/category/cinema',cat_label('cinema')],['/category/worship',cat_label('worship')]]],
        [t(['🚆 பயணம்','🚆 Travel']), [['/trains',t(['🚆 ரயில் நேரம்','🚆 Train Timings'])],['/category/bus',cat_label('bus')],['/category/auto',cat_label('auto')]]],
        [t(['📋 வழிகாட்டி','📋 Directory']), []],
        [t(['✨ மேலும் / நேரலை','✨ More / Live']), [['/news',t(['📰 செய்திகள்','📰 News'])],['/events',t(['📅 நிகழ்வுகள் & திருவிழாக்கள்','📅 Events & Festivals'])],['/offers',cat_label('offers')],['/live',t(['🌦️ வானிலை & தங்கம்','🌦️ Weather & Gold'])],['/contact',t(['✉️ தொடர்பு / வணிகம் சேர்','✉️ Contact / Add Business'])]]],
    ];
    foreach (['hospital','medical','grocery','shops','vendors','hotels','schools','banks','govt','safety','post-courier','petrol','ration'] as $slug) {
        $menus[3][1][] = ['/category/' . $slug, cat_label($slug)];
    }
    $out = '<nav class="main" aria-label="Main">';
    foreach ($menus as $m) {
        $out .= '<details><summary>' . h($m[0]) . '</summary><div class="drop">';
        foreach ($m[1] as $l) $out .= '<a href="' . h($l[0]) . '">' . h($l[1]) . '</a>';
        $out .= '</div></details>';
    }
    return $out . '</nav>';
}
function render_top(string $title, string $desc, string $canonicalPath): void {
    global $email, $facebook, $siteName;
    render_head($title, $desc, $canonicalPath);
    if (!isset($_COOKIE['kuthalam_lang']) && !isset($_GET['lang'])) {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($requestUri, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';
        $query = [];
        parse_str((string)(parse_url($requestUri, PHP_URL_QUERY) ?? ''), $query);
        unset($query['lang']);
        $languageUrl = static function (string $language) use ($path, $query): string {
            $params = $query;
            $params['lang'] = $language;
            return $path . '?' . http_build_query($params);
        };
        echo '<dialog class="language-prompt" id="languagePrompt" aria-labelledby="languagePromptTitle"><div class="language-prompt-inner">';
        echo '<strong id="languagePromptTitle">Choose your language / மொழியைத் தேர்வு செய்யுங்கள்</strong>';
        echo '<p>Continue in English or view in Tamil?</p><div class="language-prompt-actions">';
        echo '<a class="btn btn-gold" href="' . h($languageUrl('ta')) . '">தமிழ்</a>';
        echo '<a class="btn btn-green" href="' . h($languageUrl('en')) . '">Continue in English</a>';
        echo '</div></div></dialog><script>document.getElementById("languagePrompt").showModal();</script>';
    }
    $ann = lang() === 'en' ? setting('announcement') : setting('announcementTa', setting('announcement'));
    echo '<div class="topbar"><span>' . h($ann) . '</span><span>✉️ <a href="mailto:' . h($email) . '">' . h($email) . '</a></span></div>';
    echo '<header class="site"><a class="logo" href="/">🛕 ' . h($siteName) . '<small>' . h(lang() === 'en' ? setting('tagline') : setting('taglineTa', setting('tagline'))) . '</small></a>';
    echo '<div class="langswitch"><a class="' . (lang() === 'ta' ? 'on' : '') . '" href="?lang=ta">தமிழ்</a> <a class="' . (lang() === 'en' ? 'on' : '') . '" href="?lang=en">English</a></div>';
    echo nav_html() . '</header><main>';
}
function render_bottom(): void {
    global $email, $facebook;
    $d = disclaimer_text();
    echo '</main><footer class="site"><div class="cols">';
    echo '<div><strong>Kuthalam.in</strong><br>' . h(setting('address')) . '<br>✉️ <a href="mailto:' . h($email) . '">' . h($email) . '</a><br>📘 <a href="' . h($facebook) . '" target="_blank" rel="noopener">fb/kuthalampage</a></div>';
    echo '<div><a href="/about">' . h(t(['பற்றி','About'])) . '</a><br><a href="/terms">' . h(t(['விதிமுறைகள்','Terms & Conditions'])) . '</a><br><a href="/privacy">' . h(t(['தனியுரிமைக் கொள்கை','Privacy Policy'])) . '</a><br><a href="/contact">' . h(t(['தொடர்பு','Contact'])) . '</a></div>';
    echo '<div style="max-width:520px"><small>' . h(lang() === 'en' ? $d['en'] : $d['ta']) . '</small></div>';
    echo '</div></footer>';
    echo '<div class="stickybar"><a class="btn-green" href="mailto:' . h($email) . '?subject=' . rawurlencode('Kuthalam.in enquiry') . '">✉️ ' . h(t(['மின்னஞ்சல்','Email'])) . '</a>';
    echo '<a class="btn-gold" href="/contact">📣 ' . h(t(['விசாரணை','Enquiry'])) . '</a>';
    echo '<a class="btn-rose" href="/emergency">🚨 100·101·108</a></div>';
    echo '</body></html>';
}
function item_card(array $i): string {
    global $email;
    $title = field($i, 'title', 'title_ta');
    $body = field($i, 'body', 'body_ta');
    $category = (string)($i['category'] ?? '');
    $cats = categories();
    $kind = (string)($i['kind'] ?? 'listing');
    $kindIcons = ['listing'=>'📋','temple'=>'🛕','news'=>'📰','event'=>'📅','offer'=>'🎉','emergency'=>'🚨'];
    $kindLabels = [
        'listing'=>t(['பட்டியல்','Listing']),
        'temple'=>t(['கோயில்','Temple']),
        'news'=>t(['செய்தி','News']),
        'event'=>t(['நிகழ்வு','Event']),
        'offer'=>t(['சலுகை','Offer']),
        'emergency'=>t(['அவசரம்','Emergency']),
    ];
    $icon = $cats[$category][2] ?? ($kindIcons[$kind] ?? '📋');
    $label = isset($cats[$category])
        ? (lang() === 'en' ? $cats[$category][1] : $cats[$category][0])
        : ($kindLabels[$kind] ?? '');
    $out = '<article class="card listing-card"><div class="listing-heading">';
    $out .= '<span class="listing-icon" aria-hidden="true">' . h($icon) . '</span><div class="listing-title">';
    if ($label !== '') $out .= '<span class="listing-category">' . h($label) . '</span>';
    $out .= '<h3>' . h($title) . '</h3></div>';
    if (!empty($i['featured']) || ($i['contact_visibility'] ?? '') === 'paid') {
        $out .= '<div class="listing-badges">';
        if (!empty($i['featured'])) $out .= '<span class="badge">⭐ ' . h(t(['சிறப்பு','Featured'])) . '</span>';
        if (($i['contact_visibility'] ?? '') === 'paid') $out .= '<span class="badge badge-paid">PAID</span>';
        $out .= '</div>';
    }
    $out .= '</div>';
    if ($body !== '') $out .= '<p class="listing-description">' . nl2br(h($body)) . '</p>';
    $details = '';
    if (!empty($i['offer_text'])) {
        $details .= '<div class="listing-detail"><span aria-hidden="true">' . ($category === 'nearby' || $category === 'tourist' ? '📍' : '✨') . '</span><span>' . h($i['offer_text']) . '</span></div>';
    }
    if (!empty($i['address'])) $details .= '<div class="listing-detail"><span aria-hidden="true">📍</span><span>' . h($i['address']) . '</span></div>';
    if (!empty($i['timing'])) $details .= '<div class="listing-detail"><span aria-hidden="true">🕒</span><span>' . h($i['timing']) . '</span></div>';
    if (!empty($i['event_date'])) $details .= '<div class="listing-detail"><span aria-hidden="true">📅</span><span>' . h($i['event_date']) . '</span></div>';
    if ($details !== '') $out .= '<div class="listing-details">' . $details . '</div>';
    $out .= '<div class="listing-actions">';
    if (!empty($i['contact_hidden'])) {
        $out .= '<a class="listing-action listing-action-call" href="mailto:' . h($email) . '?subject=' . rawurlencode('Contact details: ' . $i['title']) . '"><span aria-hidden="true">✉️</span><span>' . h(t(['விவரங்களுக்கு நிர்வாகியைத் தொடர்பு கொள்ளவும்','Contact Admin for details'])) . '</span></a>';
    } else {
        if (!empty($i['phone'])) $out .= '<a class="listing-action listing-action-call" href="tel:' . h(preg_replace('/[^0-9+]/', '', $i['phone'])) . '"><span aria-hidden="true">📞</span><span>' . h($i['phone']) . '</span></a>';
        if (!empty($i['whatsapp'])) $out .= '<a class="listing-action listing-action-whatsapp" href="https://wa.me/' . h(preg_replace('/\D/', '', $i['whatsapp'])) . '" target="_blank" rel="noopener"><span aria-hidden="true">💬</span><span>WhatsApp</span></a>';
    }
    $out .= '</div>';
    return $out . '</article>';
}
function items_grid(array $items): string {
    if (!$items) return '<div class="empty">' . h(t(['இன்னும் பட்டியல்கள் இல்லை — நிர்வாகி வழியாகச் சேர்க்கவும்.','No listings yet — add via Admin.'])) . '<br><a href="/contact">' . h(t(['உங்கள் வணிகத்தைச் சேர்க்கவும்','Add your business'])) . '</a></div>';
    $out = '<div class="grid">';
    foreach ($items as $i) $out .= item_card($i);
    return $out . '</div>';
}
function live_strip(): string {
    $gold = setting('gold_rate_gram');
    $goldHtml = $gold !== '' ? '🪙 ' . h(t(['தங்கம் 22K','Gold 22K'])) . ': <strong>₹' . h(number_format((float)$gold)) . '/g</strong> <small>(' . h(setting('gold_rate_date')) . ')</small>' : '🪙 Gold: —';
    return '<div class="live-strip"><div class="live-card" id="weather-card">🌦️ ' . h(t(['வானிலை ஏற்றுகிறது…','Loading weather…'])) . '</div>'
        . '<div class="live-card">' . $goldHtml . '</div>'
        . '<div class="live-card" id="sun-card">🌅 —</div></div>'
        . '<script>
fetch("https://api.open-meteo.com/v1/forecast?latitude=11.06&longitude=79.55&current=temperature_2m,relative_humidity_2m,weather_code&daily=sunrise,sunset&timezone=Asia%2FKolkata")
.then(r=>r.json()).then(d=>{var c=d.current||{};document.getElementById("weather-card").textContent="🌦️ Kuthalam "+Math.round(c.temperature_2m)+"°C · 💧"+c.relative_humidity_2m+"%";
var s=(d.daily&&d.daily.sunrise&&d.daily.sunrise[0]||"").slice(11,16);var e=(d.daily&&d.daily.sunset&&d.daily.sunset[0]||"").slice(11,16);
document.getElementById("sun-card").textContent="🌅 "+s+" · 🌇 "+e;})
.catch(function(){document.getElementById("weather-card").textContent="🌦️ Weather unavailable";});
</script>';
}

// ---------- SITEMAP ----------
if ($page === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $urls = ['/','/local-info','/trains','/navagraha','/nearby','/news','/events','/offers','/emergency','/live','/about','/terms','/privacy','/contact'];
    foreach (array_keys(categories()) as $slug) $urls[] = '/category/' . $slug;
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $u) echo '<url><loc>' . h(base_url() . $u) . '</loc><changefreq>weekly</changefreq></url>';
    echo '</urlset>'; exit;
}

// ---------- CONTACT POST ----------
$contactMsg = '';
if ($page === 'contact' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!empty($_POST['website'])) { $contactMsg = 'ok'; }
    else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $st = db()->prepare('SELECT COUNT(*) FROM enquiries WHERE ip_address=? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
        $st->execute([$ip]);
        if ((int)$st->fetchColumn() >= 5) { $contactMsg = 'rate'; }
        else {
            $name = trim((string)($_POST['name'] ?? ''));
            $contact = trim((string)($_POST['contact'] ?? ''));
            $subject = trim((string)($_POST['subject'] ?? 'Kuthalam.in enquiry'));
            $message = trim((string)($_POST['message'] ?? ''));
            if ($name === '' || $message === '') { $contactMsg = 'missing'; }
            else {
                $ins = db()->prepare('INSERT INTO enquiries (name,contact,subject,message,ip_address) VALUES (?,?,?,?,?)');
                $ins->execute([$name,$contact,$subject,$message,$ip]);
                $body = "Name: $name\nContact: $contact\nSubject: $subject\n\n$message\n";
                @mail($email, '[Kuthalam.in] ' . $subject, $body, 'From: ' . $email . "\r\nReply-To: " . (filter_var($contact, FILTER_VALIDATE_EMAIL) ? $contact : $email));
                $contactMsg = 'ok';
            }
        }
    }
}

// ---------- PAGES ----------
if ($page === 'home' || $page === '') {
    render_top(page_title('Kuthalam — Temple Town on the Kaveri','குத்தாலம் — காவிரிக் கரை கோயில் நகரம்'),
        'Kuthalam 609801 local information: temples, Navagraha, train, bus, hospital, medical, shops, emergency numbers. Tamil and English.', '/');
    $heroTitle = lang() === 'en' ? setting('heroTitle') : setting('heroTitleTa', setting('heroTitle'));
    $heroSub = lang() === 'en' ? setting('heroSubtitle') : setting('heroSubtitleTa', setting('heroSubtitle'));
    $heroImg = setting('heroImage', 'assets/temple-hero.jpg');
    if (strpos($heroImg, 'builtin:') === 0) $heroImg = 'assets/temple-hero.jpg';
    echo '<section class="hero"><div><div class="muted">🛕 KUTHALAM.IN · குத்தாலம் · 609801</div>';
    echo '<h1>' . h($heroTitle) . '</h1><p>' . h($heroSub) . '</p>';
    echo '<form class="searchbox" action="/search" method="get"><input name="q" placeholder="' . h(t(['தேடுங்கள்…','Search…'])) . '" aria-label="Search"><button class="btn btn-gold" type="submit">🔍</button></form>';
    echo '<div class="chips"><a class="chip" href="/local-info">📮 PIN 609801</a><a class="chip" href="/trains">🚆 KTM Station</a><a class="chip" href="/category/bus">🚌 ' . h(t(['பேருந்து நிலையம்','Bus Stand'])) . '</a><a class="chip" href="/emergency">🚨 100·101·108</a><a class="chip" href="/category/hospital">🏥 ' . h(t(['மருத்துவமனை','Hospital'])) . '</a></div>';
    echo '<p><a class="btn btn-green" href="mailto:' . h($email) . '">✉️ ' . h($email) . '</a> <a class="btn btn-white" href="' . h($facebook) . '" target="_blank" rel="noopener">📘 fb/kuthalampage</a></p>';
    echo live_strip();
    echo '</div><div><img src="/' . h(ltrim($heroImg,'/')) . '" alt="' . h(t(['ஸ்ரீ உக்தவேதீஸ்வரர் கோயில் ராஜகோபுரம், குத்தாலம்','Sri Uthavedeeswarar Temple rajagopuram, Kuthalam'])) . '" fetchpriority="high">';
    echo '<div class="muted">' . h(t(['புகைப்படம்: KTM','Photo: KTM'])) . ' · <a href="' . h($facebook) . '" target="_blank" rel="noopener">fb/kuthalampage</a></div></div></section>';

    echo '<h2 class="sec">' . h(t(['விரைவு மெனு','Quick Menu'])) . '</h2><div class="tiles">';
    $tiles = [['/category/hospital','🏥',t(['மருத்துவமனை','Hospitals'])],['/trains','🚆',t(['ரயில்','Trains'])],['/category/bus','🚌',t(['பேருந்து','Bus'])],['/category/temple','🛕',t(['கோயில்கள்','Temples'])],['/navagraha','🪐',t(['நவகிரகம்','Navagraha'])],['/nearby','🗺️',t(['சுற்றுலா','Tourist'])],['/category/grocery','🛒',t(['மளிகை','Grocery'])],['/category/medical','💊',t(['மருந்து','Medical'])],['/news','📰',t(['செய்திகள்','News'])],['/emergency','🚨',t(['அவசரம்','Emergency'])]];
    foreach ($tiles as $tile) echo '<a class="tile" href="' . h($tile[0]) . '"><span>' . h($tile[1]) . '</span>' . h($tile[2]) . '</a>';
    echo '</div>';

    $featured = get_items('featured=1 AND kind IN ("listing","temple")', [], 'sort_order ASC, id ASC', 8);
    if ($featured) { echo '<h2 class="sec">⭐ ' . h(t(['சிறப்பு இடங்கள்','Featured'])) . '</h2>' . items_grid($featured); }

    try {
        $gal = db()->query('SELECT * FROM gallery WHERE visible=1 ORDER BY sort_order ASC, id ASC LIMIT 12')->fetchAll();
    } catch (Throwable $e) { $gal = []; }
    if ($gal) {
        echo '<h2 class="sec">📸 ' . h(t(['குத்தாலம் நேரலைப் படங்கள்','Kuthalam Live Pictures'])) . '</h2><div class="gallery">';
        foreach ($gal as $g) {
            echo '<figure><img loading="lazy" src="/' . h(ltrim($g['image_path'],'/')) . '" alt="' . h(lang()==='en' ? $g['caption_en'] : ($g['caption_ta'] ?: $g['caption_en'])) . '"><figcaption>'
                . h(lang()==='en' ? $g['caption_en'] : ($g['caption_ta'] ?: $g['caption_en']));
            if (!empty($g['credit'])) echo '<br><small>' . h($g['credit']) . '</small>';
            echo '</figcaption></figure>';
        }
        echo '</div>';
    }
    $homeNewsCount = max(1, min(12, (int)setting('news_home_count', '6')));
    $dailyNews = array_merge(news_items_for('kuthalam', $homeNewsCount), news_items_for('nearby', $homeNewsCount));
    usort($dailyNews, function ($a, $b) { return strcmp((string)$b['published_at'], (string)$a['published_at']); });
    $dailyNews = array_slice($dailyNews, 0, $homeNewsCount);
    if ($dailyNews) {
        echo '<h2 class="sec">📰 ' . h(t(['இன்றைய செய்திகள் — குத்தாலம் & அருகில்','Daily News — Kuthalam & Nearby'])) . '</h2><div class="grid">';
        foreach ($dailyNews as $n) echo news_card($n);
        echo '</div><p><a class="btn btn-gold" href="/news">' . h(t(['அனைத்து செய்திகளும்','All News'])) . ' →</a></p>';
    }
    $news = get_items('kind="news"', [], 'id DESC', 3);
    if ($news) { echo '<h2 class="sec">📣 ' . h(t(['உள்ளூர் அறிவிப்புகள்','Local Announcements'])) . '</h2>' . items_grid($news); }
    $events = get_items('kind="event"', [], 'sort_order ASC, id ASC', 3);
    if ($events) { echo '<h2 class="sec">📅 ' . h(t(['நிகழ்வுகள் & திருவிழாக்கள்','Events & Festivals'])) . '</h2>' . items_grid($events); }
    echo disclaimer_box();
    render_bottom(); exit;
}

if ($page === 'local-info') {
    render_top(page_title('Local Info — Kuthalam 609801','உள்ளூர் தகவல் — குத்தாலம் 609801'), 'Kuthalam local information, PIN 609801, Mayiladuthurai district, Tamil Nadu.', '/local-info');
    echo '<h1>ℹ️ ' . h(t(['உள்ளூர் தகவல் — குத்தாலம் 609801','Local Info — Kuthalam 609801'])) . '</h1>';
    echo '<div class="card"><p>' . h(lang()==='en' ? setting('heroSubtitle') : setting('heroSubtitleTa', setting('heroSubtitle'))) . '</p>';
    echo '<p>📮 PIN: <strong>609801</strong> · 🚆 Station: <strong>Kuthalam (KTM)</strong> · 🛣️ SH-64 Kumbakonam–Mayiladuthurai Road</p>';
    echo '<p>📍 ' . h(setting('address')) . ' · ✉️ <a href="mailto:' . h($email) . '">' . h($email) . '</a></p></div>';
    echo live_strip();
    echo '<div class="tiles">';
    foreach (categories() as $slug => $c) {
        if (strpos($slug,'train-')===0) continue;
        echo '<a class="tile" href="/category/' . h($slug) . '"><span>' . h($c[2]) . '</span>' . h(lang()==='en' ? $c[1] : $c[0]) . '</a>';
    }
    echo '</div>' . disclaimer_box();
    render_bottom(); exit;
}

if ($page === 'category' && $arg !== '') {
    $cats = categories();
    if (!isset($cats[$arg])) { http_response_code(404); }
    $label = cat_label($arg);
    render_top($label . ' — Kuthalam', $label . ' in Kuthalam 609801, Mayiladuthurai district.', '/category/' . $arg);
    echo '<h1>' . h($label) . ' — ' . h(t(['குத்தாலம்','Kuthalam'])) . '</h1>';
    $q = trim((string)($_GET['q'] ?? ''));
    echo '<form class="searchbox" method="get"><input name="q" value="' . h($q) . '" placeholder="' . h(t(['தேடுங்கள்…','Search…'])) . '"><button class="btn btn-gold">🔍</button></form>';
    if ($q !== '') {
        $items = get_items('category=? AND (title LIKE ? OR title_ta LIKE ? OR body LIKE ? OR address LIKE ?)', [$arg, "%$q%", "%$q%", "%$q%", "%$q%"]);
    } else {
        $items = get_items('category=?', [$arg]);
    }
    echo items_grid($items);
    if (in_array($arg, ['hospital','medical','govt','safety','bus','auto','temple','navagraha'], true)) echo disclaimer_box();
    render_bottom(); exit;
}

if ($page === 'trains') {
    $station = $_GET['station'] ?? 'ktm';
    if (!in_array($station, ['ktm','mv','kmu'], true)) $station = 'ktm';
    $cat = 'train-' . $station;
    $names = ['ktm'=>t(['குத்தாலம் (KTM)','Kuthalam (KTM)']),'mv'=>t(['மயிலாடுதுறை (MV)','Mayiladuthurai (MV)']),'kmu'=>t(['கும்பகோணம் (KMU)','Kumbakonam (KMU)'])];
    render_top(page_title('Train Timings — Kuthalam, Mayiladuthurai, Kumbakonam','ரயில் நேரம் — குத்தாலம், மயிலாடுதுறை, கும்பகோணம்'),
        'Train timings for Kuthalam KTM, Mayiladuthurai MV and Kumbakonam KMU stations with NTES live status links.', '/trains');
    echo '<h1>🚆 ' . h(t(['ரயில் நேரம்','Train Timings'])) . '</h1>';
    echo '<div class="tabs">';
    foreach ($names as $k => $n) echo '<a class="' . ($station===$k?'on':'') . '" href="/trains?station=' . h($k) . '">' . h($n) . '</a>';
    echo '</div>';
    $q = trim((string)($_GET['q'] ?? ''));
    echo '<form class="searchbox" method="get"><input type="hidden" name="station" value="' . h($station) . '"><input name="q" value="' . h($q) . '" placeholder="' . h(t(['ரயில் எண் / பெயர் தேடுங்கள்…','Search train number / name…'])) . '"><button class="btn btn-gold">🔍</button></form>';
    $updated = setting('trainsUpdated');
    if ($updated) echo '<p class="muted">' . h(t(['கடைசியாகப் புதுப்பிக்கப்பட்டது','Last updated'])) . ': ' . h($updated) . '</p>';
    if ($q !== '') $items = get_items('category=? AND (title LIKE ? OR body LIKE ?)', [$cat, "%$q%", "%$q%"], 'sort_order ASC', 300);
    else $items = get_items('category=?', [$cat], 'sort_order ASC', 300);
    if (!$items) echo items_grid([]);
    else {
        echo '<div style="overflow-x:auto"><table><thead><tr><th>' . h(t(['ரயில்','Train'])) . '</th><th>' . h(t(['வழி & நேரம்','Route & Timings'])) . '</th><th>NTES</th></tr></thead><tbody>';
        foreach ($items as $i) {
            $num = preg_replace('/\D/', '', (string)($i['offer_text'] ?: $i['title']));
            echo '<tr><td><strong>' . h(field($i,'title','title_ta')) . '</strong><br><small>' . h($i['address']) . '</small></td>';
            echo '<td>' . h(field($i,'body','body_ta')) . '<br><small>🕐 ' . h($i['timing']) . '</small></td>';
            echo '<td><a href="https://enquiry.indianrail.gov.in/mntes/" target="_blank" rel="noopener">Live Status ↗</a><br><a href="https://www.irctc.co.in/" target="_blank" rel="noopener">IRCTC ↗</a></td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo disclaimer_box();
    render_bottom(); exit;
}

if ($page === 'navagraha') {
    render_top(page_title('Navagraha Temples near Kuthalam','குத்தாலம் அருகில் நவகிரக கோயில்கள்'), 'All 9 Navagraha temples with planet, place and distance from Kuthalam.', '/navagraha');
    echo '<h1>🪐 ' . h(t(['நவகிரக கோயில்கள்','Navagraha Temples'])) . '</h1>';
    echo items_grid(get_items('category="navagraha"'));
    echo disclaimer_box();
    render_bottom(); exit;
}

if ($page === 'nearby') {
    $district = trim((string)($_GET['district'] ?? ''));
    render_top(page_title('Nearby Tourist Places & Temples','அருகிலுள்ள சுற்றுலா இடங்கள் & கோயில்கள்'),
        'Major tourist places and temples in Mayiladuthurai, Thanjavur, Nagapattinam, Karaikal and Thiruvarur districts near Kuthalam.', '/nearby');
    echo '<h1>🗺️ ' . h(t(['அருகிலுள்ள சுற்றுலா இடங்கள் & கோயில்கள்','Nearby Tourist Places & Temples'])) . '</h1>';
    $districts = ['Mayiladuthurai','Thanjavur','Nagapattinam','Karaikal','Thiruvarur'];
    echo '<div class="tabs"><a class="' . ($district===''?'on':'') . '" href="/nearby">' . h(t(['அனைத்தும்','All'])) . '</a>';
    foreach ($districts as $d) echo '<a class="' . ($district===$d?'on':'') . '" href="/nearby?district=' . h(rawurlencode($d)) . '">' . h($d) . '</a>';
    echo '</div>';
    if ($district !== '') $items = get_items('category IN ("nearby","tourist") AND offer_text=?', [$district]);
    else $items = get_items('category IN ("nearby","tourist")');
    echo items_grid($items);
    echo disclaimer_box();
    render_bottom(); exit;
}

if ($page === 'news') {
    $tab = $_GET['area'] ?? 'kuthalam';
    if (!in_array($tab, ['kuthalam','nearby','tamilnadu','local'], true)) $tab = 'kuthalam';
    render_top(page_title('Daily Tamil News — Kuthalam, Nearby Districts & Tamil Nadu','தினசரி தமிழ் செய்திகள் — குத்தாலம், அருகில் மாவட்டங்கள் & தமிழ்நாடு'),
        'Daily Tamil news headlines for Kuthalam, Mayiladuthurai, Thanjavur, Nagapattinam, Thiruvarur, Karaikal and Tamil Nadu. Read full stories at the source.', '/news');
    echo '<h1>📰 ' . h(t(['தினசரி தமிழ் செய்திகள்','Daily Tamil News'])) . '</h1>';
    $lastRefresh = setting('news_last_refresh');
    if ($lastRefresh) echo '<p class="muted">' . h(t(['கடைசியாகப் புதுப்பிக்கப்பட்டது','Last updated'])) . ': ' . h($lastRefresh) . ' IST</p>';
    $tabs = [
        'kuthalam' => t(['குத்தாலம்','Kuthalam']),
        'nearby' => t(['அருகில் மாவட்டங்கள்','Nearby Districts']),
        'tamilnadu' => t(['தமிழ்நாடு','Tamil Nadu']),
        'local' => t(['உள்ளூர் அறிவிப்புகள்','Local Admin News']),
    ];
    echo '<div class="tabs">';
    foreach ($tabs as $k => $label) echo '<a class="' . ($tab === $k ? 'on' : '') . '" href="/news?area=' . h($k) . '">' . h($label) . '</a>';
    echo '</div>';
    if ($tab === 'local') {
        echo items_grid(get_items('kind="news"', [], 'id DESC', 100));
    } else {
        $perPage = max(5, min(60, (int)setting('news_per_page', '30')));
        $pg = max(1, (int)($_GET['pg'] ?? 1));
        $totalNews = news_count_for($tab);
        $items = news_items_for($tab, $perPage, ($pg - 1) * $perPage);
        if (!$items) {
            echo '<div class="empty">' . h(t(['செய்திகள் இன்னும் ஏற்றப்படவில்லை. நிர்வாகி: Admin → News Feed → Refresh Now அழுத்தவும், அல்லது cron இயங்கும் வரை காத்திருக்கவும்.','News has not loaded yet. Admin: press Admin → News Feed → Refresh Now, or wait for the hourly cron.'])) . '</div>';
        } else {
            echo '<div class="grid">';
            foreach ($items as $n) echo news_card($n);
            echo '</div>';
            echo '<div class="tabs">';
            if ($pg > 1) echo '<a href="/news?area=' . h($tab) . '&pg=' . ($pg - 1) . '">← ' . h(t(['முந்தைய','Previous'])) . '</a>';
            if ($pg * $perPage < $totalNews) echo '<a href="/news?area=' . h($tab) . '&pg=' . ($pg + 1) . '">' . h(t(['அடுத்த','Next'])) . ' →</a>';
            echo '</div>';
        }
        echo news_disclaimer_box();
    }
    render_bottom(); exit;
}

if (in_array($page, ['events','offers','emergency'], true)) {
    $map = [
        'events'=>['kind="event"', page_title('Events & Festivals — Kuthalam','நிகழ்வுகள் & திருவிழாக்கள் — குத்தாலம்')],
        'offers'=>['featured=1', page_title('Offers & Featured — Kuthalam','சலுகைகள் & சிறப்பு — குத்தாலம்')],
        'emergency'=>['kind="emergency" OR category="safety"', page_title('Emergency Numbers — Kuthalam','அவசர எண்கள் — குத்தாலம்')],
    ];
    render_top($map[$page][1], $map[$page][1] . ' · Kuthalam 609801', '/' . $page);
    echo '<h1>' . h($map[$page][1]) . '</h1>';
    if ($page === 'emergency') echo '<div class="card"><strong>🚨 112</strong> — ' . h(t(['தேசிய அவசர எண் (காவல், தீ, ஆம்புலன்ஸ்)','National Emergency Number (Police, Fire, Ambulance)'])) . '</div>';
    echo items_grid(get_items($map[$page][0], [], 'sort_order ASC, id DESC'));
    if ($page === 'emergency') echo disclaimer_box();
    render_bottom(); exit;
}

if ($page === 'live') {
    render_top(page_title('Weather & Gold Rate — Kuthalam','வானிலை & தங்க விலை — குத்தாலம்'), 'Kuthalam live weather, sunrise and Chennai 22K gold rate.', '/live');
    echo '<h1>🌦️ ' . h(t(['வானிலை & தங்க விலை','Weather & Gold Rate'])) . '</h1>';
    echo live_strip();
    $gold = (float)setting('gold_rate_gram', '0');
    if ($gold > 0) {
        echo '<div class="grid"><div class="card"><h3>🪙 1 gram</h3><strong>₹' . h(number_format($gold)) . '</strong></div>';
        echo '<div class="card"><h3>🪙 Sovereign (8g)</h3><strong>₹' . h(number_format($gold*8)) . '</strong></div>';
        echo '<div class="card"><h3>🪙 10 grams</h3><strong>₹' . h(number_format($gold*10)) . '</strong></div></div>';
        echo '<p class="muted">' . h(setting('gold_rate_note')) . ' (' . h(setting('gold_rate_date')) . ')</p>';
    }
    echo '<div class="card" id="aqi-card">🌫️ AQI loading…</div>';
    echo '<script>fetch("https://air-quality-api.open-meteo.com/v1/air-quality?latitude=11.06&longitude=79.55&current=us_aqi&timezone=Asia%2FKolkata").then(r=>r.json()).then(d=>{document.getElementById("aqi-card").textContent="🌫️ Air Quality (US AQI): "+((d.current||{}).us_aqi??"—");}).catch(()=>{document.getElementById("aqi-card").textContent="🌫️ AQI unavailable";});</script>';
    echo disclaimer_box();
    render_bottom(); exit;
}

if ($page === 'search') {
    $q = trim((string)($_GET['q'] ?? ''));
    render_top(page_title('Search — Kuthalam.in','தேடல் — Kuthalam.in'), 'Search Kuthalam directory, temples, trains, hospitals and shops.', '/search');
    echo '<h1>🔍 ' . h(t(['தேடல்','Search'])) . '</h1>';
    echo '<form class="searchbox" method="get"><input name="q" value="' . h($q) . '" placeholder="' . h(t(['தேடுங்கள்…','Search…'])) . '"><button class="btn btn-gold">🔍</button></form>';
    if ($q !== '') {
        $items = get_items('(title LIKE ? OR title_ta LIKE ? OR body LIKE ? OR body_ta LIKE ? OR address LIKE ? OR category LIKE ?)',
            ["%$q%","%$q%","%$q%","%$q%","%$q%","%$q%"], 'featured DESC, sort_order ASC', 100);
        echo items_grid($items);
    }
    render_bottom(); exit;
}

if (in_array($page, ['about','terms','privacy'], true)) {
    $titles = ['about'=>page_title('About Kuthalam.in','Kuthalam.in பற்றி'),'terms'=>page_title('Terms & Conditions','விதிமுறைகள்'),'privacy'=>page_title('Privacy Policy','தனியுரிமைக் கொள்கை')];
    render_top($titles[$page], $titles[$page] . ' · Kuthalam.in', '/' . $page);
    echo '<h1>' . h($titles[$page]) . '</h1>';
    echo '<p class="muted">' . h(t(['கடைசியாகப் புதுப்பிக்கப்பட்டது','Last updated'])) . ': ' . h(setting('legal_updated','2026-12-27')) . '</p>';
    $custom = setting('legal_' . $page . '_' . lang());
    if ($custom !== '') {
        echo '<div class="card">' . nl2br(h($custom)) . '</div>';
    } else {
        echo legal_default($page);
    }
    echo disclaimer_box();
    render_bottom(); exit;
}

if ($page === 'contact') {
    render_top(page_title('Contact / Add Business — Kuthalam.in','தொடர்பு / வணிகம் சேர் — Kuthalam.in'),
        'Contact Kuthalam.in by email info@kuthalam.in. Add your business, shop, hospital or service.', '/contact');
    echo '<h1>✉️ ' . h(t(['தொடர்பு / உங்கள் வணிகத்தைச் சேர்க்கவும்','Contact / Add Your Business'])) . '</h1>';
    echo '<div class="card"><p>' . h(t(['அனைத்து விசாரணைகளும் மின்னஞ்சல் வழியாக மட்டுமே:','All enquiries by email only:'])) . ' <a href="mailto:' . h($email) . '"><strong>' . h($email) . '</strong></a></p>';
    echo '<p>📘 <a href="' . h($facebook) . '" target="_blank" rel="noopener">fb/kuthalampage</a> · 📍 ' . h(setting('address')) . '</p></div>';
    if ($contactMsg === 'ok') echo '<div class="card">✅ ' . h(t(['நன்றி! உங்கள் விசாரணை சேமிக்கப்பட்டது.','Thank you! Your enquiry has been saved.'])) . ' <a href="mailto:' . h($email) . '">' . h(t(['மின்னஞ்சல் வழியாகவும் அனுப்பவும்','Also send by email'])) . '</a></div>';
    elseif ($contactMsg === 'rate') echo '<div class="card">⚠️ ' . h(t(['அதிக விசாரணைகள். சிறிது நேரம் கழித்து முயற்சிக்கவும்.','Too many enquiries. Please try again later.'])) . '</div>';
    elseif ($contactMsg === 'missing') echo '<div class="card">⚠️ ' . h(t(['பெயர் மற்றும் செய்தி தேவை.','Name and message are required.'])) . '</div>';
    echo '<form class="enquiry" method="post">' . csrf_field();
    echo '<label>' . h(t(['உங்கள் பெயர்','Your name'])) . ' *<input name="name" required maxlength="160"></label>';
    echo '<label>' . h(t(['உங்கள் மின்னஞ்சல் / தொடர்பு','Your email / contact'])) . '<input name="contact" maxlength="200"></label>';
    echo '<label>' . h(t(['தலைப்பு','Subject'])) . '<select name="subject"><option>Add Business</option><option>Enquiry</option><option>Correction</option><option>Paid Listing</option><option>Other</option></select></label>';
    echo '<label>' . h(t(['செய்தி','Message'])) . ' *<textarea name="message" rows="5" required></textarea></label>';
    echo '<input class="hp" name="website" tabindex="-1" autocomplete="off">';
    echo '<button class="btn btn-green" type="submit">' . h(t(['அனுப்பவும்','Send Enquiry'])) . '</button></form>';
    render_bottom(); exit;
}

http_response_code(404);
render_top(page_title('Page Not Found','பக்கம் கிடைக்கவில்லை'), 'Kuthalam.in page not found.', '/404');
echo '<h1>404</h1><p>' . h(t(['பக்கம் கிடைக்கவில்லை.','Page not found.'])) . ' <a href="/">' . h(t(['முகப்புக்குச் செல்லவும்','Go home'])) . '</a></p>';
render_bottom();

function legal_default(string $page): string {
    global $email, $facebook;
    $ta = lang() === 'ta';
    if ($page === 'about') {
        $body = $ta
            ? "Kuthalam.in என்பது குத்தாலம் 609801 மக்களுக்காக உதவும் மனப்பான்மையுடன் உருவாக்கப்பட்ட உள்ளூர் தகவல் தளம். காவிரிக் கரையில் உள்ள ஸ்ரீ உக்தவேதீஸ்வரர் கோயில் நகரத்தின் கோயில்கள், நவகிரக கோயில்கள், ரயில் மற்றும் பேருந்து நேரங்கள், மருத்துவமனைகள், மருந்துக் கடைகள், உள்ளூர் கடைகள், அவசர எண்கள், செய்திகள், திருவிழாக்கள் மற்றும் அருகிலுள்ள சுற்றுலா இடங்கள் அனைத்தும் தமிழ் முதன்மையாக, ஆங்கிலத்துடன் ஒரே இடத்தில்.\n\nதொடர்பு: $email\nஅதிகாரப்பூர்வ Facebook: fb/kuthalampage"
            : "Kuthalam.in is a local information platform created with a helping mindset for the people of Kuthalam 609801. Temples, Navagraha temples, train and bus timings, hospitals, medical shops, local shops, emergency numbers, news, festivals and nearby tourist places of the Sri Uthavedeeswarar Temple town on the banks of the Kaveri — all in one place, Tamil first with English.\n\nContact: $email\nOfficial Facebook: fb/kuthalampage";
    } elseif ($page === 'terms') {
        $body = $ta
            ? "1. பொது வழிகாட்டுதல் மட்டுமே\nஇந்த தளத்தின் தகவல்கள் பொதுவான வழிகாட்டுதலுக்காக மட்டுமே.\n\n2. துல்லியம்\nநேரங்கள், விலைகள், தொலைபேசி எண்கள் மாறலாம். மருத்துவம், பயணம், அவசரம் ஆகியவற்றுக்கு அதிகாரப்பூர்வ இணையதளங்கள் / அதிகாரிகளிடம் சரிபார்க்கவும்.\n\n3. அரசு இணைப்பு இல்லை\nஇந்த தளம் எந்த அரசு அமைப்புடனும் இணைக்கப்படவில்லை.\n\n4. பட்டியல்கள்\nவணிகப் பட்டியல்களின் தகவல்களுக்கு அந்த வணிகங்களே பொறுப்பு. தவறான தகவலை $email என்ற முகவரிக்குத் தெரிவிக்கவும்.\n\n5. வெளி இணைப்புகள்\nNTES, IRCTC, TNSTC போன்ற வெளி இணைப்புகளுக்கு அந்த தளங்களின் விதிகள் பொருந்தும்.\n\n6. பொறுப்பு வரம்பு\nஇந்த தளத்தின் தகவல்களைப் பயன்படுத்துவதால் ஏற்படும் இழப்புக்கு நாங்கள் பொறுப்பல்ல.\n\n7. மாற்றங்கள்\nஇந்த விதிமுறைகள் எப்போது வேண்டுமானாலும் புதுப்பிக்கப்படலாம்.\n\nதொடர்பு: $email"
            : "1. General guidance only\nInformation on this site is for general guidance only.\n\n2. Accuracy\nTimings, prices and phone numbers can change. For medical, travel and emergency matters, verify with official websites/authorities.\n\n3. No government affiliation\nThis platform is not affiliated with any government body.\n\n4. Listings\nBusinesses are responsible for their listing information. Report corrections to $email.\n\n5. External links\nExternal sites such as NTES, IRCTC and TNSTC have their own terms.\n\n6. Limitation of liability\nWe are not liable for loss arising from use of information on this site.\n\n7. Changes\nThese terms may be updated at any time.\n\nContact: $email";
    } else {
        $body = $ta
            ? "நாங்கள் சேகரிப்பது\nவிசாரணைப் படிவத்தில் நீங்கள் தரும் பெயர், தொடர்பு விவரம் மற்றும் செய்தி மட்டுமே.\n\nபயன்பாடு\nஉங்கள் விசாரணைக்குப் பதிலளிக்கவும் பட்டியல்களை நிர்வகிக்கவும் மட்டுமே. தனிப்பட்ட தரவை நாங்கள் விற்க மாட்டோம்.\n\nமின்னஞ்சல்\nதொடர்பு $email வழியாக மட்டுமே.\n\nகுக்கீகள்\nமொழித் தேர்வு (தமிழ்/ஆங்கிலம்) மற்றும் நிர்வாகி உள்நுழைவுக்கு மட்டுமே குக்கீகள். பகுப்பாய்வு கருவிகள் சேர்க்கப்பட்டால் இந்தப் பக்கம் புதுப்பிக்கப்படும்.\n\nமூன்றாம் தரப்பு சேவைகள்\nவானிலை (Open-Meteo), வரைபடங்கள், NTES/IRCTC இணைப்புகள் அந்தந்த சேவைகளின் கொள்கைகளுக்கு உட்பட்டவை.\n\nதரவு நீக்கம்\nஉங்கள் தரவை நீக்க $email என்ற முகவரிக்கு எழுதவும்.\n\nகுழந்தைகள்\nஇந்த தளம் குழந்தைகளிடமிருந்து வேண்டுமென்றே தரவு சேகரிக்காது."
            : "What we collect\nOnly the name, contact detail and message you give in the enquiry form.\n\nHow we use it\nOnly to reply to your enquiry and manage listings. We do not sell personal data.\n\nEmail\nContact is by email only: $email.\n\nCookies\nCookies are used only for language choice (Tamil/English) and admin login. If analytics tools are added, this page will be updated.\n\nThird-party services\nWeather (Open-Meteo), maps and NTES/IRCTC links are subject to those services' policies.\n\nData deletion\nWrite to $email to request deletion of your data.\n\nChildren\nThis site does not knowingly collect data from children.";
    }
    return '<div class="card">' . nl2br(h($body)) . '</div>';
}
