<?php
// Used only inside the container. Never read a local .env or open a user-supplied database path.
declare(strict_types=1);

$database = '/srv/boxing/CODE/boxing-shop/storage/boxing/demo.sqlite';
if (PHP_SAPI !== 'cli' || getenv('DB_DATABASE') !== $database || !is_file($database) ||
    getenv('APP_ENV') !== 'production' || getenv('APP_DEBUG') !== 'false') {
    throw new RuntimeException('Expected the disposable Render database.');
}
$pdo = new PDO('sqlite:'.$database, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$setPassword = $pdo->prepare('UPDATE users SET password = ? WHERE email = ? AND is_admin = ?');
$pdo->beginTransaction();
foreach ([
    ['quantri@example.test', 1, 'BOXING_ADMIN_PASSWORD'],
    ['khach@example.test', 0, 'BOXING_MEMBER_PASSWORD'],
] as [$email, $role, $key]) {
    $value = getenv($key);
    if ($value === false || $value === '') {
        // A manual deployment may omit generated secrets. Keep this account locked behind a random value.
        $value = bin2hex(random_bytes(24));
    }
    if (strlen($value) < 16 || strlen($value) > 72) {
        throw new RuntimeException('Invalid demo credential length for '.$key);
    }
    $setPassword->execute([password_hash($value, PASSWORD_BCRYPT, ['cost' => 11]), $email, $role]);
    if ($setPassword->rowCount() !== 1) {
        throw new RuntimeException('Expected one seeded user for '.$key);
    }
}
$pdo->commit();
