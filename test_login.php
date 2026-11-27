<?php
// test_login.php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$pdo = getDB();
$stmt = $pdo->prepare("SELECT * FROM users WHERE username=? LIMIT 1");

// Test admin
$stmt->execute(['admin']);
$u = $stmt->fetch();
$pwdOk = password_verify('admin123', $u['password']);
echo "admin/admin123: " . ($pwdOk ? "✅ OK" : "❌ GAGAL") . "\n";

// Test petugas
$stmt->execute(['petugas']);
$u = $stmt->fetch();
$pwdOk = password_verify('admin123', $u['password']);
echo "petugas/admin123: " . ($pwdOk ? "✅ OK" : "❌ GAGAL") . "\n";

// Test categories
$cats = $pdo->query("SELECT nama FROM categories")->fetchAll(PDO::FETCH_COLUMN);
echo "Kategori: " . implode(', ', $cats) . "\n";

// Test wilker
$wilkers = $pdo->query("SELECT nama FROM wilker")->fetchAll(PDO::FETCH_COLUMN);
echo "Wilker: " . implode(', ', $wilkers) . "\n";

echo "\n✅ Semua komponen siap!\n";
echo "🌐 Buka: http://localhost/SIPUMA%20Kalsel/login.php\n";
