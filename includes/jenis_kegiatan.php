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

function ensureAgendaKegiatanCategoryColumn(PDO $pdo): void {
    ensureJenisKegiatanTable($pdo);

    static $checked = false;
    if ($checked) return;

    $columnExists = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'agenda_kegiatan'
           AND COLUMN_NAME = 'kategori_kegiatan_id'"
    );
    $columnExists->execute();
    if (!(int)$columnExists->fetchColumn()) {
        $pdo->exec("ALTER TABLE agenda_kegiatan ADD COLUMN kategori_kegiatan_id INT UNSIGNED NULL AFTER jenis_kegiatan");
    }

    $foreignKeyExists = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'agenda_kegiatan'
           AND COLUMN_NAME = 'kategori_kegiatan_id'
           AND REFERENCED_TABLE_NAME = 'jenis_kegiatan'"
    );
    $foreignKeyExists->execute();
    if (!(int)$foreignKeyExists->fetchColumn()) {
        $pdo->exec(
            "ALTER TABLE agenda_kegiatan
             ADD CONSTRAINT fk_agenda_kegiatan_jenis_kegiatan
             FOREIGN KEY (kategori_kegiatan_id) REFERENCES jenis_kegiatan(id) ON DELETE SET NULL"
        );
    }

    $checked = true;
}

function isValidJenisKegiatan(PDO $pdo, int $id, ?int $existingId = null): bool {
    if ($id < 1) return false;
    $stmt = $pdo->prepare("SELECT is_active FROM jenis_kegiatan WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $isActive = $stmt->fetchColumn();
    return $isActive !== false && ((int)$isActive === 1 || $id === $existingId);
}
