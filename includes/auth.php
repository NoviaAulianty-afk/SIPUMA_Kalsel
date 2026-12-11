<?php
// includes/auth.php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Asia/Makassar');

if (!defined('SESSION_GC_MAXLIFETIME')) {
    error_log('SESSION_GC_MAXLIFETIME is missing from config.php; using a 86400-second fallback.');
    define('SESSION_GC_MAXLIFETIME', 86400);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => SESSION_LIFETIME,
        'gc_maxlifetime' => SESSION_GC_MAXLIFETIME,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    $stmt = getDB()->prepare("SELECT is_active FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $account = $stmt->fetch();
    if (!$account || !(int)$account['is_active']) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');
    }
}

function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: ' . BASE_URL . '/pages/dashboard.php?error=unauthorized');
        exit;
    }
}

function currentUser(): array {
    return [
        'id'             => $_SESSION['user_id'] ?? null,
        'username'       => $_SESSION['user_username'] ?? '',
        'nama'           => $_SESSION['user_nama'] ?? '',
        'role'           => $_SESSION['user_role'] ?? 'user',
        'is_super_admin' => isSuperAdmin(),
    ];
}

function isAdmin(): bool {
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

function isSuperAdmin(): bool {
    static $cached = null;
    if (!isAdmin() || empty($_SESSION['user_id'])) {
        return false;
    }
    if ($cached !== null) {
        return $cached;
    }
    try {
        $pdo = getDB();
        ensureSuperAdminColumn($pdo);
        $st = $pdo->prepare("SELECT is_super_admin FROM users WHERE id = ? AND role = 'admin' LIMIT 1");
        $st->execute([$_SESSION['user_id']]);
        $cached = ((int)$st->fetchColumn() === 1);
        $_SESSION['user_is_super_admin'] = $cached ? 1 : 0;
        return $cached;
    } catch (Throwable $e) {
        return !empty($_SESSION['user_is_super_admin']);
    }
}

function getSuperAdminIds(PDO $pdo): array {
    static $ids = null;
    if ($ids !== null) {
        return $ids;
    }
    try {
        if (function_exists('ensureSuperAdminColumn')) {
            ensureSuperAdminColumn($pdo);
        }
        $rows = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_super_admin = 1")->fetchAll(PDO::FETCH_COLUMN);
        $ids = array_map('intval', $rows ?: []);
    } catch (Throwable $e) {
        $ids = [];
    }
    return $ids;
}

function isUserSuperAdmin(PDO $pdo, ?int $userId): bool {
    if (!$userId) return false;
    return in_array((int)$userId, getSuperAdminIds($pdo), true);
}

function canAdminModifyCreator(PDO $pdo, ?int $creatorId): bool {
    if (isPimpinan()) return false;
    if (isSuperAdmin()) return true;
    if (isAdmin()) {
        return !isUserSuperAdmin($pdo, $creatorId);
    }
    return true;
}

function requireAdminCanModifyCreator(PDO $pdo, ?int $creatorId, string $fallbackUrl): void {
    if (!canAdminModifyCreator($pdo, $creatorId)) {
        $sep = (strpos($fallbackUrl, '?') !== false) ? '&' : '?';
        $target = $fallbackUrl;
        $hashPos = strpos($target, '#');
        $hash = '';
        if ($hashPos !== false) {
            $hash = substr($target, $hashPos);
            $target = substr($target, 0, $hashPos);
        }
        header('Location: ' . $target . $sep . 'error=' . urlencode('Data milik Admin Utama tidak dapat diubah oleh Admin biasa.') . $hash);
        exit;
    }
}

function assertAdminCanModifyRecord(PDO $pdo, string $table, int $id, string $redirectUrl = ''): void {
    if (!isAdmin() || isSuperAdmin() || !$id) {
        return;
    }
    $st = $pdo->prepare("SELECT created_by FROM `$table` WHERE id = ? LIMIT 1");
    $st->execute([$id]);
    $creatorId = $st->fetchColumn();
    if ($creatorId && isUserSuperAdmin($pdo, (int)$creatorId)) {
        $msg = 'Data milik Admin Utama tidak dapat diubah atau dihapus oleh Admin biasa.';
        if ($redirectUrl !== '' && empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: ' . $redirectUrl . (strpos($redirectUrl, '?') !== false ? '&' : '?') . 'error=' . urlencode($msg));
            exit;
        }
        jsonResponse(['error' => $msg], 403);
    }
}

function isPimpinan(): bool {
    return ($_SESSION['user_role'] ?? '') === 'pimpinan';
}

function ensureActivityLogRoleColumn(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;

    $columnExists = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'activity_log'
           AND COLUMN_NAME = 'role_snapshot'"
    );
    $columnExists->execute();
    if (!(int)$columnExists->fetchColumn()) {
        $pdo->exec("ALTER TABLE activity_log ADD COLUMN role_snapshot VARCHAR(20) DEFAULT NULL AFTER username");
        $pdo->exec(
            "UPDATE activity_log al
             INNER JOIN users u ON u.id = al.user_id
             SET al.role_snapshot = u.role
             WHERE al.role_snapshot IS NULL"
        );
    }

    $checked = true;
}

