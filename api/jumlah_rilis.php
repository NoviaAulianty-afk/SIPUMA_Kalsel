<?php
// api/jumlah_rilis.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$pdo    = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

switch ($action) {
    case 'create':
        $nomor  = trim($_POST['nomor_rilis'] ?? '');
        $judul  = trim($_POST['judul'] ?? '');
        $tgl    = $_POST['tanggal_rilis'] ?? '';
        if (!$nomor || !$judul || !$tgl) { header('Location: ' . BASE_URL . '/pages/input_data.php?tab=rilis&error=' . urlencode('Input tidak lengkap.')); exit; }
        $stmt = $pdo->prepare("INSERT INTO jumlah_rilis (nomor_rilis, judul, tanggal_rilis, created_by) VALUES (?,?,?,?)");
        $stmt->execute([$nomor, $judul, $tgl, currentUser()['id']]);
        logActivity('tambah', 'jumlah_rilis', $pdo->lastInsertId(), "Rilis: $nomor");
        header('Location: ' . BASE_URL . '/pages/input_data.php?tab=rilis&success=' . urlencode('Rilis berhasil ditambahkan.')); exit;

    case 'update':
        $id     = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'jumlah_rilis', $id, BASE_URL . '/pages/laporan_bkhit.php');
        $nomor  = trim($_POST['nomor_rilis'] ?? '');
        $judul  = trim($_POST['judul'] ?? '');
        $tgl    = $_POST['tanggal_rilis'] ?? '';
        if (!$id || !$nomor || !$judul || !$tgl) { header('Location: ' . BASE_URL . '/pages/input_data.php?tab=rilis&error=' . urlencode('Input tidak lengkap.')); exit; }
        $pdo->prepare("UPDATE jumlah_rilis SET nomor_rilis=?, judul=?, tanggal_rilis=? WHERE id=?")->execute([$nomor, $judul, $tgl, $id]);
        logActivity('edit', 'jumlah_rilis', $id, "Rilis nomor $nomor, judul: $judul; data diperbarui.");
        $retM = (int)($_POST['return_month'] ?? 0);
        $retY = (int)($_POST['return_year']  ?? 0);
        $retQ = ($retM && $retY) ? "?month=$retM&year=$retY&edited_type=rilis&edited_id=$id&success=" : "?edited_type=rilis&edited_id=$id&success=";
        header('Location: ' . BASE_URL . '/pages/laporan_bkhit.php' . $retQ . urlencode('Rilis diperbarui.') . '#jumlah-rilis'); exit;

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        assertAdminCanModifyRecord($pdo, 'jumlah_rilis', $id);
        $targetStmt = $pdo->prepare("SELECT nomor_rilis, judul FROM jumlah_rilis WHERE id = ?");
        $targetStmt->execute([$id]);
        $target = $targetStmt->fetch();
        if (!$target) jsonResponse(['error' => 'Data rilis tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM jumlah_rilis WHERE id=?")->execute([$id]);
        logActivity('hapus', 'jumlah_rilis', $id, "Rilis dihapus: nomor {$target['nomor_rilis']}, judul: {$target['judul']}");
        jsonResponse(['success' => true, 'message' => 'Data berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
