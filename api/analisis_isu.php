<?php
// api/analisis_isu.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$pdo    = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

switch ($action) {
    case 'create':
        $topik   = trim($_POST['topik'] ?? '');
        $waktu   = $_POST['waktu_unggah'] ?? '';
        $bType   = $_POST['bukti_type'] ?? 'link';
        $ket     = trim($_POST['keterangan'] ?? '') ?: null;
        if (!$topik || !$waktu) { header('Location: ' . BASE_URL . '/pages/input_data.php?tab=analisis&error=' . urlencode('Input tidak lengkap.')); exit; }
        $bLink   = $bType === 'link' ? (trim($_POST['bukti_link'] ?? '') ?: null) : null;
        $bGambar = $bType === 'gambar' ? uploadImage('bukti_gambar', 'analisis') : null;
        $stmt = $pdo->prepare("INSERT INTO analisis_isu (topik, waktu_unggah, bukti_type, bukti_link, bukti_gambar, keterangan, created_by) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$topik, $waktu, $bType, $bLink, $bGambar, $ket, currentUser()['id']]);
        logActivity('tambah', 'analisis_isu', $pdo->lastInsertId(), "Topik: $topik");
        header('Location: ' . BASE_URL . '/pages/input_data.php?tab=analisis&success=' . urlencode('Data analisis berhasil ditambahkan.')); exit;

    case 'update':
        $id      = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'analisis_isu', $id, BASE_URL . '/pages/monitoring_media.php');
        $topik   = trim($_POST['topik'] ?? '');
        $waktu   = $_POST['waktu_unggah'] ?? '';
        $bType   = $_POST['bukti_type'] ?? 'link';
        $ket     = trim($_POST['keterangan'] ?? '') ?: null;
        if (!$id || !$topik || !$waktu) { header('Location: ' . BASE_URL . '/pages/input_data.php?tab=analisis&error=' . urlencode('Input tidak lengkap.')); exit; }
        $bLink   = $bType === 'link' ? (trim($_POST['bukti_link'] ?? '') ?: null) : null;
        $bGambar = $bType === 'gambar' ? (uploadImage('bukti_gambar', 'analisis') ?: (trim($_POST['existing_gambar'] ?? '') ?: null)) : null;
        $pdo->prepare("UPDATE analisis_isu SET topik=?, waktu_unggah=?, bukti_type=?, bukti_link=?, bukti_gambar=?, keterangan=? WHERE id=?")->execute([$topik, $waktu, $bType, $bLink, $bGambar, $ket, $id]);
        logActivity('edit', 'analisis_isu', $id, "Topik: $topik; data analisis diperbarui.");
        $retM = (int)($_POST['return_month'] ?? 0);
        $retY = (int)($_POST['return_year']  ?? 0);
        $retQ = ($retM && $retY) ? "?month=$retM&year=$retY&edited_type=analisis&edited_id=$id&success=" : "?edited_type=analisis&edited_id=$id&success=";
        header('Location: ' . BASE_URL . '/pages/monitoring_media.php' . $retQ . urlencode('Data analisis diperbarui.') . '#analisis-isu-eksternal'); exit;

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        assertAdminCanModifyRecord($pdo, 'analisis_isu', $id);
        $targetStmt = $pdo->prepare("SELECT topik FROM analisis_isu WHERE id = ?");
        $targetStmt->execute([$id]);
        $topik = $targetStmt->fetchColumn();
        if ($topik === false) jsonResponse(['error' => 'Data analisis tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM analisis_isu WHERE id=?")->execute([$id]);
        logActivity('hapus', 'analisis_isu', $id, "Topik dihapus: $topik");
        jsonResponse(['success' => true, 'message' => 'Data berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
