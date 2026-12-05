<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireAdmin();

$pdo = getDB();
ensureJenisKegiatanTable($pdo);
$action = $_GET['action'] ?? '';
$mutatingActions = ['create', 'update', 'toggle_status', 'delete'];
if (in_array($action, $mutatingActions, true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Metode permintaan tidak valid.'], 405);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
}

function redirectJenisKegiatan(string $query = ''): void {
    header('Location: ' . BASE_URL . '/admin/jenis_kegiatan.php' . $query);
    exit;
}

function validJenisKegiatanName(string $nama): bool {
    return $nama !== '' && preg_match('/^.{1,100}$/u', $nama) === 1;
}

switch ($action) {
    case 'create':
        $namaInput = $_POST['nama'] ?? '';
        $nama = is_string($namaInput) ? trim($namaInput) : '';
        $kategoriId = (int)($_POST['kategori_kegiatan_id'] ?? 0);
        if (!validJenisKegiatanName($nama) || !isValidKategoriKegiatan($pdo, $kategoriId)) {
            redirectJenisKegiatan('?error=' . urlencode('Nama dan kelompok jenis kegiatan wajib diisi dengan benar.'));
        }
        $exists = $pdo->prepare("SELECT COUNT(*) FROM jenis_kegiatan WHERE nama = ?");
        $exists->execute([$nama]);
        if ($exists->fetchColumn()) {
            redirectJenisKegiatan('?error=' . urlencode('Jenis kegiatan tersebut sudah ada.'));
        }
        $pdo->prepare("INSERT INTO jenis_kegiatan (nama, parent_id) VALUES (?, ?)")->execute([$nama, $kategoriId]);
        logActivity('tambah', 'jenis_kegiatan', (int)$pdo->lastInsertId(), "Jenis kegiatan ditambahkan: $nama");
        redirectJenisKegiatan('?success=' . urlencode('Jenis kegiatan berhasil ditambahkan.'));

    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $namaInput = $_POST['nama'] ?? '';
        $nama = is_string($namaInput) ? trim($namaInput) : '';
        $kategoriId = (int)($_POST['kategori_kegiatan_id'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if (!$id || !validJenisKegiatanName($nama) || !isValidKategoriKegiatan($pdo, $kategoriId)) {
            header('Location: ' . BASE_URL . '/admin/edit_jenis_kegiatan.php?id=' . $id . '&error=' . urlencode('Nama dan kelompok jenis kegiatan wajib diisi dengan benar.'));
            exit;
        }
        $exists = $pdo->prepare("SELECT COUNT(*) FROM jenis_kegiatan WHERE nama = ? AND id <> ?");
        $exists->execute([$nama, $id]);
        if ($exists->fetchColumn()) {
            header('Location: ' . BASE_URL . '/admin/edit_jenis_kegiatan.php?id=' . $id . '&error=' . urlencode('Jenis kegiatan tersebut sudah ada.'));
            exit;
        }
        $check = $pdo->prepare("SELECT 1 FROM jenis_kegiatan WHERE id = ? AND parent_id IS NOT NULL LIMIT 1");
        $check->execute([$id]);
        if (!$check->fetchColumn()) {
            redirectJenisKegiatan('?error=' . urlencode('Jenis kegiatan tidak ditemukan.'));
        }
        $stmt = $pdo->prepare("UPDATE jenis_kegiatan SET nama = ?, parent_id = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$nama, $kategoriId, $active, $id]);
        logActivity('edit', 'jenis_kegiatan', $id, "Jenis kegiatan diperbarui: $nama; status: " . ($active ? 'aktif' : 'nonaktif'));
        redirectJenisKegiatan('?success=' . urlencode('Jenis kegiatan berhasil diperbarui.'));

    case 'toggle_status':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            jsonResponse(['error' => 'ID tidak valid.'], 400);
        }
        $stmt = $pdo->prepare("SELECT is_active, nama, parent_id FROM jenis_kegiatan WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $jenis = $stmt->fetch();
        if (!$jenis) {
            jsonResponse(['error' => 'Jenis kegiatan tidak ditemukan.'], 404);
        }
        if ($jenis['parent_id'] === null) {
            jsonResponse(['error' => 'Kelompok Internal/Eksternal tidak dapat dinonaktifkan.'], 400);
        }
        $newStatus = $jenis['is_active'] ? 0 : 1;
        $pdo->prepare("UPDATE jenis_kegiatan SET is_active = ? WHERE id = ?")->execute([$newStatus, $id]);
        logActivity('edit', 'jenis_kegiatan', $id, ($newStatus ? 'Aktifkan' : 'Nonaktifkan') . ' jenis kegiatan: ' . $jenis['nama']);
        jsonResponse([
            'success' => true,
            'is_active' => $newStatus,
            'message' => $newStatus ? 'Jenis kegiatan berhasil diaktifkan.' : 'Jenis kegiatan berhasil dinonaktifkan.'
        ]);

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            jsonResponse(['error' => 'ID tidak valid.'], 400);
        }
        $stmt = $pdo->prepare("SELECT nama, parent_id FROM jenis_kegiatan WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $jenis = $stmt->fetch();
        if (!$jenis) {
            jsonResponse(['error' => 'Jenis kegiatan tidak ditemukan.'], 404);
        }
        if ($jenis['parent_id'] === null) {
            jsonResponse(['error' => 'Kelompok Internal/Eksternal tidak dapat dihapus.'], 400);
        }
        $pdo->prepare("DELETE FROM jenis_kegiatan WHERE id = ?")->execute([$id]);
        logActivity('hapus', 'jenis_kegiatan', $id, 'Jenis kegiatan dihapus: ' . $jenis['nama']);
        jsonResponse(['success' => true, 'message' => 'Jenis kegiatan berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
