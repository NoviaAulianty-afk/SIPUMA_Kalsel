<?php
// config/database.php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sipuma_kalsel');
define('DB_CHARSET', 'utf8mb4');

date_default_timezone_set('Asia/Makassar');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $pdo->exec("SET time_zone = '+00:00'");
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

function ensureUserDeletionSupport(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $relations = [
        ['rekap_pemberitaan', 'created_by'],
        ['ucapan', 'created_by'],
        ['produk_kehumasan', 'created_by'],
        ['komunikasi_internal', 'created_by'],
        ['insight_akun_media_sosial', 'created_by'],
        ['media_monitoring', 'created_by'],
        ['analisis_isu', 'created_by'],
        ['jumlah_rilis', 'created_by'],
        ['luar_ruangan', 'created_by'],
        ['agenda_kegiatan', 'created_by'],
        ['activity_log', 'user_id'],
    ];

    $columnQuery = $pdo->prepare(
        "SELECT COLUMN_TYPE, IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $foreignKeyQuery = $pdo->prepare(
        "SELECT k.CONSTRAINT_NAME, r.DELETE_RULE
         FROM information_schema.KEY_COLUMN_USAGE k
         JOIN information_schema.REFERENTIAL_CONSTRAINTS r
           ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
          AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
          AND r.TABLE_NAME = k.TABLE_NAME
         WHERE k.TABLE_SCHEMA = DATABASE()
           AND k.TABLE_NAME = ?
           AND k.COLUMN_NAME = ?
           AND k.REFERENCED_TABLE_NAME = 'users'
           AND k.REFERENCED_COLUMN_NAME = 'id'"
    );

    foreach ($relations as [$table, $column]) {
        $columnQuery->execute([$table, $column]);
        $columnInfo = $columnQuery->fetch();
        if (!$columnInfo) continue;

        $foreignKeyQuery->execute([$table, $column]);
        $foreignKeys = $foreignKeyQuery->fetchAll();
        $hasSetNullForeignKey = !empty($foreignKeys);
        foreach ($foreignKeys as $foreignKey) {
            if (strtoupper($foreignKey['DELETE_RULE']) !== 'SET NULL') {
                $hasSetNullForeignKey = false;
            }
        }

        if ($columnInfo['IS_NULLABLE'] === 'YES' && $hasSetNullForeignKey) continue;

        foreach ($foreignKeys as $foreignKey) {
            $pdo->exec(
                "ALTER TABLE `$table` DROP FOREIGN KEY `{$foreignKey['CONSTRAINT_NAME']}`"
            );
        }

        if ($columnInfo['IS_NULLABLE'] !== 'YES') {
            if (!preg_match('/^(tinyint|smallint|mediumint|int|bigint)(\(\d+\))?( unsigned)?$/i', $columnInfo['COLUMN_TYPE'])) {
                throw new RuntimeException("Unexpected type for $table.$column.");
            }
            $pdo->exec("ALTER TABLE `$table` MODIFY `$column` {$columnInfo['COLUMN_TYPE']} NULL");
        }

        $constraintName = "fk_{$table}_{$column}_users_set_null";
        $pdo->exec(
            "ALTER TABLE `$table`
             ADD CONSTRAINT `$constraintName`
             FOREIGN KEY (`$column`) REFERENCES `users` (`id`) ON DELETE SET NULL"
        );
    }

    $checked = true;
}

function ensureProdukKehumasanYouTubeColumn(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $columnExists = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'produk_kehumasan'
           AND COLUMN_NAME = 'link_youtube'"
    )->fetchColumn();

    if (!$columnExists) {
        $pdo->exec("ALTER TABLE produk_kehumasan ADD COLUMN link_youtube VARCHAR(500) DEFAULT NULL AFTER link_tiktok");
    }

    $checked = true;
}

function ensurePublicationImageColumns(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    foreach (['rekap_pemberitaan', 'ucapan'] as $table) {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = 'bukti_gambar'"
        );
        $stmt->execute([$table]);
        if (!$stmt->fetchColumn()) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `bukti_gambar` VARCHAR(500) DEFAULT NULL");
        }
    }

    $checked = true;
}

function ensureKomunikasiInternalTanggalColumn(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $columnExists = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'komunikasi_internal'
           AND COLUMN_NAME = 'tanggal_kegiatan'"
    )->fetchColumn();

    if (!$columnExists) {
        $pdo->exec("ALTER TABLE komunikasi_internal ADD COLUMN tanggal_kegiatan DATE NULL AFTER id");
    }

    $pdo->exec(
        "UPDATE komunikasi_internal
         SET tanggal_kegiatan = DATE(created_at)
         WHERE tanggal_kegiatan IS NULL"
    );
    $pdo->exec("ALTER TABLE komunikasi_internal MODIFY tanggal_kegiatan DATE NOT NULL");

    $checked = true;
}

