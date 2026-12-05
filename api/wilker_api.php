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
        $nama = trim($_POST['nama'] ?? '');
        if (!$nama) { header('Location: ' . BASE_URL . '/admin/wilker.php?error=' . urlencode('Nama harus diisi.')); exit; }
        $stmt = $pdo->prepare("INSERT INTO wilker (nama) VALUES (?)");
        $stmt->execute([$nama]);
        logActivity('tambah', 'wilker', (int)$pdo->lastInsertId(), "Wilayah kerja: $nama");
        header('Location: ' . BASE_URL . '/admin/wilker.php?success=' . urlencode('Wilker berhasil ditambahkan.')); exit;
    case 'update':
        $id = (int)($_POST['id'] ?? 0); $nama = trim($_POST['nama'] ?? ''); $active = isset($_POST['is_active']) ? 1 : 0;
        if (!$id || !$nama) {
            if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Location: ' . BASE_URL . '/admin/edit_wilker.php?id=' . $id . '&error=' . urlencode('Input tidak lengkap.')); exit;
            }
            jsonResponse(['error' => 'Input tidak lengkap.'], 400);
        }
        $pdo->prepare("UPDATE wilker SET nama=?, is_active=? WHERE id=?")->execute([$nama, $active, $id]);
        logActivity('edit', 'wilker', $id, "Nama: $nama, Aktif: $active");
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: ' . BASE_URL . '/admin/wilker.php?success=' . urlencode('Wilker diperbarui.')); exit;
        }
        jsonResponse(['success' => true, 'message' => 'Wilker diperbarui.']);
    case 'toggle_status':
        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        $st = $pdo->prepare("SELECT is_active, nama FROM wilker WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $target = $st->fetch();
        if (!$target) jsonResponse(['error' => 'Wilker tidak ditemukan.'], 404);
        $newStatus = $target['is_active'] ? 0 : 1;
        $pdo->prepare("UPDATE wilker SET is_active=? WHERE id=?")->execute([$newStatus, $id]);
        logActivity('edit', 'wilker', $id, ($newStatus ? 'Aktifkan' : 'Nonaktifkan') . ' wilker: ' . $target['nama']);
        jsonResponse([
            'success' => true,
            'is_active' => $newStatus,
            'message' => $newStatus ? 'Wilker berhasil diaktifkan.' : 'Wilker berhasil dinonaktifkan.'
        ]);
    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        $used = $pdo->prepare("SELECT COUNT(*) FROM rekap_pemberitaan WHERE wilker_id=?");
        $used->execute([$id]);
        if ($used->fetchColumn() > 0) jsonResponse(['error' => 'Wilker sedang digunakan oleh data berita.'], 409);
        $targetStmt = $pdo->prepare("SELECT nama FROM wilker WHERE id=? LIMIT 1");
        $targetStmt->execute([$id]);
        $nama = $targetStmt->fetchColumn();
        if ($nama === false) jsonResponse(['error' => 'Wilker tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM wilker WHERE id=?")->execute([$id]);
        logActivity('hapus', 'wilker', $id, "Wilayah kerja dihapus: $nama");
        jsonResponse(['success' => true, 'message' => 'Wilker berhasil dihapus.']);
    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
