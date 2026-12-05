<?php
function ensureJenisKegiatanTable(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $tableExists = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'jenis_kegiatan'"
    )->fetchColumn();

    $initializeHierarchy = !$tableExists;
    if (!$tableExists) {
        $pdo->exec(
            "CREATE TABLE jenis_kegiatan (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nama VARCHAR(100) NOT NULL UNIQUE,
                parent_id INT UNSIGNED DEFAULT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_jenis_kegiatan_parent
                    FOREIGN KEY (parent_id) REFERENCES jenis_kegiatan(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    $parentColumn = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'jenis_kegiatan'
           AND COLUMN_NAME = 'parent_id'"
    );
    $parentColumn->execute();
    if (!(int)$parentColumn->fetchColumn()) {
        $pdo->exec("ALTER TABLE jenis_kegiatan ADD COLUMN parent_id INT UNSIGNED DEFAULT NULL AFTER nama");
        $initializeHierarchy = true;
    }

    $parentForeignKey = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'jenis_kegiatan'
           AND COLUMN_NAME = 'parent_id'
           AND REFERENCED_TABLE_NAME = 'jenis_kegiatan'"
    );
    $parentForeignKey->execute();
    if (!(int)$parentForeignKey->fetchColumn()) {
        $pdo->exec(
            "ALTER TABLE jenis_kegiatan
             ADD CONSTRAINT fk_jenis_kegiatan_parent
             FOREIGN KEY (parent_id) REFERENCES jenis_kegiatan(id) ON DELETE CASCADE"
        );
    }

    if ($initializeHierarchy) {
        $pdo->exec(
            "INSERT IGNORE INTO jenis_kegiatan (nama, parent_id) VALUES
             ('Kegiatan Eksternal', NULL), ('Kegiatan Internal', NULL)"
        );
        $pdo->exec("UPDATE jenis_kegiatan SET parent_id = NULL, is_active = 1 WHERE nama IN ('Kegiatan Eksternal', 'Kegiatan Internal')");

        $categoryIds = $pdo->query(
            "SELECT nama, id FROM jenis_kegiatan
             WHERE parent_id IS NULL AND nama IN ('Kegiatan Eksternal', 'Kegiatan Internal')"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        $activities = [
            'Kegiatan Internal' => [
                'Apel Pagi / Briefing Pegawai',
                'Rapat Internal / Koordinasi Pegawai',
                'Pelatihan / Bimbingan Teknis Internal',
                'Pembinaan / Peningkatan Kapasitas Pegawai',
                'Evaluasi Kinerja / Penyusunan Laporan',
                'Pemeliharaan Sarana dan Prasarana',
            ],
            'Kegiatan Eksternal' => [
                'Sosialisasi / Edukasi Perkarantinaan',
                'Bimbingan Teknis / Pelatihan Pelaku Usaha',
                'Koordinasi dengan Instansi / Pemangku Kepentingan',
                'Pelayanan Informasi / Konsultasi Publik',
                'Pemeriksaan / Pengawasan Lapangan Bersama',
                'Kunjungan Kerja / Monitoring Eksternal',
            ],
        ];
        $insertActivity = $pdo->prepare("INSERT IGNORE INTO jenis_kegiatan (nama, parent_id) VALUES (?, ?)");
        foreach ($activities as $categoryName => $names) {
            if (!isset($categoryIds[$categoryName])) continue;
            foreach ($names as $name) {
                $insertActivity->execute([$name, (int)$categoryIds[$categoryName]]);
            }
        }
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

function isValidKategoriKegiatan(PDO $pdo, int $id): bool {
    if ($id < 1) return false;
    $stmt = $pdo->prepare("SELECT 1 FROM jenis_kegiatan WHERE id = ? AND parent_id IS NULL AND is_active = 1 LIMIT 1");
    $stmt->execute([$id]);
    return (bool)$stmt->fetchColumn();
}

function getJenisKegiatanName(PDO $pdo, int $id, int $categoryId, ?string $existingName = null): ?string {
    if ($id < 1 || $categoryId < 1) return null;
    $stmt = $pdo->prepare(
        "SELECT nama, is_active FROM jenis_kegiatan
         WHERE id = ? AND parent_id = ? LIMIT 1"
    );
    $stmt->execute([$id, $categoryId]);
    $row = $stmt->fetch();
    if (!$row || (!(int)$row['is_active'] && $row['nama'] !== $existingName)) {
        return null;
    }
    return $row['nama'];
}
