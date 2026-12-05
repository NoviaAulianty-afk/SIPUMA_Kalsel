<?php
// api/luar_ruangan.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$pdo    = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

$validJenis = ['billboard','spanduk','banner','poster','iklan_transportasi'];

switch ($action) {
    case 'create':
        $jenis  = $_POST['jenis'] ?? '';
        $tema   = trim($_POST['tema'] ?? '');
        $jumlah = (int)($_POST['jumlah'] ?? 1);
        $bulan  = (int)($_POST['bulan'] ?? date('n'));
        $tahun  = (int)($_POST['tahun'] ?? date('Y'));
        if (!in_array($jenis, $validJenis) || !$tema) { header('Location: ' . BASE_URL . '/pages/input_data.php?tab=luar_ruangan&error=' . urlencode('Input tidak lengkap.')); exit; }
        $stmt = $pdo->prepare("INSERT INTO luar_ruangan (jenis, tema, jumlah, bulan, tahun, created_by) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$jenis, $tema, $jumlah, $bulan, $tahun, currentUser()['id']]);
        logActivity('tambah', 'luar_ruangan', $pdo->lastInsertId(), "Jenis: $jenis");
        header('Location: ' . BASE_URL . '/pages/input_data.php?tab=luar_ruangan&success=' . urlencode('Data berhasil ditambahkan.')); exit;

    case 'update':
        $id     = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'luar_ruangan', $id, BASE_URL . '/pages/laporan_bkhit.php');
        $jenis  = $_POST['jenis'] ?? '';
        $tema   = trim($_POST['tema'] ?? '');
        $jumlah = (int)($_POST['jumlah'] ?? 1);
        $bulan  = (int)($_POST['bulan'] ?? date('n'));
        $tahun  = (int)($_POST['tahun'] ?? date('Y'));
        if (!$id || !in_array($jenis, $validJenis) || !$tema) { header('Location: ' . BASE_URL . '/pages/input_data.php?tab=luar_ruangan&error=' . urlencode('Input tidak lengkap.')); exit; }
        $pdo->prepare("UPDATE luar_ruangan SET jenis=?, tema=?, jumlah=?, bulan=?, tahun=? WHERE id=?")->execute([$jenis, $tema, $jumlah, $bulan, $tahun, $id]);
        logActivity('edit', 'luar_ruangan', $id, "Jenis: $jenis; tema: $tema; jumlah: $jumlah; periode: $bulan/$tahun; data diperbarui.");
        $retM = (int)($_POST['return_month'] ?? 0);
        $retY = (int)($_POST['return_year']  ?? 0);
        $retQ = ($retM && $retY) ? "?month=$retM&year=$retY&edited_type=luar_ruangan&edited_id=$id&success=" : "?edited_type=luar_ruangan&edited_id=$id&success=";
        header('Location: ' . BASE_URL . '/pages/laporan_bkhit.php' . $retQ . urlencode('Data diperbarui.') . '#publikasi-luar-ruangan'); exit;

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        assertAdminCanModifyRecord($pdo, 'luar_ruangan', $id);
        $targetStmt = $pdo->prepare("SELECT jenis, tema, jumlah, bulan, tahun FROM luar_ruangan WHERE id = ?");
        $targetStmt->execute([$id]);
        $target = $targetStmt->fetch();
        if (!$target) jsonResponse(['error' => 'Data publikasi luar ruangan tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM luar_ruangan WHERE id=?")->execute([$id]);
        logActivity(
            'hapus',
            'luar_ruangan',
            $id,
            "Data luar ruangan dihapus: {$target['jenis']}, tema {$target['tema']}, jumlah {$target['jumlah']}, periode {$target['bulan']}/{$target['tahun']}."
        );
        jsonResponse(['success' => true, 'message' => 'Data berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
