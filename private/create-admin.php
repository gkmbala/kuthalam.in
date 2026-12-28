<?php
// Server-only script: create or reset an admin (max 2 admins).
// Run in cPanel Terminal: php private/create-admin.php username 'NewPassword123'
// NEVER leave this reachable as a public web page: private/.htaccess blocks web access.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require dirname(__DIR__) . '/lib.php';
$username = $argv[1] ?? '';
$password = $argv[2] ?? '';
if ($username === '' || strlen($password) < 10) {
    fwrite(STDERR, "Usage: php private/create-admin.php username 'PasswordAtLeast10Chars'\n");
    exit(1);
}
$st = db()->prepare('SELECT id FROM admins WHERE username=?');
$st->execute([$username]);
$exists = $st->fetch();
$count = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
if (!$exists && $count >= 2) { fwrite(STDERR, "Two admins already exist. Reset an existing username instead.\n"); exit(1); }
$hash = password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
db()->prepare('INSERT INTO admins (username,password_hash) VALUES (?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)')->execute([$username,$hash]);
echo "Admin '$username' saved.\n";
