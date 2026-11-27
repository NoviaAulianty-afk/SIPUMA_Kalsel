<?php
// setup_db.php - Run this once to initialize database
// Delete this file after running!

try {
    $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $sql = file_get_contents(__DIR__ . '/config/schema.sql');
    
    // Execute statement by statement
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $statements = explode(';', $sql);
    $success = 0;
    $errors = [];
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if (empty($stmt) || str_starts_with($stmt, '--')) continue;
        try {
            $pdo->exec($stmt);
            $success++;
        } catch (PDOException $e) {
            $errors[] = $e->getMessage();
        }
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "<h2>✅ Database Setup Selesai</h2>";
    echo "<p>Berhasil: $success statement</p>";
    if ($errors) {
        echo "<h3>⚠️ Peringatan (bisa diabaikan jika tabel sudah ada):</h3><ul>";
        foreach ($errors as $e) echo "<li>$e</li>";
        echo "</ul>";
    }
    echo "<p><strong>Akun default:</strong></p>";
    echo "<ul><li>Admin: username <code>admin</code>, password <code>admin123</code></li>";
    echo "<li>User: username <code>petugas</code>, password <code>admin123</code></li></ul>";
    echo "<p style='color:red'><strong>⚠️ Hapus file setup_db.php setelah selesai!</strong></p>";
    echo "<p><a href='login.php'>→ Buka Halaman Login</a></p>";
} catch (PDOException $e) {
    echo "<h2>❌ Error Database</h2><p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Pastikan MySQL/MariaDB berjalan melalui Laragon.</p>";
}
