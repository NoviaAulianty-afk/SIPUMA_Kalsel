<?php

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
            $constraintName = str_replace('`', '``', $foreignKey['CONSTRAINT_NAME']);
            $pdo->exec("ALTER TABLE `$table` DROP FOREIGN KEY `$constraintName`");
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
