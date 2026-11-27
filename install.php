<?php
// install.php - Run once via CLI or browser to install database
try {
    // Connect without specific DB first
    $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $sql = file_get_contents(__DIR__ . '/config/schema.sql');
    
    // Remove comments and split
    $sql = preg_replace('/^--.*$/m', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $ok = 0; $warn = [];
    foreach ($statements as $stmt) {
        if (empty($stmt)) continue;
        try {
            $pdo->exec($stmt);
            $ok++;
        } catch (PDOException $e) {
            $warn[] = $e->getMessage();
        }
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    echo "✅ Berhasil eksekusi $ok statement SQL\n";
    if ($warn) {
        echo "⚠️  Peringatan (" . count($warn) . "):\n";
        foreach ($warn as $w) echo "   - $w\n";
    }

    // Verify
    $pdo2 = new PDO('mysql:host=localhost;dbname=sipuma_kalsel;charset=utf8mb4', 'root', '');
    $tables = $pdo2->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "📋 Tabel terbuat: " . implode(', ', $tables) . "\n";

    $users = $pdo2->query('SELECT username, role FROM users')->fetchAll(PDO::FETCH_ASSOC);
    echo "👤 Akun:\n";
    foreach ($users as $u) echo "   - {$u['username']} ({$u['role']})\n";
    echo "\n✅ INSTALASI SELESAI!\n";
    echo "🔑 Login: admin / admin123 atau petugas / admin123\n";
    echo "🌐 URL: http://localhost/SIPUMA%20Kalsel/login.php\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Pastikan Laragon (MySQL) sedang berjalan.\n";
}
