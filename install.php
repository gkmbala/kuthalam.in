<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
security_headers();
header('X-Robots-Tag: noindex, nofollow');
$lock = __DIR__ . '/install.lock';
$configFile = __DIR__ . '/config.php';
$error = ''; $done = false; $cronToken = '';
if (file_exists($lock)) {
    http_response_code(403);
    exit('Installer is locked. Delete install.php from your server now. Admin: /admin');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim((string)($_POST['db_host'] ?? 'localhost'));
    $name = trim((string)($_POST['db_name'] ?? ''));
    $user = trim((string)($_POST['db_user'] ?? ''));
    $pass = (string)($_POST['db_pass'] ?? '');
    $adminUser = trim((string)($_POST['admin_user'] ?? ''));
    $adminPass = (string)($_POST['admin_pass'] ?? '');
    $adminPass2 = (string)($_POST['admin_pass2'] ?? '');
    try {
        if ($name === '' || $user === '' || $adminUser === '') throw new RuntimeException('Database name, database user and admin username are required.');
        if (strlen($adminPass) < 10) throw new RuntimeException('Admin password must be at least 10 characters.');
        if ($adminPass !== $adminPass2) throw new RuntimeException('Admin passwords do not match.');
        $pdo = new PDO('mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4', $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $seedFile = __DIR__ . '/private/seed.sql';
        if (!file_exists($seedFile)) throw new RuntimeException('private/seed.sql not found. Upload the full package again.');
        $sql = file_get_contents($seedFile);
        // Split statements safely enough for our generated seed (no semicolons inside unescaped strings except escaped content)
        $statements = preg_split('/;\s*\n/', $sql);
        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '' || strpos($stmt, '--') === 0) continue;
            $pdo->exec($stmt);
        }
        $count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        if ($count >= 2) throw new RuntimeException('Two admins already exist. Use private/create-admin.php on the server to reset a password.');
        $hash = password_hash($adminPass, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
        $st = $pdo->prepare('INSERT INTO admins (username,password_hash) VALUES (?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)');
        $st->execute([$adminUser, $hash]);
        $cronToken = bin2hex(random_bytes(24));
        $st = $pdo->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        $st->execute(['cron_token', $cronToken]);
        $config = "<?php\nreturn [\n    'db_host' => " . var_export($host, true) . ",\n    'db_name' => " . var_export($name, true) . ",\n    'db_user' => " . var_export($user, true) . ",\n    'db_pass' => " . var_export($pass, true) . ",\n];\n";
        if (file_put_contents($configFile, $config) === false) throw new RuntimeException('Could not write config.php. Check folder permission in cPanel File Manager.');
        @chmod($configFile, 0640);
        file_put_contents($lock, date('c') . "\n");
        $done = true;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Install Kuthalam.in</title>
<style>body{font-family:system-ui,sans-serif;background:#fffaf0;color:#431407}main{max-width:620px;margin:30px auto;padding:16px}
.card{background:#fff;border:1px solid #f3e2bb;border-radius:18px;padding:20px}input{width:100%;padding:11px;border:1px solid #e7c98a;border-radius:10px;margin:4px 0 12px;font-size:15px}
label{font-weight:700}.btn{background:#16a34a;color:#fff;border:0;padding:12px 20px;border-radius:999px;font-weight:900;cursor:pointer}
.err{background:#fff1f2;border:1px solid #fecdd3;padding:12px;border-radius:12px}.ok{background:#ecfdf5;border:1px solid #a7f3d0;padding:12px;border-radius:12px}</style></head>
<body><main><div class="card"><h1>🛕 Install Kuthalam.in</h1>
<p>நிறுவல் · One-time setup. First create a MySQL database + user in cPanel (see INSTALL-README).</p>
<?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>
<?php if ($done): ?>
<div class="ok"><h2>✅ Installed successfully!</h2>
<p><strong>Now delete install.php</strong> in cPanel File Manager. Then open <a href="/admin">/admin</a> and login.</p>
<p>Your cron token (save it, needed for web cron URL):<br><code><?= h($cronToken) ?></code></p>
<p>Cron URL: <code>/cron/refresh.php?token=<?= h($cronToken) ?></code></p>
<p><a href="/">Open website →</a></p></div>
<?php else: ?>
<form method="post">
<label>Database host<input name="db_host" value="localhost" required></label>
<label>Database name<input name="db_name" required placeholder="cpaneluser_kuthalam"></label>
<label>Database user<input name="db_user" required placeholder="cpaneluser_kuthalam"></label>
<label>Database password<input type="password" name="db_pass" autocomplete="off"></label>
<hr>
<label>Admin username<input name="admin_user" required placeholder="balaji"></label>
<label>Admin password (min 10 characters)<input type="password" name="admin_pass" required autocomplete="new-password"></label>
<label>Repeat admin password<input type="password" name="admin_pass2" required autocomplete="new-password"></label>
<button class="btn" type="submit">Install Kuthalam.in</button>
</form>
<?php endif; ?>
</div></main></body></html>
