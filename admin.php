<?php
require __DIR__ . '/lib.php';
security_headers();
header('X-Robots-Tag: noindex, nofollow');
if (!is_installed()) { header('Location: /install.php'); exit; }
start_secure_session();

function admin_head(string $title): void {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<meta name="robots" content="noindex,nofollow"><title>' . h($title) . ' · Kuthalam.in Admin</title>';
    echo '<style>body{font-family:system-ui,sans-serif;background:#fffaf0;color:#431407;margin:0}main{max-width:1050px;margin:0 auto;padding:18px 14px 60px}'
        . '.card{background:#fff;border:1px solid #f3e2bb;border-radius:16px;padding:16px;margin:14px 0}'
        . 'input,textarea,select{padding:10px;border:1px solid #e7c98a;border-radius:10px;width:100%;font-size:15px;margin:4px 0 10px}'
        . 'label{font-weight:700;font-size:14px}.btn{display:inline-block;background:#f59e0b;color:#fff;border:0;padding:10px 16px;border-radius:999px;font-weight:800;cursor:pointer}'
        . '.btn-green{background:#16a34a}.btn-rose{background:#be185d}.btn-white{background:#fff;color:#7c2d12;border:1px solid #f0d9a8}'
        . 'table{width:100%;border-collapse:collapse}th,td{padding:8px;border-bottom:1px solid #f3e2bb;text-align:left;font-size:14px}'
        . '.tabs{display:flex;gap:7px;flex-wrap:wrap}.tabs a{padding:8px 13px;background:#fff;border:1px solid #f0d9a8;border-radius:999px;color:#431407;text-decoration:none;font-weight:800}'
        . '.msg{background:#ecfdf5;border:1px solid #a7f3d0;padding:12px;border-radius:12px}.err{background:#fff1f2;border:1px solid #fecdd3;padding:12px;border-radius:12px}'
        . '.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px}</style></head><body><main>';
}
function admin_foot(): void { echo '</main></body></html>'; }
function require_admin(): void {
    if (empty($_SESSION['admin_id'])) { header('Location: /admin'); exit; }
}

// ---------- LOGIN / LOGOUT ----------
$action = $_GET['action'] ?? '';
if ($action === 'logout') {
    $_SESSION = []; session_destroy();
    header('Location: /admin'); exit;
}
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'login') {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address=? AND success=0 AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
    $st->execute([$ip]);
    if ((int)$st->fetchColumn() >= 5) {
        $loginError = 'Too many failed attempts. Please wait 15 minutes.';
    } else {
        $st = db()->prepare('SELECT * FROM admins WHERE username=? LIMIT 1');
        $st->execute([$username]);
        $admin = $st->fetch();
        $ok = $admin && password_verify($password, $admin['password_hash']);
        $ins = db()->prepare('INSERT INTO login_attempts (username,ip_address,success) VALUES (?,?,?)');
        $ins->execute([$username, $ip, $ok ? 1 : 0]);
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            $_SESSION['last_seen'] = time();
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            audit('login', $username);
            header('Location: /admin'); exit;
        }
        $loginError = 'Invalid username or password.';
    }
}
if (empty($_SESSION['admin_id'])) {
    admin_head('Admin Login');
    echo '<div class="card" style="max-width:440px;margin:40px auto"><h1>🔒 Kuthalam.in Admin</h1>';
    echo '<p>நிர்வாகி உள்நுழைவு · Owner only. No public registration.</p>';
    if ($loginError) echo '<div class="err">' . h($loginError) . '</div>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="form" value="login">';
    echo '<label>Username<input name="username" required autocomplete="username"></label>';
    echo '<label>Password<input type="password" name="password" required autocomplete="current-password"></label>';
    echo '<button class="btn btn-green" type="submit">Login</button></form>';
    echo '<p><a href="/">← Back to website</a></p></div>';
    admin_foot(); exit;
}
require_admin();
$tab = $_GET['tab'] ?? 'dashboard';
$msg = '';

