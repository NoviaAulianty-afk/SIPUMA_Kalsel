<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Kontak Media';
$pdo = getDB();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS kontak_media (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(150) NOT NULL,
        asal_media VARCHAR(150) NOT NULL,
        no_telp VARCHAR(30) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$errorMessage = '';
$formValues = ['nama' => '', 'asal_media' => '', 'no_telp' => ''];
$editingId = (int)($_GET['edit'] ?? 0);
$showForm = isset($_GET['action']) && $_GET['action'] === 'create' || $editingId > 0;

if ($editingId > 0) {
    $stmt = $pdo->prepare("SELECT id, nama, asal_media, no_telp FROM kontak_media WHERE id = ?");
    $stmt->execute([$editingId]);
    $contact = $stmt->fetch();
    if (!$contact) {
        header('Location: ' . BASE_URL . '/admin/kontak_media.php?error=' . urlencode('Kontak media tidak ditemukan.'));
        exit;
    }
    $formValues = $contact;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = isset($_POST['action']) ? $_POST['action'] : ($_GET['action'] ?? '');
    $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') || (($_POST['_method'] ?? '') === 'DELETE');

    if ($action === 'delete') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            if ($isAjax) {
                jsonResponse(['error' => 'Kontak media tidak valid.'], 400);
            }
            $errorMessage = 'Kontak media tidak valid.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM kontak_media WHERE id = ?");
            $stmt->execute([$id]);
            if ($isAjax) {
                jsonResponse(['success' => true, 'message' => 'Kontak media berhasil dihapus.']);
            }
            header('Location: ' . BASE_URL . '/admin/kontak_media.php?success=' . urlencode('Kontak media berhasil dihapus.'));
            exit;
        }
    } elseif ($action === 'create' || $action === 'update') {
        $editingId = $action === 'update' ? (int)($_POST['id'] ?? 0) : 0;
        $showForm = true;
        $formValues = [
            'nama' => trim($_POST['nama'] ?? ''),
            'asal_media' => trim($_POST['asal_media'] ?? ''),
            'no_telp' => trim($_POST['no_telp'] ?? ''),
        ];

        $phoneDigits = preg_replace('/\D+/', '', $formValues['no_telp']);
        if ($action === 'update' && $editingId < 1) {
            $errorMessage = 'Kontak media tidak valid.';
        } elseif ($formValues['nama'] === '' || $formValues['asal_media'] === '' || $formValues['no_telp'] === '') {
            $errorMessage = 'Nama, asal media, dan nomor telepon wajib diisi.';
        } elseif (strlen($phoneDigits) < 8 || strlen($phoneDigits) > 15) {
            $errorMessage = 'Nomor telepon harus berisi 8 sampai 15 digit.';
        } else {
            if ($action === 'create') {
                $stmt = $pdo->prepare("INSERT INTO kontak_media (nama, asal_media, no_telp) VALUES (?, ?, ?)");
                $stmt->execute([$formValues['nama'], $formValues['asal_media'], $formValues['no_telp']]);
                $message = 'Kontak media berhasil ditambahkan.';
            } else {
                $stmt = $pdo->prepare("UPDATE kontak_media SET nama = ?, asal_media = ?, no_telp = ? WHERE id = ?");
                $stmt->execute([$formValues['nama'], $formValues['asal_media'], $formValues['no_telp'], $editingId]);
                $message = 'Kontak media berhasil diperbarui.';
            }
            header('Location: ' . BASE_URL . '/admin/kontak_media.php?success=' . urlencode($message));
            exit;
        }
    } else {
        $errorMessage = 'Aksi tidak dikenali.';
    }
}

$contacts = $pdo->query("SELECT id, nama, asal_media, no_telp FROM kontak_media ORDER BY nama ASC, id ASC")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Kontak Media</h4>
        <div class="page-subtitle">Kelola kontak media dan hubungi langsung melalui WhatsApp</div>
    </div>
    <?php if (!$showForm): ?>
    <a href="<?= BASE_URL ?>/admin/kontak_media.php?action=create" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Tambah Kontak
    </a>
    <?php endif; ?>
</div>

<?php if (!empty($_GET['success'])): ?>
<div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
<?php endif; ?>
<?php if (!empty($_GET['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>
<?php if ($errorMessage !== ''): ?>
<div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php endif; ?>

<?php if ($showForm): ?>
<div class="card card-accent-sky mb-4">
    <div class="card-header">
        <i class="bi bi-person-rolodex icon-sky me-2"></i>
        <strong><?= $editingId > 0 ? 'Edit Kontak Media' : 'Tambah Kontak Media' ?></strong>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/admin/kontak_media.php">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="<?= $editingId > 0 ? 'update' : 'create' ?>">
            <?php if ($editingId > 0): ?>
            <input type="hidden" name="id" value="<?= $editingId ?>">
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="nama" class="form-label">Nama <span class="text-danger">*</span></label>
                    <input type="text" id="nama" name="nama" class="form-control" maxlength="150" required value="<?= htmlspecialchars($formValues['nama']) ?>">
                </div>
                <div class="col-md-4">
                    <label for="asal_media" class="form-label">Asal Media <span class="text-danger">*</span></label>
                    <input type="text" id="asal_media" name="asal_media" class="form-control" maxlength="150" required value="<?= htmlspecialchars($formValues['asal_media']) ?>" placeholder="Contoh: Media cetak / nama media">
                </div>
                <div class="col-md-4">
                    <label for="no_telp" class="form-label">No. Telepon <span class="text-danger">*</span></label>
                    <input type="tel" id="no_telp" name="no_telp" class="form-control" maxlength="30" required value="<?= htmlspecialchars($formValues['no_telp']) ?>" placeholder="Contoh: 081234567890">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                    <a href="<?= BASE_URL ?>/admin/kontak_media.php" class="btn btn-secondary">Batal</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php else: ?>
<div class="card card-accent-sky">
    <div class="card-header">
        <i class="bi bi-person-rolodex icon-sky me-2"></i>
        <strong>Daftar Kontak Media</strong>
        <span class="badge bg-primary ms-1"><?= count($contacts) ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:60px">No</th>
                        <th>Nama</th>
                        <th>Asal Media</th>
                        <th class="text-center">No. Telp</th>
                        <th class="text-center">WhatsApp</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($contacts)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada kontak media.</td></tr>
                <?php else: ?>
                    <?php foreach ($contacts as $index => $contact):
                        $waNumber = preg_replace('/\D+/', '', $contact['no_telp']);
                        if (strpos($waNumber, '0') === 0) {
                            $waNumber = '62' . substr($waNumber, 1);
                        }
                    ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($contact['nama']) ?></td>
                        <td><?= htmlspecialchars($contact['asal_media']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($contact['no_telp']) ?></td>
                        <td class="text-center">
                            <a href="https://wa.me/<?= htmlspecialchars($waNumber) ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-success" aria-label="Hubungi <?= htmlspecialchars($contact['nama']) ?> melalui WhatsApp" title="Hubungi melalui WhatsApp">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        </td>
                        <td class="text-center text-nowrap">
                            <a href="<?= BASE_URL ?>/admin/kontak_media.php?edit=<?= (int)$contact['id'] ?>" class="btn btn-sm btn-warning btn-action me-1" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-danger btn-action btn-delete"
                                data-url="<?= BASE_URL ?>/admin/kontak_media.php?action=delete&amp;id=<?= (int)$contact['id'] ?>"
                                data-label="<?= htmlspecialchars($contact['nama'] . ' - ' . $contact['asal_media'], ENT_QUOTES) ?>"
                                title="Hapus">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
