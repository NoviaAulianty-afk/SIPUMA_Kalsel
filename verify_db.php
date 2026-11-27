<?php
// verify_db.php - temporary check script
try {
    $pdo = new PDO('mysql:host=localhost;dbname=sipuma_kalsel;charset=utf8mb4', 'root', '');
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables (" . count($tables) . "): " . implode(', ', $tables) . "\n";
    $users = $pdo->query('SELECT username, role, is_active FROM users')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as $u) {
        echo "User: {$u['username']} ({$u['role']}) active={$u['is_active']}\n";
    }
} catch (Exception $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
    echo "Coba jalankan setup_db.php melalui browser terlebih dahulu.\n";
}