// ---------- POST ACTIONS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = $_POST['form'] ?? '';
    try {
        if ($form === 'item_save') {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                trim((string)$_POST['kind']), trim((string)$_POST['category']),
                trim((string)$_POST['title']), trim((string)$_POST['title_ta']),
                trim((string)$_POST['body']), trim((string)$_POST['body_ta']),
                trim((string)$_POST['address']), trim((string)$_POST['phone']),
                trim((string)$_POST['whatsapp']), trim((string)$_POST['timing']),
                trim((string)$_POST['offer_text']), trim((string)$_POST['event_date']),
                isset($_POST['featured']) ? 1 : 0, isset($_POST['visible']) ? 1 : 0,
                in_array($_POST['contact_visibility'] ?? 'default', ['default','show','hide','paid'], true) ? $_POST['contact_visibility'] : 'default',
                (int)($_POST['sort_order'] ?? 0),
            ];
            if ($data[2] === '') throw new RuntimeException('Title is required.');
            if ($id > 0) {
                $sql = 'UPDATE items SET kind=?,category=?,title=?,title_ta=?,body=?,body_ta=?,address=?,phone=?,whatsapp=?,timing=?,offer_text=?,event_date=?,featured=?,visible=?,contact_visibility=?,sort_order=? WHERE id=?';
                $data[] = $id;
                db()->prepare($sql)->execute($data);
                audit('item_update', (string)$id);
            } else {
                $sql = 'INSERT INTO items (kind,category,title,title_ta,body,body_ta,address,phone,whatsapp,timing,offer_text,event_date,featured,visible,contact_visibility,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                db()->prepare($sql)->execute($data);
                audit('item_create', $data[2]);
            }
            $msg = 'Saved.';
        } elseif ($form === 'item_delete') {
            db()->prepare('DELETE FROM items WHERE id=?')->execute([(int)$_POST['id']]);
            audit('item_delete', (string)$_POST['id']);
            $msg = 'Deleted.';
        } elseif ($form === 'settings_save') {
            foreach (['siteName','tagline','taglineTa','announcement','announcementTa','heroTitle','heroTitleTa','heroSubtitle','heroSubtitleTa','heroImage','email','contactMode','contactPhone','whatsapp','facebookUrl','address','gold_rate_gram','gold_rate_date','gold_rate_note','gold_source_url','legal_updated'] as $k) {
                if (isset($_POST[$k])) set_setting($k, trim((string)$_POST[$k]));
            }
            audit('settings_save');
            $msg = 'Settings saved.';
        } elseif ($form === 'legal_save') {
            foreach (['about','terms','privacy'] as $p) {
                foreach (['ta','en'] as $l) {
                    $k = 'legal_' . $p . '_' . $l;
                    if (isset($_POST[$k])) set_setting($k, trim((string)$_POST[$k]));
                }
            }
            if (isset($_POST['legal_updated'])) set_setting('legal_updated', trim((string)$_POST['legal_updated']));
            audit('legal_save');
            $msg = 'Legal pages saved. Empty box = built-in default text.';
        } elseif ($form === 'category_contact_save') {
            foreach (categories() as $slug => $c) {
                $mode = $_POST['cat_' . $slug] ?? null;
                if (in_array($mode, ['show','hide'], true)) {
                    db()->prepare('INSERT INTO category_contact (category,mode) VALUES (?,?) ON DUPLICATE KEY UPDATE mode=VALUES(mode)')->execute([$slug,$mode]);
                }
            }
            audit('category_contact_save');
            $msg = 'Paid/contact control saved.';
        } elseif ($form === 'gallery_add') {
            $path = trim((string)($_POST['image_path'] ?? ''));
            if (!empty($_FILES['image']['tmp_name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                if ($_FILES['image']['size'] > 5 * 1024 * 1024) throw new RuntimeException('Image too large (max 5 MB).');
                $info = getimagesize($_FILES['image']['tmp_name']);
                $allowed = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_WEBP=>'webp', IMAGETYPE_GIF=>'gif'];
                if (!$info || !isset($allowed[$info[2]])) throw new RuntimeException('Only JPG, PNG, WebP or GIF images allowed.');
                $name = bin2hex(random_bytes(12)) . '.' . $allowed[$info[2]];
                $dest = __DIR__ . '/uploads/' . $name;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) throw new RuntimeException('Upload failed. Check uploads folder permission.');
                $path = 'uploads/' . $name;
            }
            if ($path === '') throw new RuntimeException('Choose an image or enter an image path.');
            db()->prepare('INSERT INTO gallery (image_path,caption_en,caption_ta,credit,credit_url,sort_order,visible) VALUES (?,?,?,?,?,?,1)')
                ->execute([$path, trim((string)$_POST['caption_en']), trim((string)$_POST['caption_ta']), trim((string)$_POST['credit']), trim((string)$_POST['credit_url']), (int)($_POST['sort_order'] ?? 0)]);
            audit('gallery_add', $path);
            $msg = 'Gallery picture added.';
        } elseif ($form === 'gallery_delete') {
            db()->prepare('DELETE FROM gallery WHERE id=?')->execute([(int)$_POST['id']]);
            audit('gallery_delete', (string)$_POST['id']);
            $msg = 'Gallery picture removed.';
        } elseif ($form === 'enquiry_done') {
            db()->prepare('UPDATE enquiries SET is_done=1 WHERE id=?')->execute([(int)$_POST['id']]);
            $msg = 'Marked done.';
        } elseif ($form === 'enquiry_delete') {
            db()->prepare('DELETE FROM enquiries WHERE id=?')->execute([(int)$_POST['id']]);
            $msg = 'Enquiry deleted.';
        } elseif (strpos($form, 'news_') === 0) {
            require_once __DIR__ . '/private/news-fetch.php';
            if (!news_tables_exist()) throw new RuntimeException('News tables not found. Run private/migration-news-feed.sql first (see PATCH-README).');
            if ($form === 'news_source_save') {
                $id = (int)($_POST['id'] ?? 0);
                $name = trim((string)($_POST['name'] ?? ''));
                $url = trim((string)($_POST['url'] ?? ''));
                $area = trim((string)($_POST['area'] ?? 'tamilnadu'));
                if (!isset(news_areas()[$area])) throw new RuntimeException('Choose a valid area.');
                if ($name === '') throw new RuntimeException('Source name is required.');
                [$urlOk, $urlErr] = news_validate_feed_url($url);
                if (!$urlOk) throw new RuntimeException($urlErr);
                $enabled = isset($_POST['enabled']) ? 1 : 0;
                $sort = (int)($_POST['sort_order'] ?? 0);
                if ($id > 0) {
                    db()->prepare('UPDATE news_sources SET name=?,url=?,area=?,enabled=?,sort_order=? WHERE id=?')
                        ->execute([$name,$url,$area,$enabled,$sort,$id]);
                    audit('news_source_update', (string)$id);
                } else {
                    db()->prepare('INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES (?,?,?,?,?,?)')
                        ->execute([$name,$url,$area,'ta',$enabled,$sort]);
                    audit('news_source_create', $name);
                }
                $msg = 'News source saved.';
            } elseif ($form === 'news_source_delete') {
                db()->prepare('DELETE FROM news_sources WHERE id=?')->execute([(int)$_POST['id']]);
                audit('news_source_delete', (string)$_POST['id']);
                $msg = 'News source deleted.';
            } elseif ($form === 'news_source_toggle') {
                db()->prepare('UPDATE news_sources SET enabled=1-enabled WHERE id=?')->execute([(int)$_POST['id']]);
                $msg = 'News source updated.';
            } elseif ($form === 'news_refresh_now') {
                [$total, $lines] = news_refresh_all();
                audit('news_refresh_now', $total . ' headlines');
                $msg = 'News refreshed: ' . $total . ' headlines saved/updated. ' . implode(' | ', $lines);
            } elseif ($form === 'news_item_hide') {
                db()->prepare('UPDATE news_feed_items SET visible=1-visible WHERE id=?')->execute([(int)$_POST['id']]);
                $msg = 'Headline visibility updated.';
            } elseif ($form === 'news_item_delete') {
                db()->prepare('DELETE FROM news_feed_items WHERE id=?')->execute([(int)$_POST['id']]);
                $msg = 'Headline deleted.';
            } elseif ($form === 'news_settings_save') {
                set_setting('news_per_page', (string)max(5, min(60, (int)($_POST['news_per_page'] ?? 30))));
                set_setting('news_home_count', (string)max(1, min(12, (int)($_POST['news_home_count'] ?? 6))));
                audit('news_settings_save');
                $msg = 'News settings saved.';
            }
        } elseif ($form === 'password_change') {
            $new = (string)($_POST['new_password'] ?? '');
            if (strlen($new) < 10) throw new RuntimeException('Password must be at least 10 characters.');
            $hash = password_hash($new, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
            db()->prepare('UPDATE admins SET password_hash=? WHERE id=?')->execute([$hash, (int)$_SESSION['admin_id']]);
            audit('password_change');
            $msg = 'Password changed.';
        }
    } catch (Throwable $e) {
        $msg = 'Error: ' . $e->getMessage();
    }
}