function requireNonPimpinan(): void {
    requireLogin();
    if (isPimpinan()) {
        header('Location: ' . BASE_URL . '/pages/dashboard.php?error=unauthorized');
        exit;
    }
}

function logActivity(string $action, string $tabel = '', ?int $recordId = null, string $keterangan = ''): void {
    if (!isLoggedIn()) return;
    try {
        $pdo = getDB();
        ensureActivityLogRoleColumn($pdo);
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, username, role_snapshot, action, tabel, record_id, keterangan) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([
            $_SESSION['user_id'],
            $_SESSION['user_username'],
            $_SESSION['user_role'] ?? 'user',
            $action,
            $tabel ?: null,
            $recordId ?: null,
            $keterangan ?: null,
        ]);
    } catch (PDOException $e) {
        // Silently fail – logging must not break the app
    }
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die(json_encode(['error' => 'Invalid CSRF token']));
    }
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function formatDate(string $date): string {
    if (empty($date)) return '-';
    $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
               7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $d = date_create($date);
    if (!$d) return $date;
    return date_format($d, 'j') . ' ' . $months[(int)date_format($d,'n')] . ' ' . date_format($d,'Y');
}

function normalizeImageOrientation($image, string $filePath, string $extension) {
    if (!function_exists('exif_read_data') || !in_array($extension, ['jpg', 'jpeg'], true)) {
        return $image;
    }

    $metadata = @exif_read_data($filePath);
    $orientation = is_array($metadata) ? (int)($metadata['Orientation'] ?? 1) : 1;
    $flip = null;
    $rotation = 0;

    switch ($orientation) {
        case 2:
            $flip = IMG_FLIP_HORIZONTAL;
            break;
        case 3:
            $rotation = 180;
            break;
        case 4:
            $flip = IMG_FLIP_VERTICAL;
            break;
        case 5:
            $flip = IMG_FLIP_HORIZONTAL;
            $rotation = 90;
            break;
        case 6:
            $rotation = -90;
            break;
        case 7:
            $flip = IMG_FLIP_HORIZONTAL;
            $rotation = -90;
            break;
        case 8:
            $rotation = 90;
            break;
    }

    if ($flip !== null && !imageflip($image, $flip)) {
        return false;
    }
    if ($rotation === 0) {
        return $image;
    }

    $background = imagecolorallocate($image, 255, 255, 255);
    $rotated = imagerotate($image, $rotation, $background);
    if ($rotated === false) {
        return false;
    }

    imagedestroy($image);
    return $rotated;
}

function uploadImage(string $fileKey, string $subDir = ''): ?string {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $file = $_FILES[$fileKey];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMG_EXT)) {
        return null;
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        return null;
    }
    $dir = UPLOAD_PATH . ($subDir ? rtrim($subDir, '/') . '/' : '');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    // Simpan selalu sebagai .jpg setelah kompresi
    $filename = uniqid('img_', true) . '.jpg';
    $destPath = $dir . $filename;

    // Kompresi otomatis dengan GD (max 800px, JPEG quality 70)
    if (function_exists('imagecreatefromstring')) {
        $srcData = file_get_contents($file['tmp_name']);
        $src = @imagecreatefromstring($srcData);
        if ($src !== false) {
            $orientedSrc = $subDir === 'profil'
                ? normalizeImageOrientation($src, $file['tmp_name'], $ext)
                : $src;
            if ($orientedSrc === false) {
                imagedestroy($src);
                return null;
            }
            $src = $orientedSrc;
            $origW = imagesx($src);
            $origH = imagesy($src);
            $maxDim = 800;
            if ($origW > $maxDim || $origH > $maxDim) {
                $ratio = min($maxDim / $origW, $maxDim / $origH);
                $newW  = (int)round($origW * $ratio);
                $newH  = (int)round($origH * $ratio);
            } else {
                $newW = $origW;
                $newH = $origH;
            }
            $dst = imagecreatetruecolor($newW, $newH);
            // Preserve transparency for PNG source
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefill($dst, 0, 0, $white);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
            imagejpeg($dst, $destPath, 70);
            imagedestroy($src);
            imagedestroy($dst);
            return ($subDir ? $subDir . '/' : '') . $filename;
        }
    }

    // Fallback: simpan langsung tanpa kompresi jika GD tidak tersedia
    $filename = uniqid('img_', true) . '.' . $ext;
    $destPath = $dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return null;
    }
    return ($subDir ? $subDir . '/' : '') . $filename;
}

/**
 * Validasi URL internal aplikasi agar aman dipakai untuk tombol Kembali.
 */
function isSafeInternalUrl(string $url): bool {
    if ($url === '') return false;
    $baseParts = parse_url(BASE_URL);
    $urlParts  = parse_url($url);
    if (!$urlParts || empty($urlParts['host']) || empty($baseParts['host'])) {
        return false;
    }
    if (strcasecmp($urlParts['host'], $baseParts['host']) !== 0) {
        return false;
    }
    $basePath = rtrim($baseParts['path'] ?? '', '/');
    $urlPath  = $urlParts['path'] ?? '';
    return $basePath === '' || strpos($urlPath, $basePath) === 0;
}