function ensureInsightAkunMediaSosialTable(PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS insight_akun_media_sosial (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tanggal_kegiatan DATE NULL,
            platform VARCHAR(100) NOT NULL,
            jumlah INT UNSIGNED NOT NULL DEFAULT 1,
            link_hasil_kegiatan VARCHAR(500) DEFAULT NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    static $checked = false;
    if ($checked) return;

    $nullable = $pdo->query(
        "SELECT IS_NULLABLE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'insight_akun_media_sosial'
           AND COLUMN_NAME = 'tanggal_kegiatan'"
    )->fetchColumn();

    if ($nullable === false) {
        $pdo->exec("ALTER TABLE insight_akun_media_sosial ADD COLUMN tanggal_kegiatan DATE NULL AFTER id");
        $nullable = 'YES';
    }

    if ($nullable === 'YES') {
        $pdo->exec(
            "UPDATE insight_akun_media_sosial
             SET tanggal_kegiatan = DATE(created_at)
             WHERE tanggal_kegiatan IS NULL"
        );
        $pdo->exec("ALTER TABLE insight_akun_media_sosial MODIFY tanggal_kegiatan DATE NOT NULL");
    }

    $checked = true;
}

function ensureAgendaKegiatanTable(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS agenda_kegiatan (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nama_kegiatan VARCHAR(255) NOT NULL,
            tanggal_kegiatan DATE NOT NULL,
            tanggal_selesai DATE DEFAULT NULL,
            waktu VARCHAR(100) DEFAULT NULL,
            lokasi VARCHAR(255) NOT NULL,
            jenis_kegiatan VARCHAR(100) DEFAULT NULL,
            deskripsi_kegiatan TEXT DEFAULT NULL,
            peserta TEXT DEFAULT NULL,
            dokumentasi VARCHAR(500) NOT NULL,
            keterangan TEXT DEFAULT NULL,
            status_verifikasi ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
            catatan_admin TEXT DEFAULT NULL,
            verified_by INT UNSIGNED DEFAULT NULL,
            verified_at DATETIME DEFAULT NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $colEnd = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'agenda_kegiatan'
           AND COLUMN_NAME = 'tanggal_selesai'"
    )->fetchColumn();
    if (!$colEnd) {
        $pdo->exec("ALTER TABLE agenda_kegiatan ADD COLUMN tanggal_selesai DATE DEFAULT NULL AFTER tanggal_kegiatan");
    }

    $extraCols = [
        'hidden_from_verifikasi' => "TINYINT(1) NOT NULL DEFAULT 0",
        'hidden_from_laporan'    => "TINYINT(1) NOT NULL DEFAULT 0",
        'deleted_by_admin'       => "TINYINT(1) NOT NULL DEFAULT 0",
        'deleted_at'             => "DATETIME DEFAULT NULL",
    ];
    foreach ($extraCols as $cName => $cDef) {
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'agenda_kegiatan'
               AND COLUMN_NAME = ?"
        );
        $st->execute([$cName]);
        if (!$st->fetchColumn()) {
            $pdo->exec("ALTER TABLE agenda_kegiatan ADD COLUMN `$cName` $cDef");
        }
    }

    $checked = true;
}

function ensureUserPimpinanRole(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $colType = $pdo->query(
        "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'users'
           AND COLUMN_NAME = 'role'"
    )->fetchColumn();

    if ($colType && stripos($colType, 'pimpinan') === false) {
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','user','pimpinan') NOT NULL DEFAULT 'user'");
    }

    $checked = true;
}

function ensureUserJabatanColumn(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $exists = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'users'
           AND COLUMN_NAME = 'jabatan'"
    )->fetchColumn();

    if (!$exists) {
        $pdo->exec("ALTER TABLE users ADD COLUMN jabatan VARCHAR(150) DEFAULT NULL AFTER role");
    }

    $checked = true;
}

function ensureSuperAdminColumn(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $exists = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'users'
           AND COLUMN_NAME = 'is_super_admin'"
    )->fetchColumn();

    if (!$exists) {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_super_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER role");
    }

    $hasSuper = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_super_admin = 1")->fetchColumn();
    if ($hasSuper === 0) {
        $primaryId = $pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY (username = 'admin') DESC, id ASC LIMIT 1")->fetchColumn();
        if ($primaryId) {
            $pdo->prepare("UPDATE users SET is_super_admin = 1 WHERE id = ?")->execute([$primaryId]);
        }
    }

    $checked = true;
}

function ensureUserProfileColumns(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    ensureUserJabatanColumn($pdo);
    ensureSuperAdminColumn($pdo);

    $cols = [
        'password_enc' => "TEXT DEFAULT NULL AFTER password",
        'foto_profil'  => "VARCHAR(500) DEFAULT NULL AFTER jabatan",
        'email'        => "VARCHAR(150) DEFAULT NULL AFTER foto_profil",
        'instansi'     => "VARCHAR(200) DEFAULT NULL AFTER email",
        'alamat_rumah' => "TEXT DEFAULT NULL AFTER instansi",
        'no_telp'      => "VARCHAR(50) DEFAULT NULL AFTER alamat_rumah",
    ];
    foreach ($cols as $colName => $colDef) {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'users'
               AND COLUMN_NAME = ?"
        );
        $stmt->execute([$colName]);
        if (!$stmt->fetchColumn()) {
            $pdo->exec("ALTER TABLE users ADD COLUMN `$colName` $colDef");
        }
    }

    $checked = true;
}
