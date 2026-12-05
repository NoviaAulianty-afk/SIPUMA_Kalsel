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
        if (!$nama) { header('Location: ' . BASE_URL . '/admin/categories.php?error=' . urlencode('Nama harus diisi.')); exit; }
        $pdo->prepare("INSERT INTO categories (nama) VALUES (?)")->execute([$nama]);
        logActivity('tambah', 'categories', $pdo->lastInsertId(), "Kategori: $nama");
        header('Location: ' . BASE_URL . '/admin/categories.php?success=' . urlencode('Kategori berhasil ditambahkan.')); exit;
    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $active = isset($_POST['is_active']) ? 1 : 0;
        if (!$id || !$nama) {
            if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Location: ' . BASE_URL . '/admin/edit_kategori.php?id=' . $id . '&error=' . urlencode('Input tidak lengkap.')); exit;
            }
            jsonResponse(['error' => 'Input tidak lengkap.'], 400);
        }
        $pdo->prepare("UPDATE categories SET nama=?, is_active=? WHERE id=?")->execute([$nama, $active, $id]);
        logActivity('edit', 'categories', $id, "Kategori: $nama; status " . ($active ? 'aktif' : 'nonaktif') . '.');
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: ' . BASE_URL . '/admin/categories.php?success=' . urlencode('Kategori diperbarui.')); exit;
        }
        jsonResponse(['success' => true, 'message' => 'Kategori diperbarui.']);
    case 'toggle_status':
        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        $st = $pdo->prepare("SELECT is_active, nama FROM categories WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $target = $st->fetch();
        if (!$target) jsonResponse(['error' => 'Kategori tidak ditemukan.'], 404);
        $newStatus = $target['is_active'] ? 0 : 1;
        $pdo->prepare("UPDATE categories SET is_active=? WHERE id=?")->execute([$newStatus, $id]);
        logActivity('edit', 'categories', $id, ($newStatus ? 'Aktifkan' : 'Nonaktifkan') . ' kategori: ' . $target['nama']);
        jsonResponse([
            'success' => true,
            'is_active' => $newStatus,
            'message' => $newStatus ? 'Kategori berhasil diaktifkan.' : 'Kategori berhasil dinonaktifkan.'
        ]);
    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        // Check if used
        $used = $pdo->prepare("SELECT COUNT(*) FROM rekap_pemberitaan WHERE category_id=?");
        $used->execute([$id]);
        if ($used->fetchColumn() > 0) jsonResponse(['error' => 'Kategori sedang digunakan oleh data berita.'], 409);
        $categoryStmt = $pdo->prepare("SELECT nama FROM categories WHERE id = ?");
        $categoryStmt->execute([$id]);
        $nama = $categoryStmt->fetchColumn();
        if ($nama === false) jsonResponse(['error' => 'Kategori tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        logActivity('hapus', 'categories', $id, "Kategori dihapus: $nama");
        jsonResponse(['success' => true, 'message' => 'Kategori berhasil dihapus.']);
    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