// ---------- UI ----------
admin_head('Admin');
echo '<h1>🛕 Kuthalam.in Admin</h1><p>Welcome, ' . h($_SESSION['admin_name'] ?? 'Admin') . ' · <a href="/">View website</a> · <a href="/admin?action=logout">Logout</a></p>';
$tabs = ['dashboard'=>'Dashboard','items'=>'Content / Listings','paid'=>'💰 Paid / Contact','settings'=>'Site Settings','legal'=>'About / Terms / Privacy','gallery'=>'Hero & Gallery','enquiries'=>'Enquiries','newsfeed'=>'📰 News Feed','security'=>'🔒 Security'];
echo '<div class="tabs">';
foreach ($tabs as $k => $label) echo '<a href="/admin?tab=' . h($k) . '">' . h($label) . '</a>';
echo '</div>';
if ($msg) echo '<div class="msg" style="margin-top:12px">' . h($msg) . '</div>';

if ($tab === 'dashboard') {
    $counts = [];
    foreach (['items','enquiries','gallery','admins'] as $tbl) {
        $counts[$tbl] = (int)db()->query("SELECT COUNT(*) FROM $tbl")->fetchColumn();
    }
    echo '<div class="grid">';
    foreach ($counts as $k => $v) echo '<div class="card"><h2>' . h($v) . '</h2><p>' . h(ucfirst($k)) . '</p></div>';
    try {
        $newsCount = (int)db()->query('SELECT COUNT(*) FROM news_feed_items WHERE visible=1')->fetchColumn();
        echo '<div class="card"><h2>' . h($newsCount) . '</h2><p>News headlines (visible)</p></div>';
    } catch (Throwable $e) {}
    echo '</div><div class="card"><h2>Quick help</h2><p>Admin URL is <strong>/admin</strong> only — no public menu link. Contact is email-only (' . h(setting('email','info@kuthalam.in')) . ') until you change Site Settings. Commercial contact visibility is in 💰 Paid / Contact.</p></div>';
}

