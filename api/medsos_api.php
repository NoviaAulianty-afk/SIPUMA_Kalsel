<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$action = $_GET['action'] ?? '';
$pdo = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();
switch ($action) {
    case 'create':
        $platform = trim($_POST['platform'] ?? '');
        $username = trim($_POST['username_akun'] ?? '');
        $url = trim($_POST['url'] ?? '');
        if (!$platform || !$username || !$url) { header('Location: ' . BASE_URL . '/admin/media_sosial.php?error=' . urlencode('Semua field wajib diisi.')); exit; }
        $stmt = $pdo->prepare("INSERT INTO media_sosial_accounts (platform, username_akun, url) VALUES (?,?,?)");
        $stmt->execute([$platform, $username, $url]);
        logActivity('tambah', 'media_sosial_accounts', (int)$pdo->lastInsertId(), "Akun media sosial: $platform - $username");
        header('Location: ' . BASE_URL . '/admin/media_sosial.php?success=' . urlencode('Akun berhasil ditambahkan.')); exit;
    case 'update':
        $id = (int)($_POST['id'] ?? 0); $platform = trim($_POST['platform'] ?? ''); $username = trim($_POST['username_akun'] ?? ''); $url = trim($_POST['url'] ?? ''); $active = isset($_POST['is_active']) ? 1 : 0;
        if (!$id || !$platform || !$username || !$url) {
            if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Location: ' . BASE_URL . '/admin/edit_medsos.php?id=' . $id . '&error=' . urlencode('Input tidak lengkap.')); exit;
            }
            jsonResponse(['error' => 'ID atau input tidak valid.'], 400);
        }
        $pdo->prepare("UPDATE media_sosial_accounts SET platform=?, username_akun=?, url=?, is_active=? WHERE id=?")->execute([$platform, $username, $url, $active, $id]);
        logActivity('edit', 'media_sosial_accounts', $id, "Akun media sosial diperbarui: $platform - $username; status: " . ($active ? 'aktif' : 'nonaktif'));
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: ' . BASE_URL . '/admin/media_sosial.php?success=' . urlencode('Akun diperbarui.')); exit;
        }
        jsonResponse(['success' => true, 'message' => 'Akun diperbarui.']);
    case 'toggle_status':
        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        $st = $pdo->prepare("SELECT is_active, platform, username_akun FROM media_sosial_accounts WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $target = $st->fetch();
        if (!$target) jsonResponse(['error' => 'Akun tidak ditemukan.'], 404);
        $newStatus = $target['is_active'] ? 0 : 1;
        $pdo->prepare("UPDATE media_sosial_accounts SET is_active=? WHERE id=?")->execute([$newStatus, $id]);
        logActivity('edit', 'media_sosial_accounts', $id, ($newStatus ? 'Aktifkan' : 'Nonaktifkan') . ' akun: ' . $target['platform'] . ' ' . $target['username_akun']);
        jsonResponse([
            'success' => true,
            'is_active' => $newStatus,
            'message' => $newStatus ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.'
        ]);
    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        $targetStmt = $pdo->prepare("SELECT platform, username_akun FROM media_sosial_accounts WHERE id=? LIMIT 1");
        $targetStmt->execute([$id]);
        $target = $targetStmt->fetch();
        if (!$target) jsonResponse(['error' => 'Akun tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM media_sosial_accounts WHERE id=?")->execute([$id]);
        logActivity('hapus', 'media_sosial_accounts', $id, "Akun media sosial dihapus: {$target['platform']} - {$target['username_akun']}");
        jsonResponse(['success' => true, 'message' => 'Akun berhasil dihapus.']);
    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
