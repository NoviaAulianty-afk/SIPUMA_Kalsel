<?php
// api/ucapan.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$pdo    = getDB();
ensurePublicationImageColumns($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

switch ($action) {
    case 'create':
        $judul   = trim($_POST['judul_konten'] ?? '');
        $waktu   = $_POST['waktu_unggah'] ?? '';
        $ig      = trim($_POST['link_ig'] ?? '') ?: null;
        $fb      = trim($_POST['link_fb'] ?? '') ?: null;
        $tiktok  = trim($_POST['link_tiktok'] ?? '') ?: null;
        if (!$judul || !$waktu) { header('Location: ' . BASE_URL . '/pages/input_data.php?tab=ucapan&error=' . urlencode('Input tidak lengkap.')); exit; }
        $gambar = uploadImage('bukti_gambar', 'ucapan');
        if (isset($_FILES['bukti_gambar']) && $_FILES['bukti_gambar']['error'] !== UPLOAD_ERR_NO_FILE && !$gambar) {
            header('Location: ' . BASE_URL . '/pages/input_data.php?tab=ucapan&error=' . urlencode('Gambar gagal diunggah. Periksa format dan ukuran file.'));
            exit;
        }
        $stmt = $pdo->prepare("INSERT INTO ucapan (judul_konten, waktu_unggah, link_ig, link_fb, link_tiktok, bukti_gambar, created_by) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$judul, $waktu, $ig, $fb, $tiktok, $gambar, currentUser()['id']]);
        logActivity('tambah', 'ucapan', $pdo->lastInsertId(), "Judul: $judul");
        header('Location: ' . BASE_URL . '/pages/input_data.php?tab=ucapan&success=' . urlencode('Ucapan berhasil ditambahkan.')); exit;

    case 'update':
        $id     = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'ucapan', $id, BASE_URL . '/pages/laporan_berita.php');
        $judul  = trim($_POST['judul_konten'] ?? '');
        $waktu  = $_POST['waktu_unggah'] ?? '';
        $ig     = trim($_POST['link_ig'] ?? '') ?: null;
        $fb     = trim($_POST['link_fb'] ?? '') ?: null;
        $tiktok = trim($_POST['link_tiktok'] ?? '') ?: null;
        if (!$id || !$judul || !$waktu) {
            if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Location: ' . BASE_URL . "/pages/edit_ucapan.php?id=$id&error=" . urlencode('Input tidak lengkap.')); exit;
            }
            jsonResponse(['error' => 'Input tidak lengkap.'], 400);
        }
        $gambar = uploadImage('bukti_gambar', 'ucapan');
        if (isset($_FILES['bukti_gambar']) && $_FILES['bukti_gambar']['error'] !== UPLOAD_ERR_NO_FILE && !$gambar) {
            if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Location: ' . BASE_URL . "/pages/edit_ucapan.php?id=$id&error=" . urlencode('Gambar gagal diunggah. Periksa format dan ukuran file.')); exit;
            }
            jsonResponse(['error' => 'Gambar gagal diunggah. Periksa format dan ukuran file.'], 400);
        }
        if (!$gambar) {
            $existingImg = trim($_POST['existing_bukti_gambar'] ?? '');
            $gambar = $existingImg !== '' ? $existingImg : null;
        }
        $pdo->prepare("UPDATE ucapan SET judul_konten=?, waktu_unggah=?, link_ig=?, link_fb=?, link_tiktok=?, bukti_gambar=? WHERE id=?")->execute([$judul, $waktu, $ig, $fb, $tiktok, $gambar, $id]);
        logActivity('edit', 'ucapan', $id, "Judul konten: $judul; waktu: $waktu; data ucapan diperbarui.");
        $retM = (int)($_POST['return_month'] ?? 0);
        $retY = (int)($_POST['return_year']  ?? 0);
        if ($retM && $retY) {
            header('Location: ' . BASE_URL . "/pages/laporan_berita.php?month=$retM&year=$retY&edited_type=ucapan&edited_id=$id&success=" . urlencode('Ucapan diperbarui.') . '#ucapan-hari-besar'); exit;
        }
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: ' . BASE_URL . "/pages/laporan_berita.php?edited_type=ucapan&edited_id=$id&success=" . urlencode('Ucapan diperbarui.') . '#ucapan-hari-besar'); exit;
        }
        jsonResponse(['success' => true, 'message' => 'Ucapan diperbarui.']);

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        assertAdminCanModifyRecord($pdo, 'ucapan', $id);
        $targetStmt = $pdo->prepare("SELECT judul_konten, waktu_unggah FROM ucapan WHERE id = ?");
        $targetStmt->execute([$id]);
        $target = $targetStmt->fetch();
        if (!$target) jsonResponse(['error' => 'Data ucapan tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM ucapan WHERE id=?")->execute([$id]);
        logActivity('hapus', 'ucapan', $id, "Ucapan dihapus: {$target['judul_konten']}; waktu {$target['waktu_unggah']}.");
        jsonResponse(['success' => true, 'message' => 'Ucapan berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
