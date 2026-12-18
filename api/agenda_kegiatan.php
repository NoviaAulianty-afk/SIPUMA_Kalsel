<?php
// api/agenda_kegiatan.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireLogin();

$pdo = getDB();
ensureAgendaKegiatanTable($pdo);
ensureAgendaKegiatanCategoryColumn($pdo);

$action = $_GET['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

switch ($action) {
    case 'create':
        $nama       = trim($_POST['nama_kegiatan'] ?? '');
        $tanggal    = trim($_POST['tanggal_kegiatan'] ?? '');
        $tglSelesai = trim($_POST['tanggal_selesai'] ?? '') ?: null;
        if ($tglSelesai && $tglSelesai < $tanggal) {
            $tglSelesai = $tanggal;
        }

        $wMulai = trim($_POST['waktu_mulai'] ?? '');
        $wSelesai = trim($_POST['waktu_selesai'] ?? '');
        $waktu = null;
        if ($wMulai && $wSelesai) {
            $waktu = $wMulai . ' - ' . $wSelesai . ' WITA';
        } elseif ($wMulai) {
            $waktu = $wMulai . ' WITA';
        } elseif ($wSelesai) {
            $waktu = 's/d ' . $wSelesai . ' WITA';
        }

        $lokasi     = trim($_POST['lokasi'] ?? '');
        $kategoriKegiatanId = (int)($_POST['kategori_kegiatan_id'] ?? 0);
        $jenisKegiatanId = (int)($_POST['jenis_kegiatan_id'] ?? 0);

        $pesertaKat = $_POST['peserta_kategori'] ?? [];
        if (!is_array($pesertaKat)) $pesertaKat = [];
        $pesertaKat = array_values(array_intersect($pesertaKat, ['Internal', 'Eksternal']));
        $pesertaKet = trim($_POST['peserta_detail'] ?? '');
        $pesertaParts = [];
        if (!empty($pesertaKat)) {
            $pesertaParts[] = implode(' & ', $pesertaKat);
        }
        if ($pesertaKet !== '') {
            $pesertaParts[] = $pesertaKet;
        }
        $peserta    = !empty($pesertaParts) ? implode(' — ', $pesertaParts) : null;

        $keterangan = trim($_POST['keterangan'] ?? '') ?: null;

        $isAdminInput = isAdmin();
        $errUrl       = $isAdminInput ? (BASE_URL . '/pages/tambah_agenda_admin.php') : (BASE_URL . '/pages/agenda_kegiatan.php');

        if (!$nama || !$tanggal || !$lokasi) {
            header('Location: ' . $errUrl . '?error=' . urlencode('Nama kegiatan, tanggal kegiatan, dan lokasi wajib diisi.'));
            exit;
        }
        if (!isValidKategoriKegiatan($pdo, $kategoriKegiatanId)) {
            header('Location: ' . $errUrl . '?error=' . urlencode('Kelompok kegiatan wajib dipilih.'));
            exit;
        }
        $jenis = getJenisKegiatanName($pdo, $jenisKegiatanId, $kategoriKegiatanId);
        if ($jenis === null) {
            header('Location: ' . $errUrl . '?error=' . urlencode('Jenis kegiatan tidak sesuai dengan kelompok yang dipilih.'));
            exit;
        }

        if (empty($_FILES['dokumentasi']) || $_FILES['dokumentasi']['error'] === UPLOAD_ERR_NO_FILE) {
            header('Location: ' . $errUrl . '?error=' . urlencode('Dokumentasi kegiatan wajib diunggah.'));
            exit;
        }

        $dokumentasi = uploadImage('dokumentasi', 'agenda');
        if (!$dokumentasi) {
            header('Location: ' . $errUrl . '?error=' . urlencode('Gagal mengunggah dokumentasi. Pastikan file berupa gambar (JPG/PNG/GIF/WEBP, maks 5MB).'));
            exit;
        }

        if ($isAdminInput) {
            $stmt = $pdo->prepare(
                "INSERT INTO agenda_kegiatan
                 (nama_kegiatan, tanggal_kegiatan, tanggal_selesai, waktu, lokasi, kategori_kegiatan_id, jenis_kegiatan, peserta, dokumentasi, keterangan, status_verifikasi, verified_by, verified_at, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'disetujui', ?, NOW(), ?)"
            );
            $uid = currentUser()['id'];
            $stmt->execute([
                $nama, $tanggal, $tglSelesai, $waktu, $lokasi, $kategoriKegiatanId, $jenis, $peserta, $dokumentasi, $keterangan, $uid, $uid
            ]);
            $newId = (int)$pdo->lastInsertId();
            logActivity('tambah', 'agenda_kegiatan', $newId, "Agenda (Admin): $nama");
            header('Location: ' . BASE_URL . "/pages/laporan_kegiatan.php?edited_type=agenda&edited_id=$newId&success=" . urlencode('Laporan kegiatan berhasil ditambahkan dan terverifikasi.'));
            exit;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO agenda_kegiatan
             (nama_kegiatan, tanggal_kegiatan, tanggal_selesai, waktu, lokasi, kategori_kegiatan_id, jenis_kegiatan, peserta, dokumentasi, keterangan, status_verifikasi, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', ?)"
        );
        $stmt->execute([
            $nama, $tanggal, $tglSelesai, $waktu, $lokasi, $kategoriKegiatanId, $jenis, $peserta, $dokumentasi, $keterangan, currentUser()['id']
        ]);
        logActivity('tambah', 'agenda_kegiatan', (int)$pdo->lastInsertId(), "Agenda: $nama");

        header('Location: ' . BASE_URL . '/pages/agenda_kegiatan.php?success=' . urlencode('Laporan agenda kegiatan berhasil disimpan dan dikirim ke Admin untuk verifikasi.'));
        exit;

    case 'update':
        requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'agenda_kegiatan', $id, BASE_URL . '/pages/laporan_kegiatan.php');
        if (!$id) {
            header('Location: ' . BASE_URL . '/pages/laporan_kegiatan.php?error=' . urlencode('ID kegiatan tidak valid.'));
            exit;
        }
        $existingCategoryStmt = $pdo->prepare("SELECT kategori_kegiatan_id, jenis_kegiatan FROM agenda_kegiatan WHERE id = ?");
        $existingCategoryStmt->execute([$id]);
        $existingAgenda = $existingCategoryStmt->fetch();
        $existingCategoryId = !$existingAgenda || $existingAgenda['kategori_kegiatan_id'] === null
            ? null
            : (int)$existingAgenda['kategori_kegiatan_id'];

        $nama       = trim($_POST['nama_kegiatan'] ?? '');
        $tanggal    = trim($_POST['tanggal_kegiatan'] ?? '');
        $tglSelesai = trim($_POST['tanggal_selesai'] ?? '') ?: null;
        if ($tglSelesai && $tglSelesai < $tanggal) {
            $tglSelesai = $tanggal;
        }

        $wMulai   = trim($_POST['waktu_mulai'] ?? '');
        $wSelesai = trim($_POST['waktu_selesai'] ?? '');
        $waktu    = null;
        if ($wMulai && $wSelesai) {
            $waktu = $wMulai . ' - ' . $wSelesai . ' WITA';
        } elseif ($wMulai) {
            $waktu = $wMulai . ' WITA';
        } elseif ($wSelesai) {
            $waktu = 's/d ' . $wSelesai . ' WITA';
        }

        $lokasi    = trim($_POST['lokasi'] ?? '');
        $kategoriKegiatanId = (int)($_POST['kategori_kegiatan_id'] ?? 0);
        $jenisKegiatanId = (int)($_POST['jenis_kegiatan_id'] ?? 0);

        $pesertaKat = $_POST['peserta_kategori'] ?? [];
        if (!is_array($pesertaKat)) $pesertaKat = [];
        $pesertaKat = array_values(array_intersect($pesertaKat, ['Internal', 'Eksternal']));
        $pesertaKet = trim($_POST['peserta_detail'] ?? '');
        $pesertaParts = [];
        if (!empty($pesertaKat)) {
            $pesertaParts[] = implode(' & ', $pesertaKat);
        }
        if ($pesertaKet !== '') {
            $pesertaParts[] = $pesertaKet;
        }
        $peserta    = !empty($pesertaParts) ? implode(' — ', $pesertaParts) : null;
        $keterangan = trim($_POST['keterangan'] ?? '') ?: null;

        if (!$nama || !$tanggal || !$lokasi) {
            header('Location: ' . BASE_URL . "/pages/edit_agenda_kegiatan.php?id=$id&error=" . urlencode('Nama kegiatan, tanggal kegiatan, dan lokasi wajib diisi.'));
            exit;
        }
        if (!isValidKategoriKegiatan($pdo, $kategoriKegiatanId)) {
            header('Location: ' . BASE_URL . "/pages/edit_agenda_kegiatan.php?id=$id&error=" . urlencode('Kelompok kegiatan wajib dipilih.'));
            exit;
        }
        $existingJenis = $existingCategoryId === $kategoriKegiatanId ? $existingAgenda['jenis_kegiatan'] : null;
        $jenis = getJenisKegiatanName($pdo, $jenisKegiatanId, $kategoriKegiatanId, $existingJenis);
        if ($jenis === null) {
            header('Location: ' . BASE_URL . "/pages/edit_agenda_kegiatan.php?id=$id&error=" . urlencode('Jenis kegiatan tidak sesuai dengan kelompok yang dipilih.'));
            exit;
        }

        $dokumentasi = trim($_POST['existing_dokumentasi'] ?? '') ?: null;
        if (!empty($_FILES['dokumentasi']) && $_FILES['dokumentasi']['error'] !== UPLOAD_ERR_NO_FILE) {
            $newDoc = uploadImage('dokumentasi', 'agenda');
            if (!$newDoc) {
                header('Location: ' . BASE_URL . "/pages/edit_agenda_kegiatan.php?id=$id&error=" . urlencode('Gagal mengunggah dokumentasi baru.'));
                exit;
            }
            $dokumentasi = $newDoc;
        }

        $stmt = $pdo->prepare(
            "UPDATE agenda_kegiatan
             SET nama_kegiatan = ?, tanggal_kegiatan = ?, tanggal_selesai = ?, waktu = ?,
                 lokasi = ?, kategori_kegiatan_id = ?, jenis_kegiatan = ?, peserta = ?, dokumentasi = ?, keterangan = ?
             WHERE id = ?"
        );
        $stmt->execute([$nama, $tanggal, $tglSelesai, $waktu, $lokasi, $kategoriKegiatanId, $jenis, $peserta, $dokumentasi, $keterangan, $id]);
        logActivity('edit', 'agenda_kegiatan', $id, "Agenda diperbarui: $nama; jenis kegiatan: $jenis; tanggal: $tanggal; lokasi: $lokasi");

        $returnParams = [];
        if (($_POST['return_periode_mode'] ?? '') === 'on') {
            $returnParams = [
                'periode_mode' => 'on',
                'periode_a' => max(1, min(12, (int)($_POST['return_periode_a'] ?? 1))),
                'periode_b' => max(1, min(12, (int)($_POST['return_periode_b'] ?? 12))),
                'periode_year' => max(2020, (int)($_POST['return_year'] ?? date('Y'))),
            ];
        } else {
            $retMonth = (int)($_POST['return_month'] ?? 0);
            $retMonthEnd = (int)($_POST['return_month_end'] ?? $retMonth);
            $retYear = (int)($_POST['return_year'] ?? 0);
            if ($retMonth >= 1 && $retMonth <= 12 && $retYear >= 2020) {
                $returnParams = [
                    'month' => $retMonth,
                    'month_end' => $retMonthEnd >= $retMonth && $retMonthEnd <= 12 ? $retMonthEnd : $retMonth,
                    'year' => $retYear,
                ];
            }
        }
        $returnCategory = (string)($_POST['return_category'] ?? '');
        if ($returnCategory !== '' && ($returnCategory === 'unclassified' || ctype_digit($returnCategory))) {
            $returnParams['kategori_kegiatan_id'] = (string)$kategoriKegiatanId;
        }
        $returnParams['edited_type'] = 'agenda';
        $returnParams['edited_id'] = $id;
        $returnParams['success'] = 'Laporan kegiatan berhasil diperbarui.';
        header('Location: ' . BASE_URL . '/pages/laporan_kegiatan.php?' . http_build_query($returnParams));
        exit;

    case 'update_owner':
        if (isAdmin() || isPimpinan()) {
            header('Location: ' . BASE_URL . '/pages/dashboard.php?error=' . urlencode('Aksi tidak diizinkan.'));
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $editUrl = BASE_URL . '/pages/edit_riwayat_kegiatan.php?id=' . $id;
        $stmt = $pdo->prepare(
            "SELECT status_verifikasi, dokumentasi, kategori_kegiatan_id, jenis_kegiatan FROM agenda_kegiatan
             WHERE id = ? AND created_by = ? AND status_verifikasi IN ('menunggu', 'ditolak')
               AND deleted_by_admin = 0 AND hidden_from_verifikasi = 0
             LIMIT 1"
        );
        $stmt->execute([$id, currentUser()['id']]);
        $row = $stmt->fetch();
        if (!$row) {
            header('Location: ' . BASE_URL . '/pages/riwayat_kegiatan.php?error=' . urlencode('Agenda tidak ditemukan atau sudah tidak dapat diedit.'));
            exit;
        }

        $nama = trim($_POST['nama_kegiatan'] ?? '');
        $tanggal = trim($_POST['tanggal_kegiatan'] ?? '');
        $tglSelesai = trim($_POST['tanggal_selesai'] ?? '') ?: null;
        if ($tglSelesai && $tglSelesai < $tanggal) {
            $tglSelesai = $tanggal;
        }
        $lokasi = trim($_POST['lokasi'] ?? '');
        if (!$nama || !$tanggal || !$lokasi) {
            header('Location: ' . $editUrl . '&error=' . urlencode('Nama kegiatan, tanggal kegiatan, dan lokasi wajib diisi.'));
            exit;
        }
        $kategoriKegiatanId = (int)($_POST['kategori_kegiatan_id'] ?? 0);
        $existingCategoryId = $row['kategori_kegiatan_id'] === null ? null : (int)$row['kategori_kegiatan_id'];
        if (!isValidKategoriKegiatan($pdo, $kategoriKegiatanId)) {
            header('Location: ' . $editUrl . '&error=' . urlencode('Kelompok kegiatan wajib dipilih.'));
            exit;
        }

        $wMulai = trim($_POST['waktu_mulai'] ?? '');
        $wSelesai = trim($_POST['waktu_selesai'] ?? '');
        $waktu = null;
        if ($wMulai && $wSelesai) {
            $waktu = $wMulai . ' - ' . $wSelesai . ' WITA';
        } elseif ($wMulai) {
            $waktu = $wMulai . ' WITA';
        } elseif ($wSelesai) {
            $waktu = 's/d ' . $wSelesai . ' WITA';
        }

        $jenisKegiatanId = (int)($_POST['jenis_kegiatan_id'] ?? 0);
        $existingJenis = $existingCategoryId === $kategoriKegiatanId ? $row['jenis_kegiatan'] : null;
        $jenis = getJenisKegiatanName($pdo, $jenisKegiatanId, $kategoriKegiatanId, $existingJenis);
        if ($jenis === null) {
            header('Location: ' . $editUrl . '&error=' . urlencode('Jenis kegiatan tidak sesuai dengan kelompok yang dipilih.'));
            exit;
        }

        $pesertaKat = $_POST['peserta_kategori'] ?? [];
        if (!is_array($pesertaKat)) $pesertaKat = [];
        $pesertaKat = array_values(array_intersect($pesertaKat, ['Internal', 'Eksternal']));
        $pesertaKet = trim($_POST['peserta_detail'] ?? '');
        $pesertaParts = [];
        if (!empty($pesertaKat)) {
            $pesertaParts[] = implode(' & ', $pesertaKat);
        }
        if ($pesertaKet !== '') {
            $pesertaParts[] = $pesertaKet;
        }
        $peserta = !empty($pesertaParts) ? implode(' — ', $pesertaParts) : null;
        $keterangan = trim($_POST['keterangan'] ?? '') ?: null;

        $dokumentasi = isset($_POST['existing_dokumentasi']) ? (trim($_POST['existing_dokumentasi']) ?: null) : $row['dokumentasi'];
        if (!empty($_FILES['dokumentasi']) && $_FILES['dokumentasi']['error'] !== UPLOAD_ERR_NO_FILE) {
            $dokumentasi = uploadImage('dokumentasi', 'agenda');
            if (!$dokumentasi) {
                header('Location: ' . $editUrl . '&error=' . urlencode('Gagal mengunggah dokumentasi baru.'));
                exit;
            }
        }

        $wasRejected = ($row['status_verifikasi'] ?? '') === 'ditolak';
        $stmt = $pdo->prepare(
            "UPDATE agenda_kegiatan
             SET nama_kegiatan = ?, tanggal_kegiatan = ?, tanggal_selesai = ?, waktu = ?,
                 lokasi = ?, kategori_kegiatan_id = ?, jenis_kegiatan = ?, peserta = ?, dokumentasi = ?, keterangan = ?,
                 status_verifikasi = 'menunggu', catatan_admin = NULL, verified_by = NULL, verified_at = NULL
             WHERE id = ? AND created_by = ? AND status_verifikasi IN ('menunggu', 'ditolak')
               AND deleted_by_admin = 0 AND hidden_from_verifikasi = 0"
        );
        $stmt->execute([
            $nama, $tanggal, $tglSelesai, $waktu, $lokasi, $kategoriKegiatanId, $jenis, $peserta,
            $dokumentasi, $keterangan, $id, currentUser()['id']
        ]);
        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare(
                "SELECT 1 FROM agenda_kegiatan
                 WHERE id = ? AND created_by = ? AND status_verifikasi IN ('menunggu', 'ditolak')
                   AND deleted_by_admin = 0 AND hidden_from_verifikasi = 0
                 LIMIT 1"
            );
            $check->execute([$id, currentUser()['id']]);
            if (!$check->fetchColumn()) {
                header('Location: ' . BASE_URL . '/pages/riwayat_kegiatan.php?error=' . urlencode('Agenda sudah tidak dapat diedit.'));
                exit;
            }
        }

        $resubmitMsg = $wasRejected
            ? 'Agenda kegiatan berhasil diperbaiki dan dikirim ulang untuk verifikasi Admin.'
            : 'Agenda kegiatan berhasil diperbarui.';
        logActivity('edit', 'agenda_kegiatan', $id, ($wasRejected ? 'Kirim ulang agenda: ' : 'Agenda diperbarui: ') . "$nama; jenis kegiatan: $jenis; tanggal: $tanggal; lokasi: $lokasi");
        header('Location: ' . BASE_URL . '/pages/riwayat_kegiatan.php?success=' . urlencode($resubmitMsg));
        exit;

    case 'verify':
        requireAdmin();
        $id      = (int)($_POST['id'] ?? 0);
        assertAdminCanModifyRecord($pdo, 'agenda_kegiatan', $id, BASE_URL . '/admin/verifikasi_kegiatan.php');
        $status  = $_POST['status_verifikasi'] ?? '';
        $catatan = trim($_POST['catatan_admin'] ?? '') ?: null;

        if (!$id || !in_array($status, ['disetujui', 'ditolak'], true)) {
            header('Location: ' . BASE_URL . '/admin/verifikasi_kegiatan.php?error=' . urlencode('Data verifikasi tidak valid.'));
            exit;
        }
        if ($status === 'ditolak' && $catatan === null) {
            header('Location: ' . BASE_URL . "/admin/verifikasi_agenda_form.php?id=$id&status=ditolak&error=" . urlencode('Keterangan alasan penolakan wajib diisi agar user dapat memperbaiki datanya.'));
            exit;
        }

        $stmt = $pdo->prepare(
            "UPDATE agenda_kegiatan
             SET status_verifikasi = ?, catatan_admin = ?, verified_by = ?, verified_at = NOW()
             WHERE id = ?"
        );
        $stmt->execute([$status, $catatan, currentUser()['id'], $id]);
        logActivity('edit', 'agenda_kegiatan', $id, 'Verifikasi kegiatan: ' . $status . '; catatan: ' . ($catatan ?: 'tidak ada'));

        $msg = $status === 'disetujui'
            ? 'Kegiatan berhasil diverifikasi (Terverifikasi / Ada).'
            : 'Kegiatan ditandai ditolak / tidak valid.';
        header('Location: ' . BASE_URL . '/admin/verifikasi_kegiatan.php?success=' . urlencode($msg));
        exit;

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        if (isAdmin()) {
            assertAdminCanModifyRecord($pdo, 'agenda_kegiatan', $id);
        }

        $stmt = $pdo->prepare("SELECT nama_kegiatan, created_by, status_verifikasi, deleted_by_admin FROM agenda_kegiatan WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) jsonResponse(['error' => 'Data tidak ditemukan.'], 404);

        $user = currentUser();
        if ($user['role'] !== 'admin' && ((int)$row['created_by'] !== (int)$user['id'] || !in_array($row['status_verifikasi'], ['menunggu', 'ditolak'], true) || !empty($row['deleted_by_admin']))) {
            jsonResponse(['error' => 'Anda hanya dapat menghapus agenda milik sendiri yang masih menunggu verifikasi atau ditolak.'], 403);
        }

        if ($user['role'] === 'admin') {
            $source = $_GET['source'] ?? '';
            if ($source === 'verifikasi') {
                if ($row['status_verifikasi'] === 'menunggu') {
                    $pdo->prepare("UPDATE agenda_kegiatan SET hidden_from_verifikasi = 1, hidden_from_laporan = 1, deleted_by_admin = 1, deleted_at = NOW() WHERE id = ?")->execute([$id]);
                    logActivity('hapus', 'agenda_kegiatan', $id, "Agenda dihapus admin sebelum verifikasi: {$row['nama_kegiatan']}");
                    jsonResponse(['success' => true, 'message' => 'Agenda kegiatan dihapus dari daftar verifikasi dan laporan.']);
                } else {
                    $pdo->prepare("UPDATE agenda_kegiatan SET hidden_from_verifikasi = 1 WHERE id = ?")->execute([$id]);
                    logActivity('hapus', 'agenda_kegiatan', $id, "Agenda dihapus dari daftar verifikasi (tetap di laporan): {$row['nama_kegiatan']}");
                    jsonResponse(['success' => true, 'message' => 'Agenda kegiatan dihapus dari daftar verifikasi (tetap ada di laporan).']);
                }
            } else {
                $pdo->prepare("UPDATE agenda_kegiatan SET hidden_from_verifikasi = 1, hidden_from_laporan = 1, deleted_by_admin = 1, deleted_at = NOW() WHERE id = ?")->execute([$id]);
                logActivity('hapus', 'agenda_kegiatan', $id, "Agenda dihapus admin dari laporan: {$row['nama_kegiatan']}");
                jsonResponse(['success' => true, 'message' => 'Agenda kegiatan berhasil dihapus dari laporan.']);
            }
        }

        $pdo->prepare("DELETE FROM agenda_kegiatan WHERE id = ?")->execute([$id]);
        logActivity('hapus', 'agenda_kegiatan', $id, "Agenda dihapus oleh pemilik: {$row['nama_kegiatan']}");
        jsonResponse(['success' => true, 'message' => 'Agenda kegiatan berhasil dihapus.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
