<?php
// api/media_monitoring.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$pdo    = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

$validJenisMed = ['internasional','nasional','lokal','radio'];
$validJenisPub = ['online','cetak','radio','televisi','youtube'];

switch ($action) {
    case 'create':
        $judul   = trim($_POST['judul_berita'] ?? '');
        $waktu   = $_POST['waktu_unggah'] ?? '';
        $jMed    = $_POST['jenis_media'] ?? '';
        $jPub    = $_POST['jenis_publikasi'] ?? 'online';
        $bType   = $_POST['bukti_type'] ?? 'link';
        if (!in_array($jPub, $validJenisPub)) $jPub = 'online';
        if (($jPub === 'televisi' || $jPub === 'youtube') && !in_array($jMed, $validJenisMed)) {
            $jMed = 'nasional';
        }
        if (!$judul || !$waktu || !in_array($jMed, $validJenisMed)) {
            header('Location: ' . BASE_URL . '/pages/input_data.php?tab=monitoring&error=' . urlencode('Input tidak lengkap.')); exit;
        }
        // Append timecode to judul for TV/YouTube
        $tc = trim($_POST['media_timecode'] ?? '');
        if (($jPub === 'televisi' || $jPub === 'youtube') && preg_match('/^\d{2}:\d{2}:\d{2}$/', $tc)) {
            // Strip any existing timecode first, then append
            $judul = preg_replace('/\s*\(\d{1,2}:\d{2}:\d{2}\)\s*$/', '', $judul);
            $judul = rtrim($judul) . ' (' . $tc . ')';
        }
        $bLink = $bType === 'link' ? (trim($_POST['bukti_link'] ?? '') ?: null) : null;
        $bGambar = $bType === 'gambar' ? uploadImage('bukti_gambar', 'monitoring') : null;
        $stmt = $pdo->prepare("INSERT INTO media_monitoring (judul_berita, waktu_unggah, jenis_media, jenis_publikasi, bukti_type, bukti_link, bukti_gambar, created_by) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([$judul, $waktu, $jMed, $jPub, $bType, $bLink, $bGambar, currentUser()['id']]);
        logActivity('tambah', 'media_monitoring', $pdo->lastInsertId(), "Judul: $judul");
        header('Location: ' . BASE_URL . '/pages/input_data.php?tab=monitoring&success=' . urlencode('Data monitoring berhasil ditambahkan.')); exit;

    case 'update':
        $id      = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'media_monitoring', $id, BASE_URL . '/pages/monitoring_media.php');
        $judul   = trim($_POST['judul_berita'] ?? '');
        $waktu   = $_POST['waktu_unggah'] ?? '';
        $jMed    = $_POST['jenis_media'] ?? '';
        $jPub    = $_POST['jenis_publikasi'] ?? 'online';
        $bType   = $_POST['bukti_type'] ?? 'link';
        if (!in_array($jPub, $validJenisPub)) $jPub = 'online';
        if (($jPub === 'televisi' || $jPub === 'youtube') && !in_array($jMed, $validJenisMed)) {
            $jMed = 'nasional';
        }
        if (!$id || !$judul || !$waktu || !in_array($jMed, $validJenisMed)) {
            header('Location: ' . BASE_URL . '/pages/input_data.php?tab=monitoring&error=' . urlencode('Input tidak lengkap.')); exit;
        }
        if (!in_array($jPub, $validJenisPub)) $jPub = 'online';
        // Append timecode to judul for TV/YouTube
        $tc = trim($_POST['media_timecode'] ?? '');
        // Always strip existing timecode first
        $judul = preg_replace('/\s*\(\d{1,2}:\d{2}:\d{2}\)\s*$/', '', $judul);
        if (($jPub === 'televisi' || $jPub === 'youtube') && preg_match('/^\d{2}:\d{2}:\d{2}$/', $tc)) {
            $judul = rtrim($judul) . ' (' . $tc . ')';
        }
        $bLink   = $bType === 'link' ? (trim($_POST['bukti_link'] ?? '') ?: null) : null;
        $bGambar = $bType === 'gambar' ? (uploadImage('bukti_gambar', 'monitoring') ?: ($_POST['existing_gambar'] ?? null)) : null;
        $pdo->prepare("UPDATE media_monitoring SET judul_berita=?, waktu_unggah=?, jenis_media=?, jenis_publikasi=?, bukti_type=?, bukti_link=?, bukti_gambar=? WHERE id=?")->execute([$judul, $waktu, $jMed, $jPub, $bType, $bLink, $bGambar, $id]);
        logActivity('edit', 'media_monitoring', $id);
        $retM = (int)($_POST['return_month'] ?? 0);
        $retY = (int)($_POST['return_year']  ?? 0);
        $retQ = ($retM && $retY) ? "?month=$retM&year=$retY&edited_type=monitoring&edited_id=$id&success=" : "?edited_type=monitoring&edited_id=$id&success=";
        header('Location: ' . BASE_URL . '/pages/monitoring_media.php' . $retQ . urlencode('Data monitoring diperbarui.') . '#rekap-media-monitoring'); exit;

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        assertAdminCanModifyRecord($pdo, 'media_monitoring', $id);
        $pdo->prepare("DELETE FROM media_monitoring WHERE id=?")->execute([$id]);
        logActivity('hapus', 'media_monitoring', $id);
        jsonResponse(['success' => true, 'message' => 'Data berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
