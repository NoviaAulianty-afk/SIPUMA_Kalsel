<?php
// api/produk_kehumasan.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$pdo    = getDB();
ensureProdukKehumasanYouTubeColumn($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

switch ($action) {
    case 'create':
        $judul   = trim($_POST['judul_kegiatan'] ?? '');
        $waktu   = $_POST['waktu'] ?? '';
        $ig      = trim($_POST['link_ig'] ?? '') ?: null;
        $fb      = trim($_POST['link_fb'] ?? '') ?: null;
        $tiktok  = trim($_POST['link_tiktok'] ?? '') ?: null;
        $youtube = trim($_POST['link_youtube'] ?? '') ?: null;
        if (!$judul || !$waktu) { header('Location: ' . BASE_URL . '/pages/input_data.php?tab=kehumasan&error=' . urlencode('Input tidak lengkap.')); exit; }
        $foto = uploadImage('hasil_kegiatan_foto', 'kehumasan');
        $stmt = $pdo->prepare("INSERT INTO produk_kehumasan (judul_kegiatan, waktu, hasil_kegiatan_foto, link_ig, link_fb, link_tiktok, link_youtube, created_by) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([$judul, $waktu, $foto, $ig, $fb, $tiktok, $youtube, currentUser()['id']]);
        logActivity('tambah', 'produk_kehumasan', $pdo->lastInsertId(), "Judul: $judul");
        header('Location: ' . BASE_URL . '/pages/input_data.php?tab=kehumasan&success=' . urlencode('Produk kehumasan berhasil ditambahkan.')); exit;

    case 'update':
        $id      = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'produk_kehumasan', $id, BASE_URL . '/pages/laporan_berita.php');
        $judul   = trim($_POST['judul_kegiatan'] ?? '');
        $waktu   = $_POST['waktu'] ?? '';
        $ig      = trim($_POST['link_ig'] ?? '') ?: null;
        $fb      = trim($_POST['link_fb'] ?? '') ?: null;
        $tiktok  = trim($_POST['link_tiktok'] ?? '') ?: null;
        $youtube = trim($_POST['link_youtube'] ?? '') ?: null;
        if (!$id || !$judul || !$waktu) { header('Location: ' . BASE_URL . '/pages/input_data.php?tab=kehumasan&error=' . urlencode('Input tidak lengkap.')); exit; }
        $foto = uploadImage('hasil_kegiatan_foto', 'kehumasan');
        if (!$foto) $foto = trim($_POST['existing_foto'] ?? '') ?: null;
        $pdo->prepare("UPDATE produk_kehumasan SET judul_kegiatan=?, waktu=?, hasil_kegiatan_foto=?, link_ig=?, link_fb=?, link_tiktok=?, link_youtube=? WHERE id=?")->execute([$judul, $waktu, $foto, $ig, $fb, $tiktok, $youtube, $id]);
        logActivity('edit', 'produk_kehumasan', $id, "Judul produk kehumasan: $judul; waktu: $waktu; data diperbarui.");
        $retM = (int)($_POST['return_month'] ?? 0);
        $retY = (int)($_POST['return_year']  ?? 0);
        $retQ = ($retM && $retY) ? "?month=$retM&year=$retY&edited_type=kehumasan&edited_id=$id&success=" : "?edited_type=kehumasan&edited_id=$id&success=";
        header('Location: ' . BASE_URL . '/pages/laporan_berita.php' . $retQ . urlencode('Produk kehumasan diperbarui.') . '#produk-kehumasan'); exit;

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        assertAdminCanModifyRecord($pdo, 'produk_kehumasan', $id);
        $targetStmt = $pdo->prepare("SELECT judul_kegiatan, waktu FROM produk_kehumasan WHERE id = ?");
        $targetStmt->execute([$id]);
        $target = $targetStmt->fetch();
        if (!$target) jsonResponse(['error' => 'Produk kehumasan tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM produk_kehumasan WHERE id=?")->execute([$id]);
        logActivity('hapus', 'produk_kehumasan', $id, "Produk kehumasan dihapus: {$target['judul_kegiatan']}; waktu {$target['waktu']}.");
        jsonResponse(['success' => true, 'message' => 'Data berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
