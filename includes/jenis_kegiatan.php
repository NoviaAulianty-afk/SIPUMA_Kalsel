<?php
function ensureJenisKegiatanTable(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $tableExists = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'jenis_kegiatan'"
    )->fetchColumn();

    if (!$tableExists) {
        $pdo->exec(
            "CREATE TABLE jenis_kegiatan (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nama VARCHAR(100) NOT NULL UNIQUE,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        $pdo->exec(
            "INSERT INTO jenis_kegiatan (nama) VALUES
             ('Kegiatan Eksternal'), ('Kegiatan Internal')"
        );
    }

    $checked = true;
}
