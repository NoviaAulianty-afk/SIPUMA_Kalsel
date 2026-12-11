<?php
// api/users_api.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_deletion.php';
requireAdmin();

$action = $_GET['action'] ?? '';
$pdo    = getDB();
ensureUserPimpinanRole($pdo);
ensureUserJabatanColumn($pdo);
ensureUserProfileColumns($pdo);
ensureRoleSplitTablesSynced($pdo);
register_shutdown_function(function () use ($pdo) {
    ensureRoleSplitTablesSynced($pdo, true);
});
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

switch ($action) {
    case 'create':
        $nama     = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role         = in_array($_POST['role'] ?? '', ['admin','user','pimpinan'], true) ? $_POST['role'] : 'user';
        $isSuperAdmin = ($role === 'admin' && isSuperAdmin() && !empty($_POST['is_super_admin'])) ? 1 : 0;
        $jabSel   = trim($_POST['jabatan_select'] ?? '');
        $jabCust  = trim($_POST['jabatan_custom'] ?? '');
        $jabatan  = ($jabSel === '__custom__') ? ($jabCust ?: null) : ($jabSel ?: null);
        $instSel  = trim($_POST['instansi_select'] ?? '');
        $instCust = trim($_POST['instansi_custom'] ?? '');
        $instansi = ($instSel === '__custom__') ? ($instCust ?: null) : ($instSel ?: null);
        $email    = trim($_POST['email'] ?? '') ?: null;
        $noTelp   = trim($_POST['no_telp'] ?? '') ?: null;
        $alamat   = trim($_POST['alamat_rumah'] ?? '') ?: null;
        if (!$nama || !$username || !$password) {
            header('Location: ' . BASE_URL . '/admin/users.php?error=' . urlencode('Semua field wajib diisi.')); exit;
        }
        // Check username unique
        $check = $pdo->prepare("SELECT id FROM users WHERE username=?");
        $check->execute([$username]);
        if ($check->fetch()) { header('Location: ' . BASE_URL . '/admin/users.php?error=' . urlencode('Username sudah digunakan.')); exit; }

        $foto = null;
        if (!empty($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            $foto = uploadImage('foto_profil', 'profil');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $pwdEnc = encryptPasswordForAdmin($password);
        $pdo->prepare("INSERT INTO users (nama, username, password, password_enc, role, is_super_admin, jabatan, foto_profil, email, instansi, alamat_rumah, no_telp) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$nama, $username, $hash, $pwdEnc, $role, $isSuperAdmin, $jabatan, $foto, $email, $instansi, $alamat, $noTelp]);
        logActivity('tambah', 'users', (int)$pdo->lastInsertId(), "Nama: $nama; username: $username; role: $role");
        header('Location: ' . BASE_URL . '/admin/users.php?success=' . urlencode('Pengguna berhasil ditambahkan.')); exit;

    case 'update':
        $id       = (int)($_POST['id'] ?? 0);
        $nama     = trim($_POST['nama'] ?? '');
        $role         = in_array($_POST['role'] ?? '', ['admin','user','pimpinan'], true) ? $_POST['role'] : 'user';
        $isSuperAdmin = ($role === 'admin' && isSuperAdmin() && !empty($_POST['is_super_admin'])) ? 1 : 0;
        $jabSel   = trim($_POST['jabatan_select'] ?? '');
        $jabCust  = trim($_POST['jabatan_custom'] ?? '');
        $jabatan  = ($jabSel === '__custom__') ? ($jabCust ?: null) : ($jabSel ?: null);
        $instSel  = trim($_POST['instansi_select'] ?? '');
        $instCust = trim($_POST['instansi_custom'] ?? '');
        $instansi = ($instSel === '__custom__') ? ($instCust ?: null) : ($instSel ?: null);
        $email    = trim($_POST['email'] ?? '') ?: null;
        $noTelp   = trim($_POST['no_telp'] ?? '') ?: null;
        $alamat   = trim($_POST['alamat_rumah'] ?? '') ?: null;
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        if (!$id || !$nama) jsonResponse(['error' => 'Input tidak lengkap.'], 400);
        $stTarget = $pdo->prepare("SELECT id, username, role, is_super_admin FROM users WHERE id=? LIMIT 1");
        $stTarget->execute([$id]);
        $targetUser = $stTarget->fetch();
        if (!$targetUser) jsonResponse(['error' => 'Pengguna tidak ditemukan.'], 404);
        if ($targetUser['role'] === 'admin' && !empty($targetUser['is_super_admin']) && !isSuperAdmin()) {
            if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Location: ' . BASE_URL . '/admin/users.php?error=' . urlencode('Akun Admin Utama tidak dapat diubah oleh Admin biasa.')); exit;
            }
            jsonResponse(['error' => 'Akun Admin Utama tidak dapat diubah oleh Admin biasa.'], 403);
        }
        $isSuperAdmin = ($role === 'admin' && isSuperAdmin() && !empty($_POST['is_super_admin'])) ? 1 : 0;
        // Prevent self-demotion
        if ($id == currentUser()['id'] && $role !== 'admin') {
            jsonResponse(['error' => 'Anda tidak dapat mengubah role diri sendiri.'], 403);
        }
        if ($id == currentUser()['id'] && !empty($targetUser['is_super_admin']) && !$isSuperAdmin) {
            $cntSuper = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_super_admin=1")->fetchColumn();
            if ($cntSuper <= 1) {
                $isSuperAdmin = 1;
            }
        }
        $foto = null;
        if (!empty($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            $foto = uploadImage('foto_profil', 'profil');
        }
        $pdo->prepare("UPDATE users SET nama=?, role=?, is_super_admin=?, jabatan=?, foto_profil=COALESCE(?, foto_profil), email=?, instansi=?, alamat_rumah=?, no_telp=?, is_active=? WHERE id=?")
            ->execute([$nama, $role, $isSuperAdmin, $jabatan, $foto, $email, $instansi, $alamat, $noTelp, $isActive, $id]);
        logActivity(
            'edit',
            'users',
            $id,
            "Nama: $nama; username: {$targetUser['username']}; role: $role; status: " . ($isActive ? 'aktif' : 'nonaktif')
        );
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: ' . BASE_URL . '/admin/users.php?success=' . urlencode('Pengguna berhasil diperbarui.')); exit;
        }
        jsonResponse(['success' => true, 'message' => 'Pengguna berhasil diperbarui.']);

    case 'reset_password':
        $id      = (int)($_POST['id'] ?? 0);
        $newPwd  = $_POST['new_password'] ?? '';
        $stTarget = $pdo->prepare("SELECT nama, username, role, is_super_admin FROM users WHERE id=? LIMIT 1");
        $stTarget->execute([$id]);
        $targetUser = $stTarget->fetch();
        if ($targetUser && $targetUser['role'] === 'admin' && !empty($targetUser['is_super_admin']) && !isSuperAdmin()) {
            if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Location: ' . BASE_URL . '/admin/users.php?error=' . urlencode('Password Admin Utama tidak dapat diubah oleh Admin biasa.')); exit;
            }
            jsonResponse(['error' => 'Password Admin Utama tidak dapat diubah oleh Admin biasa.'], 403);
        }
        if (!$id || strlen($newPwd) < 6) {
            if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Location: ' . BASE_URL . '/admin/reset_password_user.php?id=' . $id . '&error=' . urlencode('Password minimal 6 karakter.')); exit;
            }
            jsonResponse(['error' => 'Password minimal 6 karakter.'], 400);
        }
        if (!$targetUser) jsonResponse(['error' => 'Pengguna tidak ditemukan.'], 404);
        $hash = password_hash($newPwd, PASSWORD_BCRYPT, ['cost' => 12]);
        $pwdEnc = encryptPasswordForAdmin($newPwd);
        $pdo->prepare("UPDATE users SET password=?, password_enc=? WHERE id=?")->execute([$hash, $pwdEnc, $id]);
        logActivity('edit', 'users', $id, 'Reset password akun: ' . $targetUser['nama'] . ' (' . $targetUser['username'] . ')');
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: ' . BASE_URL . '/admin/users.php?success=' . urlencode('Password berhasil diatur ulang.')); exit;
        }
        jsonResponse(['success' => true, 'message' => 'Password berhasil diatur ulang.']);

    case 'toggle_status':
        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        if ($id == currentUser()['id']) {
            jsonResponse(['error' => 'Anda tidak dapat menonaktifkan akun sendiri.'], 403);
        }
        $st = $pdo->prepare("SELECT is_active, nama, username, role, is_super_admin FROM users WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $target = $st->fetch();
        if (!$target) jsonResponse(['error' => 'Pengguna tidak ditemukan.'], 404);
        if ($target['role'] === 'admin' && !empty($target['is_super_admin']) && !isSuperAdmin()) {
            jsonResponse(['error' => 'Status Admin Utama tidak dapat diubah oleh Admin biasa.'], 403);
        }
        $newStatus = $target['is_active'] ? 0 : 1;
        $pdo->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([$newStatus, $id]);
        logActivity(
            'edit',
            'users',
            $id,
            ($newStatus ? 'Aktifkan' : 'Nonaktifkan') . ' akun: ' . $target['nama'] . ' (' . $target['username'] . '), role: ' . $target['role']
        );
        jsonResponse([
            'success' => true,
            'is_active' => $newStatus,
            'message' => $newStatus ? 'Akun pengguna berhasil diaktifkan.' : 'Akun pengguna berhasil dinonaktifkan.',
        ]);

    case 'delete':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['error' => 'Metode penghapusan tidak valid.'], 405);
        }
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID tidak valid.'], 400);
        if ($id == currentUser()['id']) jsonResponse(['error' => 'Anda tidak dapat menghapus akun sendiri.'], 403);
        $stDel = $pdo->prepare("SELECT nama, username, role, is_super_admin FROM users WHERE id=? LIMIT 1");
        $stDel->execute([$id]);
        $targetDel = $stDel->fetch();
        if (!$targetDel) jsonResponse(['error' => 'Pengguna tidak ditemukan.'], 404);
        if ($targetDel['role'] === 'admin' && !empty($targetDel['is_super_admin'])) {
            if (!isSuperAdmin()) {
                jsonResponse(['error' => 'Akun Admin Utama tidak dapat dihapus oleh Admin biasa.'], 403);
            }
            $superAdminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_super_admin=1")->fetchColumn();
            if ($superAdminCount <= 1) {
                jsonResponse(['error' => 'Admin Utama terakhir tidak dapat dihapus.'], 409);
            }
        }
        try {
            ensureUserDeletionSupport($pdo);
        } catch (Throwable $e) {
            error_log('Failed to prepare permanent user deletion: ' . $e->getMessage());
            jsonResponse(['error' => 'Database belum siap untuk menghapus pengguna. Hubungi administrator sistem.'], 500);
        }
        try {
            $pdo->beginTransaction();
            $deleteUser = $pdo->prepare("DELETE FROM users WHERE id=?");
            $deleteUser->execute([$id]);
            if ($deleteUser->rowCount() !== 1) {
                $pdo->rollBack();
                jsonResponse(['error' => 'Pengguna tidak ditemukan.'], 404);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Failed to permanently delete user #' . $id . ': ' . $e->getMessage());
            jsonResponse(['error' => 'Pengguna tidak dapat dihapus. Periksa relasi data akun tersebut.'], 409);
        }
        logActivity(
            'hapus',
            'users',
            $id,
            'Akun ' . $targetDel['nama'] . ' (' . $targetDel['username'] . '), role: ' . $targetDel['role'] . ', dihapus secara permanen.'
        );
        jsonResponse(['success' => true, 'message' => 'Pengguna berhasil dihapus. Data dan riwayat tetap dipertahankan.']);

    default:
        jsonResponse(['error' => 'Action tidak dikenal.'], 400);
}
