<?php
// api/komunikasi_internal.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$pdo    = getDB();
ensureKomunikasiInternalTanggalColumn($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

switch ($action) {
    case 'create':
        $tanggal = trim($_POST['tanggal_kegiatan'] ?? '');
        $judul  = trim($_POST['judul_kegiatan'] ?? '');
        $jumlah = (int)($_POST['jumlah'] ?? 1);
        $link   = trim($_POST['link_hasil_kegiatan'] ?? '') ?: null;
        $validDate = DateTime::createFromFormat('!Y-m-d', $tanggal);
        if (!$judul || !$validDate || $validDate->format('Y-m-d') !== $tanggal || $jumlah < 0) {
            header('Location: ' . BASE_URL . '/pages/input_data.php?tab=internal&error=' . urlencode('Tanggal dan judul harus diisi dengan benar, jumlah tidak boleh kurang dari 0.')); exit;
        }
        $stmt = $pdo->prepare("INSERT INTO komunikasi_internal (tanggal_kegiatan, judul_kegiatan, jumlah, link_hasil_kegiatan, created_by) VALUES (?,?,?,?,?)");
        $stmt->execute([$tanggal, $judul, $jumlah, $link, currentUser()['id']]);
        logActivity('tambah', 'komunikasi_internal', $pdo->lastInsertId(), "Judul: $judul");
        header('Location: ' . BASE_URL . '/pages/input_data.php?tab=internal&success=' . urlencode('Data berhasil ditambahkan.')); exit;

    case 'update':
        $id     = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'komunikasi_internal', $id, BASE_URL . '/pages/laporan_berita.php');
        $tanggal = trim($_POST['tanggal_kegiatan'] ?? '');
        $judul  = trim($_POST['judul_kegiatan'] ?? '');
        $jumlah = (int)($_POST['jumlah'] ?? 1);
        $link   = trim($_POST['link_hasil_kegiatan'] ?? '') ?: null;
        if (!$id || !$judul || $jumlah < 0) {
            if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Location: ' . BASE_URL . "/pages/edit_internal.php?id=$id&error=" . urlencode('Input tidak valid. Jumlah tidak boleh kurang dari 0.')); exit;
            }
            jsonResponse(['error' => 'Input tidak valid. Jumlah tidak boleh kurang dari 0.'], 400);
        }
        if ($tanggal !== '') {
            $validDate = DateTime::createFromFormat('!Y-m-d', $tanggal);
            if (!$validDate || $validDate->format('Y-m-d') !== $tanggal) {
                jsonResponse(['error' => 'Tanggal kegiatan tidak valid.'], 400);
            }
            $pdo->prepare("UPDATE komunikasi_internal SET tanggal_kegiatan=?, judul_kegiatan=?, jumlah=?, link_hasil_kegiatan=? WHERE id=?")->execute([$tanggal, $judul, $jumlah, $link, $id]);
        } else {
            $pdo->prepare("UPDATE komunikasi_internal SET judul_kegiatan=?, jumlah=?, link_hasil_kegiatan=? WHERE id=?")->execute([$judul, $jumlah, $link, $id]);
        }
        logActivity('edit', 'komunikasi_internal', $id, "Judul: $judul; tanggal: " . ($tanggal ?: 'tidak diubah') . "; jumlah: $jumlah; data diperbarui.");
        $retM = (int)($_POST['return_month'] ?? 0);
        $retY = (int)($_POST['return_year']  ?? 0);
        if ($retM && $retY) {
            header('Location: ' . BASE_URL . "/pages/laporan_berita.php?month=$retM&year=$retY&edited_type=internal&edited_id=$id&success=" . urlencode('Data berhasil diperbarui.') . '#komunikasi-internal'); exit;
        }
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: ' . BASE_URL . "/pages/laporan_berita.php?edited_type=internal&edited_id=$id&success=" . urlencode('Data berhasil diperbarui.') . '#komunikasi-internal'); exit;
        }
        jsonResponse(['success' => true, 'message' => 'Data berhasil diperbarui.']);

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        assertAdminCanModifyRecord($pdo, 'komunikasi_internal', $id);
        $targetStmt = $pdo->prepare("SELECT tanggal_kegiatan, judul_kegiatan, jumlah FROM komunikasi_internal WHERE id = ?");
        $targetStmt->execute([$id]);
        $target = $targetStmt->fetch();
        if (!$target) jsonResponse(['error' => 'Data komunikasi internal tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM komunikasi_internal WHERE id=?")->execute([$id]);
        logActivity(
            'hapus',
            'komunikasi_internal',
            $id,
            "Data komunikasi internal dihapus: {$target['judul_kegiatan']}, tanggal {$target['tanggal_kegiatan']}, jumlah {$target['jumlah']}."
        );
        jsonResponse(['success' => true, 'message' => 'Data berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
