<?php
/**
 * Create (or promote) an admin.
 *
 *   php app/make-admin.php admin@shinobi.test "Str0ngPass!" "Admin"
 *
 * CLI only — running this from a browser would let anyone mint an admin.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';

$email = $argv[1] ?? null;
$pass  = $argv[2] ?? null;
$name  = $argv[3] ?? 'Admin';

if (!$email || !$pass) {
    exit("usage: php app/make-admin.php <email> <password> [name]\n");
}

$existing = q1('SELECT id FROM users WHERE email = ?', [$email]);

if ($existing) {
    db()->prepare("UPDATE users SET role = 'admin', password_hash = ? WHERE id = ?")
        ->execute([password_hash($pass, PASSWORD_DEFAULT), $existing['id']]);
    echo "promoted existing user to admin: $email\n";
} else {
    db()->prepare(
        "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'admin')"
    )->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
    echo "admin created: $email\n";
}