if ($tab === 'items') {
    $editId = (int)($_GET['edit'] ?? 0);
    $item = null;
    if ($editId > 0) {
        $st = db()->prepare('SELECT * FROM items WHERE id=?'); $st->execute([$editId]); $item = $st->fetch() ?: null;
    }
    $v = function ($k, $d = '') use ($item) { return h($item[$k] ?? $d); };
    echo '<div class="card"><h2>' . ($item ? 'Edit item #' . (int)$item['id'] : 'Add new item') . '</h2>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="form" value="item_save"><input type="hidden" name="id" value="' . (int)($item['id'] ?? 0) . '">';
    echo '<div class="grid"><div><label>Kind<select name="kind">';
    foreach (['listing','temple','news','event','banner','emergency'] as $k) echo '<option ' . (($item['kind'] ?? 'listing')===$k?'selected':'') . '>' . h($k) . '</option>';
    echo '</select></label></div><div><label>Category<select name="category"><option value="">(none)</option>';
    foreach (categories() as $slug => $c) echo '<option value="' . h($slug) . '" ' . (($item['category'] ?? '')===$slug?'selected':'') . '>' . h($slug . ' — ' . $c[1]) . '</option>';
    echo '</select></label></div></div>';
    echo '<label>Title (English)<input name="title" required value="' . $v('title') . '"></label>';
    echo '<label>Title (Tamil) தலைப்பு<input name="title_ta" value="' . $v('title_ta') . '"></label>';
    echo '<label>Body (English)<textarea name="body" rows="4">' . $v('body') . '</textarea></label>';
    echo '<label>Body (Tamil) விவரம்<textarea name="body_ta" rows="4">' . $v('body_ta') . '</textarea></label>';
    echo '<div class="grid"><div><label>Address<input name="address" value="' . $v('address') . '"></label></div>';
    echo '<div><label>Phone<input name="phone" value="' . $v('phone') . '"></label></div>';
    echo '<div><label>WhatsApp<input name="whatsapp" value="' . $v('whatsapp') . '"></label></div>';
    echo '<div><label>Timing<input name="timing" value="' . $v('timing') . '"></label></div>';
    echo '<div><label>Offer / District / Train No.<input name="offer_text" value="' . $v('offer_text') . '"></label></div>';
    echo '<div><label>Event date<input name="event_date" value="' . $v('event_date') . '"></label></div>';
    echo '<div><label>Sort order<input type="number" name="sort_order" value="' . $v('sort_order','0') . '"></label></div>';
    echo '<div><label>Contact visibility<select name="contact_visibility">';
    foreach (['default'=>'Default (category rule)','show'=>'Show contact','hide'=>'Hide contact','paid'=>'Paid / Featured — show'] as $k=>$label) {
        echo '<option value="' . h($k) . '" ' . (($item['contact_visibility'] ?? 'default')===$k?'selected':'') . '>' . h($label) . '</option>';
    }
    echo '</select></label></div></div>';
    echo '<label><input type="checkbox" name="featured" style="width:auto" ' . (!empty($item['featured'])?'checked':'') . '> Featured</label> ';
    echo '<label><input type="checkbox" name="visible" style="width:auto" ' . (($item['visible'] ?? 1)?'checked':'') . '> Visible</label><br><br>';
    echo '<button class="btn btn-green">Save</button> <a class="btn btn-white" href="/admin?tab=items">New / Clear</a></form></div>';

    $filterCat = trim((string)($_GET['cat'] ?? ''));
    $q = trim((string)($_GET['q'] ?? ''));
    echo '<div class="card"><h2>All content</h2><form method="get"><input type="hidden" name="tab" value="items">';
    echo '<div class="grid"><div><label>Category<select name="cat"><option value="">All</option>';
    foreach (categories() as $slug=>$c) echo '<option value="' . h($slug) . '" ' . ($filterCat===$slug?'selected':'') . '>' . h($slug) . '</option>';
    echo '</select></label></div><div><label>Search<input name="q" value="' . h($q) . '"></label></div></div><button class="btn">Filter</button></form>';
    $where = '1=1'; $params = [];
    if ($filterCat !== '') { $where .= ' AND category=?'; $params[] = $filterCat; }
    if ($q !== '') { $where .= ' AND (title LIKE ? OR title_ta LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
    $st = db()->prepare("SELECT * FROM items WHERE $where ORDER BY category ASC, sort_order ASC, id ASC LIMIT 400");
    $st->execute($params);
    echo '<div style="overflow-x:auto"><table><tr><th>ID</th><th>Kind/Category</th><th>Title</th><th>Phone</th><th>Visible</th><th></th></tr>';
    foreach ($st->fetchAll() as $r) {
        echo '<tr><td>' . (int)$r['id'] . '</td><td>' . h($r['kind'] . ' / ' . $r['category']) . '</td><td>' . h($r['title']) . '</td><td>' . h($r['phone']) . '</td><td>' . ($r['visible']?'Yes':'No') . '</td>';
        echo '<td><a href="/admin?tab=items&edit=' . (int)$r['id'] . '">Edit</a> ';
        echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Delete this item?\')">' . csrf_field() . '<input type="hidden" name="form" value="item_delete"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-rose" style="padding:5px 10px">Delete</button></form></td></tr>';
    }
    echo '</table></div></div>';
}

if ($tab === 'paid') {
    $overrides = [];
    foreach (db()->query('SELECT category, mode FROM category_contact') as $r) $overrides[$r['category']] = $r['mode'];
    echo '<div class="card"><h2>💰 Paid / Contact Control</h2><p>Emergency, hospital, government, temple, train and bus contacts always show. For commercial categories choose Show or Hide. Hidden listings show “Contact Admin” (' . h(setting('email','info@kuthalam.in')) . ') and hidden numbers are never sent to public visitors. Per-listing override is in Content editor (Default / Show / Hide / Paid-Featured).</p>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="form" value="category_contact_save"><table><tr><th>Category</th><th>Contact</th></tr>';
    foreach (categories() as $slug => $c) {
        if ($c[4] === 'always') {
            echo '<tr><td>' . h($c[2] . ' ' . $c[1]) . '</td><td><strong>Always show</strong></td></tr>';
        } else {
            $mode = $overrides[$slug] ?? $c[4];
            echo '<tr><td>' . h($c[2] . ' ' . $c[1]) . '</td><td><select name="cat_' . h($slug) . '" style="width:auto">';
            echo '<option value="show" ' . ($mode==='show'?'selected':'') . '>Show contact</option>';
            echo '<option value="hide" ' . ($mode==='hide'?'selected':'') . '>Hide — paid only</option></select></td></tr>';
        }
    }
    echo '</table><br><button class="btn btn-green">Save</button></form></div>';
}

if ($tab === 'settings') {
    $fields = [
        'siteName'=>'Site name','tagline'=>'Tagline (English)','taglineTa'=>'Tagline (Tamil)',
        'announcement'=>'Announcement (English)','announcementTa'=>'Announcement (Tamil)',
        'heroTitle'=>'Hero title (English)','heroTitleTa'=>'Hero title (Tamil)',
        'heroSubtitle'=>'Hero subtitle (English)','heroSubtitleTa'=>'Hero subtitle (Tamil)',
        'heroImage'=>'Hero image path (e.g. assets/temple-hero.jpg or uploads/...)',
        'email'=>'Contact email','contactPhone'=>'Contact mobile (only if mode=call)','whatsapp'=>'WhatsApp number (only if mode=whatsapp)',
        'facebookUrl'=>'Official Facebook URL','address'=>'Address',
        'gold_rate_gram'=>'Gold 22K rate per gram (₹)','gold_rate_date'=>'Gold rate date','gold_rate_note'=>'Gold rate note',
        'gold_source_url'=>'Gold source URL for cron refresh (optional)','legal_updated'=>'Legal pages last-updated date',
    ];
    echo '<div class="card"><h2>Site Settings</h2><form method="post">' . csrf_field() . '<input type="hidden" name="form" value="settings_save">';
    echo '<label>Contact mode<select name="contactMode">';
    foreach (['email'=>'Email only (recommended now)','whatsapp'=>'WhatsApp','call'=>'Call / mobile'] as $k=>$label) {
        echo '<option value="' . h($k) . '" ' . (setting('contactMode','email')===$k?'selected':'') . '>' . h($label) . '</option>';
    }
    echo '</select></label>';
    foreach ($fields as $k=>$label) {
        $val = setting($k);
        if (strpos($k,'Subtitle')!==false || strpos($k,'announcement')===0) {
            echo '<label>' . h($label) . '<textarea name="' . h($k) . '" rows="3">' . h($val) . '</textarea></label>';
        } else {
            echo '<label>' . h($label) . '<input name="' . h($k) . '" value="' . h($val) . '"></label>';
        }
    }
    echo '<button class="btn btn-green">Save Settings</button></form></div>';
}

if ($tab === 'legal') {
    echo '<div class="card"><h2>About / Terms / Privacy</h2><p>Leave a box empty to use the built-in strong default text. Your disclaimer is always shown.</p>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="form" value="legal_save">';
    foreach (['about'=>'About','terms'=>'Terms & Conditions','privacy'=>'Privacy Policy'] as $p=>$label) {
        foreach (['ta'=>'Tamil','en'=>'English'] as $l=>$lname) {
            $k = 'legal_' . $p . '_' . $l;
            echo '<label>' . h($label . ' (' . $lname . ')') . '<textarea name="' . h($k) . '" rows="7">' . h(setting($k)) . '</textarea></label>';
        }
    }
    echo '<label>Last-updated date<input name="legal_updated" value="' . h(setting('legal_updated','2026-12-27')) . '"></label>';
    echo '<button class="btn btn-green">Save Legal Pages</button></form></div>';
}

if ($tab === 'gallery') {
    echo '<div class="card"><h2>Hero & Gallery</h2><p>Hero image path is in Site Settings. Upload live Kuthalam pictures here (JPG/PNG/WebP/GIF, max 5 MB).</p>';
    echo '<form method="post" enctype="multipart/form-data">' . csrf_field() . '<input type="hidden" name="form" value="gallery_add">';
    echo '<label>Upload image<input type="file" name="image" accept="image/*"></label>';
    echo '<label>OR image path<input name="image_path" placeholder="assets/temple-hero.jpg"></label>';
    echo '<label>Caption (English)<input name="caption_en"></label><label>Caption (Tamil)<input name="caption_ta"></label>';
    echo '<label>Credit<input name="credit" placeholder="Photo: Balaji"></label><label>Credit URL<input name="credit_url"></label>';
    echo '<label>Sort order<input type="number" name="sort_order" value="0"></label>';
    echo '<button class="btn btn-green">Add Picture</button></form></div>';
    echo '<div class="card"><h2>Current gallery</h2><table><tr><th>Image</th><th>Caption</th><th>Credit</th><th></th></tr>';
    foreach (db()->query('SELECT * FROM gallery ORDER BY sort_order ASC, id ASC') as $g) {
        echo '<tr><td><img src="/' . h(ltrim($g['image_path'],'/')) . '" style="width:90px;height:70px;object-fit:cover;border-radius:10px"></td><td>' . h($g['caption_en']) . '<br>' . h($g['caption_ta']) . '</td><td>' . h($g['credit']) . '</td>';
        echo '<td><form method="post" onsubmit="return confirm(\'Remove picture?\')">' . csrf_field() . '<input type="hidden" name="form" value="gallery_delete"><input type="hidden" name="id" value="' . (int)$g['id'] . '"><button class="btn btn-rose" style="padding:5px 10px">Delete</button></form></td></tr>';
    }
    echo '</table></div>';
}

if ($tab === 'enquiries') {
    echo '<div class="card"><h2>Enquiries</h2><table><tr><th>Date</th><th>Name / Contact</th><th>Subject / Message</th><th>Status</th><th></th></tr>';
    foreach (db()->query('SELECT * FROM enquiries ORDER BY id DESC LIMIT 200') as $e) {
        echo '<tr><td>' . h($e['created_at']) . '</td><td>' . h($e['name']) . '<br>' . h($e['contact']) . '</td><td><strong>' . h($e['subject']) . '</strong><br>' . nl2br(h($e['message'])) . '</td><td>' . ($e['is_done']?'Done':'New') . '</td><td>';
        echo '<form method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="form" value="enquiry_done"><input type="hidden" name="id" value="' . (int)$e['id'] . '"><button class="btn btn-green" style="padding:5px 10px">Done</button></form> ';
        echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Delete enquiry?\')">' . csrf_field() . '<input type="hidden" name="form" value="enquiry_delete"><input type="hidden" name="id" value="' . (int)$e['id'] . '"><button class="btn btn-rose" style="padding:5px 10px">Delete</button></form>';
        echo '</td></tr>';
    }
    echo '</table></div>';
}

if ($tab === 'newsfeed') {
    require_once __DIR__ . '/private/news-fetch.php';
    echo '<div class="card"><h2>📰 News Feed — Free Tamil Daily News</h2>';
    if (!news_tables_exist()) {
        echo '<div class="err">News tables not found. Run <code>private/migration-news-feed.sql</code> in phpMyAdmin / MySQL first (see PATCH-README), then come back here.</div></div>';
    } else {
        echo '<p>Headlines are fetched free from Google News Tamil search feeds (Kuthalam, nearby districts, Tamil Nadu) and verified Tamil publisher RSS. Only headline, source, time and link are stored — full stories stay at the source.</p>';
        echo '<p><strong>Last refresh:</strong> ' . h(setting('news_last_refresh', 'Never')) . ' IST</p>';
        if (setting('news_last_status') !== '') echo '<pre style="white-space:pre-wrap;background:#fffaf0;border:1px solid #f3e2bb;border-radius:12px;padding:12px">' . h(setting('news_last_status')) . '</pre>';
        echo '<form method="post">' . csrf_field() . '<input type="hidden" name="form" value="news_refresh_now"><button class="btn btn-green">🔄 Refresh News Now</button></form>';
        echo '<p>Cron (hourly, cPanel): <code>/usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/cron/news-refresh.php</code></p>';
        echo '<div class="grid">';
        foreach (news_areas() as $slug => $a) {
            $st = db()->prepare('SELECT COUNT(*) FROM news_feed_items WHERE visible=1 AND area=?');
            $st->execute([$slug]);
            echo '<div class="card"><h2>' . (int)$st->fetchColumn() . '</h2><p>' . h($a[0] . ' · ' . $a[1]) . '</p></div>';
        }
        echo '</div></div>';

        $editSource = null;
        $editSourceId = (int)($_GET['edit_source'] ?? 0);
        if ($editSourceId > 0) {
            $st = db()->prepare('SELECT * FROM news_sources WHERE id=?'); $st->execute([$editSourceId]);
            $editSource = $st->fetch() ?: null;
        }
        echo '<div class="card"><h2>' . ($editSource ? 'Edit news source #' . (int)$editSource['id'] : 'Add news source') . '</h2>';
        echo '<form method="post">' . csrf_field() . '<input type="hidden" name="form" value="news_source_save"><input type="hidden" name="id" value="' . (int)($editSource['id'] ?? 0) . '">';
        echo '<label>Source name<input name="name" required value="' . h($editSource['name'] ?? '') . '" placeholder="Google News — குத்தாலம்"></label>';
        echo '<label>Feed URL (RSS)<input name="url" required value="' . h($editSource['url'] ?? '') . '" placeholder="https://news.google.com/rss/search?q=...&hl=ta&gl=IN&ceid=IN:ta"></label>';
        echo '<div class="grid"><div><label>Area / Keyword group<select name="area">';
        foreach (news_areas() as $slug => $a) {
            echo '<option value="' . h($slug) . '" ' . (($editSource['area'] ?? 'kuthalam') === $slug ? 'selected' : '') . '>' . h($a[0] . ' · ' . $a[1]) . '</option>';
        }
        echo '</select></label></div><div><label>Sort order<input type="number" name="sort_order" value="' . h($editSource['sort_order'] ?? 0) . '"></label></div></div>';
        echo '<label><input type="checkbox" name="enabled" style="width:auto" ' . (($editSource['enabled'] ?? 1) ? 'checked' : '') . '> Enabled</label><br><br>';
        echo '<button class="btn btn-green">Save Source</button> <a class="btn btn-white" href="/admin?tab=newsfeed">New / Clear</a></form></div>';

        echo '<div class="card"><h2>News sources</h2><div style="overflow-x:auto"><table><tr><th>Name</th><th>Area</th><th>Enabled</th><th>Last fetch / status</th><th></th></tr>';
        foreach (db()->query('SELECT * FROM news_sources ORDER BY sort_order ASC, id ASC') as $src) {
            echo '<tr><td><strong>' . h($src['name']) . '</strong><br><small>' . h($src['url']) . '</small></td><td>' . h($src['area']) . '</td><td>' . ($src['enabled'] ? 'Yes' : 'No') . '</td>';
            echo '<td>' . h($src['last_fetched_at'] ?? '') . '<br><small>' . h($src['last_status']) . '</small></td><td>';
            echo '<a href="/admin?tab=newsfeed&edit_source=' . (int)$src['id'] . '">Edit</a> ';
            echo '<form method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="form" value="news_source_toggle"><input type="hidden" name="id" value="' . (int)$src['id'] . '"><button class="btn btn-white" style="padding:5px 10px">' . ($src['enabled'] ? 'Disable' : 'Enable') . '</button></form> ';
            echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Delete this news source?\')">' . csrf_field() . '<input type="hidden" name="form" value="news_source_delete"><input type="hidden" name="id" value="' . (int)$src['id'] . '"><button class="btn btn-rose" style="padding:5px 10px">Delete</button></form>';
            echo '</td></tr>';
        }
        echo '</table></div></div>';

        echo '<div class="card"><h2>News display settings</h2><form method="post">' . csrf_field() . '<input type="hidden" name="form" value="news_settings_save">';
        echo '<div class="grid"><div><label>Headlines per page (5–60)<input type="number" name="news_per_page" min="5" max="60" value="' . h(setting('news_per_page', '30')) . '"></label></div>';
        echo '<div><label>Homepage daily news count (1–12)<input type="number" name="news_home_count" min="1" max="12" value="' . h(setting('news_home_count', '6')) . '"></label></div></div>';
        echo '<button class="btn btn-green">Save News Settings</button></form></div>';

        echo '<div class="card"><h2>Latest headlines</h2><div style="overflow-x:auto"><table><tr><th>Published (IST)</th><th>Area</th><th>Headline / Source</th><th>Visible</th><th></th></tr>';
        foreach (db()->query('SELECT * FROM news_feed_items ORDER BY published_at DESC, id DESC LIMIT 60') as $n) {
            echo '<tr><td>' . h($n['published_at']) . '</td><td>' . h($n['area']) . '</td>';
            echo '<td><a href="' . h($n['link']) . '" target="_blank" rel="noopener">' . h($n['title']) . '</a><br><small>' . h($n['source_name']) . '</small></td>';
            echo '<td>' . ($n['visible'] ? 'Yes' : 'Hidden') . '</td><td>';
            echo '<form method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="form" value="news_item_hide"><input type="hidden" name="id" value="' . (int)$n['id'] . '"><button class="btn btn-white" style="padding:5px 10px">' . ($n['visible'] ? 'Hide' : 'Show') . '</button></form> ';
            echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Delete this headline?\')">' . csrf_field() . '<input type="hidden" name="form" value="news_item_delete"><input type="hidden" name="id" value="' . (int)$n['id'] . '"><button class="btn btn-rose" style="padding:5px 10px">Delete</button></form>';
            echo '</td></tr>';
        }
        echo '</table></div></div>';
    }
}

if ($tab === 'security') {
    echo '<div class="card"><h2>🔒 Security</h2><ul>'
        . '<li>Admin only at <strong>/admin</strong> — no public menu link, no registration, no forgot-password page.</li>'
        . '<li>Only 1–2 admins. Add/reset admins only via server script <code>private/create-admin.php</code> (CLI) or database — see INSTALL-README.</li>'
        . '<li>Passwords hashed (Argon2id/bcrypt), login lockout after 5 failures / 15 minutes, login + audit logging.</li>'
        . '<li>Secure session cookies, 30-minute idle timeout, CSRF on every form, prepared statements, output escaping.</li>'
        . '<li>Delete <code>install.php</code> after installation. Keep backups. Force HTTPS in cPanel.</li></ul>';
    echo '<h3>Change my password</h3><form method="post">' . csrf_field() . '<input type="hidden" name="form" value="password_change">';
    echo '<label>New password (min 10 characters)<input type="password" name="new_password" required autocomplete="new-password"></label>';
    echo '<button class="btn btn-green">Change Password</button></form></div>';
    echo '<div class="card"><h2>Recent audit log</h2><table><tr><th>Date</th><th>Action</th><th>Detail</th><th>IP</th></tr>';
    foreach (db()->query('SELECT * FROM audit_log ORDER BY id DESC LIMIT 50') as $a) {
        echo '<tr><td>' . h($a['created_at']) . '</td><td>' . h($a['action']) . '</td><td>' . h($a['detail']) . '</td><td>' . h($a['ip_address']) . '</td></tr>';
    }
    echo '</table></div>';
}
admin_foot();
