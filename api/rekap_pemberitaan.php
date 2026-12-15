<?php
// api/rekap_pemberitaan.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$pdo    = getDB();
ensurePublicationImageColumns($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
}

switch ($action) {
    case 'create':
        $judul    = trim($_POST['judul_berita'] ?? '');
        $waktu    = $_POST['waktu_unggah'] ?? '';
        $linkIg   = trim($_POST['link_ig'] ?? '') ?: null;
        $linkFb   = trim($_POST['link_fb'] ?? '') ?: null;
        $linkWeb  = trim($_POST['link_website'] ?? '') ?: null;
        $wilkerId = (int)($_POST['wilker_id'] ?? 0);
        $catRaw   = trim($_POST['category_id'] ?? '');

        // Handle "Lainnya" — create new category on-the-fly
        if ($catRaw === 'lainnya') {
            $customName = trim($_POST['category_custom'] ?? '');
            if (!$customName) redirectBack('Nama kategori tidak boleh kosong.', 'error');
            // Check if already exists (case-insensitive)
            $existing = $pdo->prepare("SELECT id FROM categories WHERE LOWER(nama)=LOWER(?) LIMIT 1");
            $existing->execute([$customName]);
            $found = $existing->fetchColumn();
            if ($found) {
                $catId = (int)$found;
            } else {
                $pdo->prepare("INSERT INTO categories (nama, is_active) VALUES (?, 1)")->execute([$customName]);
                $catId = (int)$pdo->lastInsertId();
            }
        } else {
            $catId = (int)$catRaw;
        }

        if (!$judul || !$waktu || !$wilkerId || !$catId) {
            redirectBack('Input tidak lengkap.', 'error');
        }

        $gambar = uploadImage('bukti_gambar', 'rekap_pemberitaan');
        if (isset($_FILES['bukti_gambar']) && $_FILES['bukti_gambar']['error'] !== UPLOAD_ERR_NO_FILE && !$gambar) {
            redirectBack('Gambar gagal diunggah. Periksa format dan ukuran file.', 'error');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO rekap_pemberitaan (judul_berita, waktu_unggah, link_ig, link_fb, link_website, bukti_gambar, wilker_id, category_id, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$judul, $waktu, $linkIg, $linkFb, $linkWeb, $gambar, $wilkerId, $catId, currentUser()['id']]);
        $newId = $pdo->lastInsertId();
        logActivity('tambah', 'rekap_pemberitaan', $newId, "Judul: $judul");

        redirectBack('Berita berhasil ditambahkan.', 'success');
        break;

    case 'update':
        $id       = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'rekap_pemberitaan', $id, BASE_URL . '/pages/laporan_berita.php');
        $judul    = trim($_POST['judul_berita'] ?? '');
        $waktu    = $_POST['waktu_unggah'] ?? '';
        $linkIg   = trim($_POST['link_ig'] ?? '') ?: null;
        $linkFb   = trim($_POST['link_fb'] ?? '') ?: null;
        $linkWeb  = trim($_POST['link_website'] ?? '') ?: null;
        $wilkerId = (int)($_POST['wilker_id'] ?? 0);
        $catRaw   = trim($_POST['category_id'] ?? '');

        // Handle "Lainnya"
        if ($catRaw === 'lainnya') {
            $customName = trim($_POST['category_custom'] ?? '');
            if (!$customName) jsonResponse(['error' => 'Nama kategori tidak boleh kosong.'], 400);
            $existing = $pdo->prepare("SELECT id FROM categories WHERE LOWER(nama)=LOWER(?) LIMIT 1");
            $existing->execute([$customName]);
            $found = $existing->fetchColumn();
            if ($found) {
                $catId = (int)$found;
            } else {
                $pdo->prepare("INSERT INTO categories (nama, is_active) VALUES (?, 1)")->execute([$customName]);
                $catId = (int)$pdo->lastInsertId();
            }
        } else {
            $catId = (int)$catRaw;
        }

        if (!$id || !$judul || !$waktu || !$wilkerId || !$catId) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) jsonResponse(['error' => 'Input tidak lengkap.'], 400);
            redirectBack('Input tidak lengkap.', 'error', BASE_URL . "/pages/edit_berita.php?id=$id");
        }

        $gambar = uploadImage('bukti_gambar', 'rekap_pemberitaan');
        if (isset($_FILES['bukti_gambar']) && $_FILES['bukti_gambar']['error'] !== UPLOAD_ERR_NO_FILE && !$gambar) {
            $message = 'Gambar gagal diunggah. Periksa format dan ukuran file.';
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) jsonResponse(['error' => $message], 400);
            redirectBack($message, 'error');
        }
        if (!$gambar) {
            $existingImg = trim($_POST['existing_bukti_gambar'] ?? '');
            $gambar = $existingImg !== '' ? $existingImg : null;
        }

        $stmt = $pdo->prepare(
            "UPDATE rekap_pemberitaan SET judul_berita=?, waktu_unggah=?, link_ig=?, link_fb=?, link_website=?, bukti_gambar=?, wilker_id=?, category_id=? WHERE id=?"
        );
        $stmt->execute([$judul, $waktu, $linkIg, $linkFb, $linkWeb, $gambar, $wilkerId, $catId, $id]);
        logActivity('edit', 'rekap_pemberitaan', $id, "Judul: $judul");

        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            jsonResponse(['success' => true, 'message' => 'Berita berhasil diperbarui.']);
        }
        $retM = (int)($_POST['return_month'] ?? 0);
        $retY = (int)($_POST['return_year']  ?? 0);
        $retUrl = ($retM && $retY)
            ? BASE_URL . "/pages/laporan_berita.php?month=$retM&year=$retY&edited_type=berita&edited_id=$id#rekap-pemberitaan"
            : BASE_URL . "/pages/laporan_berita.php?edited_type=berita&edited_id=$id#rekap-pemberitaan";
        redirectBack('Berita berhasil diperbarui.', 'success', $retUrl);
        break;

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        assertAdminCanModifyRecord($pdo, 'rekap_pemberitaan', $id);
        $targetStmt = $pdo->prepare("SELECT judul_berita FROM rekap_pemberitaan WHERE id = ?");
        $targetStmt->execute([$id]);
        $judul = $targetStmt->fetchColumn();
        if ($judul === false) jsonResponse(['error' => 'Berita tidak ditemukan.'], 404);
        $pdo->prepare("DELETE FROM rekap_pemberitaan WHERE id=?")->execute([$id]);
        logActivity('hapus', 'rekap_pemberitaan', $id, "Berita dihapus: $judul");
        jsonResponse(['success' => true, 'message' => 'Berita berhasil dihapus.']);
        break;

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}

function redirectBack(string $msg, string $type = 'success', string $url = ''): void {
    $url = $url ?: BASE_URL . '/pages/input_data.php?tab=berita';
    $separator = strpos($url, '?') === false ? '?' : '&';
    header("Location: $url{$separator}{$type}=" . urlencode($msg));
    exit;
}
