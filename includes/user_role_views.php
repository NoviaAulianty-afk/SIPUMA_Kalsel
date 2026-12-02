<?php

function ensureUserRoleViews(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    ensureUserPimpinanRole($pdo);
    ensureUserProfileColumns($pdo);

    $views = [
        'data_petugas' => 'SELECT * FROM users',
        'admin' => "SELECT * FROM users WHERE role = 'admin' WITH CASCADED CHECK OPTION",
        'petugas' => "SELECT * FROM users WHERE role = 'user' WITH CASCADED CHECK OPTION",
        'pimpinan' => "SELECT * FROM users WHERE role = 'pimpinan' WITH CASCADED CHECK OPTION",
    ];
    $names = array_keys($views);
    $placeholders = implode(', ', array_fill(0, count($names), '?'));
    $stmt = $pdo->prepare(
        "SELECT TABLE_NAME, TABLE_TYPE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN ($placeholders)"
    );
    $stmt->execute($names);
    $existingObjects = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach ($existingObjects as $name => $type) {
        if ($type !== 'VIEW') {
            throw new RuntimeException("Cannot create role view `$name`: an existing table has that name.");
        }
    }

    foreach ($views as $name => $definition) {
        if (!isset($existingObjects[$name])) {
            $pdo->exec("CREATE VIEW `$name` AS $definition");
        }
    }

    $checked = true;
}
