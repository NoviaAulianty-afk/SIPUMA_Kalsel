<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$pdo = getDB();
ensureInsightAkunMediaSosialTable($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

switch ($action) {
    case 'create':
        $tanggal = trim($_POST['tanggal_kegiatan'] ?? '');
        $platform = trim($_POST['platform'] ?? '');
        $jumlah = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);
        $link = trim($_POST['link_hasil_kegiatan'] ?? '') ?: null;
        $validDate = DateTime::createFromFormat('!Y-m-d', $tanggal);
        if ($platform === '' || !$validDate || $validDate->format('Y-m-d') !== $tanggal || $jumlah === false || $jumlah < 0) {
            header('Location: ' . BASE_URL . '/pages/input_data.php?tab=insight_medsos&error=' . urlencode('Tanggal dan platform wajib diisi dengan benar, jumlah tidak boleh kurang dari 0.'));
            exit;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO insight_akun_media_sosial (tanggal_kegiatan, platform, jumlah, link_hasil_kegiatan, created_by)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$tanggal, $platform, $jumlah, $link, currentUser()['id']]);
        logActivity('tambah', 'insight_akun_media_sosial', $pdo->lastInsertId(), "Platform: $platform");
        header('Location: ' . BASE_URL . '/pages/input_data.php?tab=insight_medsos&success=' . urlencode('Data insight akun media sosial berhasil ditambahkan.'));
        exit;

    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'insight_akun_media_sosial', $id, BASE_URL . '/pages/laporan_berita.php');
        $tanggal = trim($_POST['tanggal_kegiatan'] ?? '');
        $platform = trim($_POST['platform'] ?? '');
        $jumlah = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);
        $link = trim($_POST['link_hasil_kegiatan'] ?? '') ?: null;
        if (!$id || $platform === '' || $jumlah === false || $jumlah < 0) {
            jsonResponse(['error' => 'Platform wajib diisi dan jumlah tidak boleh kurang dari 0.'], 400);
        }

        if ($tanggal !== '') {
            $validDate = DateTime::createFromFormat('!Y-m-d', $tanggal);
            if (!$validDate || $validDate->format('Y-m-d') !== $tanggal) {
                jsonResponse(['error' => 'Tanggal kegiatan tidak valid.'], 400);
            }
            $stmt = $pdo->prepare(
                "UPDATE insight_akun_media_sosial
                 SET tanggal_kegiatan=?, platform=?, jumlah=?, link_hasil_kegiatan=?
                 WHERE id=?"
            );
            $stmt->execute([$tanggal, $platform, $jumlah, $link, $id]);
        } else {
            $stmt = $pdo->prepare(
                "UPDATE insight_akun_media_sosial
                 SET platform=?, jumlah=?, link_hasil_kegiatan=?
                 WHERE id=?"
            );
            $stmt->execute([$platform, $jumlah, $link, $id]);
        }
        logActivity('edit', 'insight_akun_media_sosial', $id, "Platform: $platform; tanggal: " . ($tanggal ?: 'tidak diubah') . "; jumlah: $jumlah; data insight diperbarui.");
        $retM = (int)($_POST['return_month'] ?? 0);
        $retY = (int)($_POST['return_year']  ?? 0);
        if ($retM && $retY) {
            header('Location: ' . BASE_URL . "/pages/laporan_berita.php?month=$retM&year=$retY&edited_type=insight_medsos&edited_id=$id&success=" . urlencode('Data insight akun media sosial berhasil diperbarui.') . '#insight-akun-media-sosial'); exit;
        }
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: ' . BASE_URL . "/pages/laporan_berita.php?edited_type=insight_medsos&edited_id=$id&success=" . urlencode('Data insight akun media sosial berhasil diperbarui.') . '#insight-akun-media-sosial'); exit;
        }
        jsonResponse(['success' => true, 'message' => 'Data insight akun media sosial berhasil diperbarui.']);

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        assertAdminCanModifyRecord($pdo, 'insight_akun_media_sosial', $id);
        $targetStmt = $pdo->prepare("SELECT platform, tanggal_kegiatan, jumlah FROM insight_akun_media_sosial WHERE id = ?");
        $targetStmt->execute([$id]);
        $target = $targetStmt->fetch();
        if (!$target) jsonResponse(['error' => 'Data insight tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM insight_akun_media_sosial WHERE id=?")->execute([$id]);
        logActivity(
            'hapus',
            'insight_akun_media_sosial',
            $id,
            "Data insight dihapus: {$target['platform']}, {$target['tanggal_kegiatan']}, jumlah {$target['jumlah']}."
        );
        jsonResponse(['success' => true, 'message' => 'Data insight akun media sosial berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