/**
 * Bersihkan parameter notifikasi sementara dari URL kembali.
 */
function cleanReturnUrl(string $url, string $anchor = ''): string {
    $parts = parse_url($url);
    $clean = ($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? '');
    if (!empty($parts['port'])) {
        $clean .= ':' . $parts['port'];
    }
    $clean .= $parts['path'] ?? '';
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $qs);
        unset($qs['success'], $qs['error'], $qs['edited_type'], $qs['edited_id']);
        if (!empty($qs)) {
            $clean .= '?' . http_build_query($qs);
        }
    }
    if ($anchor !== '') {
        $clean .= $anchor;
    } elseif (!empty($parts['fragment'])) {
        $clean .= '#' . $parts['fragment'];
    }
    return $clean;
}

/**
 * Ambil URL kembali untuk halaman edit berdasarkan referer halaman asal.
 */
function getReturnUrl(string $fallbackUrl, string $anchor = ''): string {
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref && isSafeInternalUrl($ref)) {
        $path = parse_url($ref, PHP_URL_PATH) ?? '';
        if (strpos($path, '/api/') === false && strpos($path, '/edit_') === false) {
            return cleanReturnUrl($ref, $anchor);
        }
    }
    return $fallbackUrl . $anchor;
}

/**
 * Ambil URL kembali untuk halaman input_data.php (persisten saat pindah tab).
 */
function getInputReturnUrl(): string {
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref && isSafeInternalUrl($ref)) {
        $path = parse_url($ref, PHP_URL_PATH) ?? '';
        if (strpos($path, '/input_data.php') === false && strpos($path, '/api/') === false) {
            $_SESSION['input_return_url'] = cleanReturnUrl($ref);
        }
    }
    return $_SESSION['input_return_url'] ?? (BASE_URL . '/pages/dashboard.php');
}

function encryptPasswordForAdmin(string $plain): string {
    if ($plain === '') return '';
    if (function_exists('openssl_encrypt')) {
        $key = hash('sha256', APP_NAME . '|SIPUMA_KALSEL_KEY_2026', true);
        $iv  = random_bytes(16);
        $enc = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($enc !== false) {
            return base64_encode($iv . $enc);
        }
    }
    return '';
}

function decryptPasswordForAdmin(?string $encoded): string {
    if (empty($encoded)) return '';
    if (function_exists('openssl_decrypt')) {
        $raw = base64_decode($encoded, true);
        if ($raw !== false && strlen($raw) > 16) {
            $key = hash('sha256', APP_NAME . '|SIPUMA_KALSEL_KEY_2026', true);
            $iv  = substr($raw, 0, 16);
            $ct  = substr($raw, 16);
            $dec = openssl_decrypt($ct, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
            if ($dec !== false) {
                return $dec;
            }
        }
    }
    return '';
}

/**
 * Buat & sinkronkan 3 tabel fisik terpisah (admin, user, pimpinan) dari tabel users.
 */
function ensureRoleSplitTablesSynced(PDO $pdo, bool $force = false): void {
    static $synced = false;
    if ($synced && !$force) return;

    $roleTables = [
        'admin'    => 'admin',
        'user'     => 'user',
        'pimpinan' => 'pimpinan',
    ];

    try {
        foreach ($roleTables as $table => $role) {
            $typeStmt = $pdo->prepare(
                "SELECT TABLE_TYPE FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1"
            );
            $typeStmt->execute([$table]);
            $tableType = $typeStmt->fetchColumn();
            if ($tableType === 'VIEW') {
                $pdo->exec("DROP VIEW IF EXISTS `{$table}`");
            }

            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS `{$table}` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT UNSIGNED NOT NULL UNIQUE,
                    `nama` VARCHAR(150) NOT NULL,
                    `username` VARCHAR(50) NOT NULL,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    CONSTRAINT `fk_{$table}_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );

            $delStmt = $pdo->prepare(
                "DELETE t FROM `{$table}` t
                 LEFT JOIN `users` u ON u.id = t.user_id AND u.role = ?
                 WHERE u.id IS NULL"
            );
            $delStmt->execute([$role]);

            $syncStmt = $pdo->prepare(
                "INSERT INTO `{$table}` (`user_id`, `nama`, `username`, `is_active`, `created_at`, `updated_at`)
                 SELECT `id`, `nama`, `username`, `is_active`, `created_at`, `updated_at`
                 FROM `users`
                 WHERE `role` = ?
                 ON DUPLICATE KEY UPDATE
                    `nama` = VALUES(`nama`),
                    `username` = VALUES(`username`),
                    `is_active` = VALUES(`is_active`),
                    `updated_at` = VALUES(`updated_at`)"
            );
            $syncStmt->execute([$role]);
        }
        $synced = true;
    } catch (Throwable $e) {
        error_log('ensureRoleSplitTablesSynced error: ' . $e->getMessage());
    }
}
