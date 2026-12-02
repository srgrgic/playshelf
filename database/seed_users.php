<?php
require __DIR__ . '/../src/Database.php';

$password = env('SEED_PASSWORD');
if (!$password || strlen($password) < 8) {
    exit("Set SEED_PASSWORD (at least 8 characters) in .env first.\n");
}

$accounts = [
    ['Demo Admin',  'admin@playshelf.test',  'admin'],
    ['Demo Editor', 'editor@playshelf.test', 'editor'],
    ['Demo User',   'user@playshelf.test',   'user'],
];

$stmt = db()->prepare(
    'INSERT INTO users (name, email, password, role_id)
     VALUES (?, ?, ?, (SELECT id FROM roles WHERE name = ?))
     ON DUPLICATE KEY UPDATE name = VALUES(name)'
);

foreach ($accounts as [$name, $email, $role]) {
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    echo "OK: $email ($role)\n";
}