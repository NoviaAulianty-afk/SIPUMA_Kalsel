<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Monitoring Pengguna';
$pdo = getDB();
$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));
$currentYear = (int)date('Y');
if ($month < 1 || $month > 12) {
    $month = (int)date('n');
}
if ($year < 2020 || $year > $currentYear) {
    $year = $currentYear;
}

$periodStart = DateTimeImmutable::createFromFormat(
    '!Y-n-j',
    sprintf('%d-%d-1', $year, $month),
    new DateTimeZone('Asia/Makassar')
);
$periodEnd = $periodStart->modify('first day of next month');
$startUtc = $periodStart->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
$endUtc = $periodEnd->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
$years = range($currentYear, 2020);

$summaryStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            SUM(al.action = 'tambah') AS total_tambah,
            SUM(al.action = 'edit') AS total_edit,
            SUM(al.action = 'hapus') AS total_hapus,
            COUNT(DISTINCT al.user_id) AS total_pengguna
     FROM activity_log al
     INNER JOIN users u ON u.id = al.user_id
     WHERE u.role = 'user'
       AND al.action IN ('tambah', 'edit', 'hapus')
       AND al.created_at >= ? AND al.created_at < ?"
);
$summaryStmt->execute([$startUtc, $endUtc]);
$summary = $summaryStmt->fetch();

$dailyStmt = $pdo->prepare(
    "SELECT DATE(DATE_ADD(al.created_at, INTERVAL 8 HOUR)) AS tanggal,
            al.action,
            COUNT(*) AS total
     FROM activity_log al
     INNER JOIN users u ON u.id = al.user_id
     WHERE u.role = 'user'
       AND al.action IN ('tambah', 'edit', 'hapus')
       AND al.created_at >= ? AND al.created_at < ?
     GROUP BY DATE(DATE_ADD(al.created_at, INTERVAL 8 HOUR)), al.action
     ORDER BY tanggal"
);
$dailyStmt->execute([$startUtc, $endUtc]);
$dailyRows = $dailyStmt->fetchAll();

$dayCount = (int)$periodStart->format('t');
$chartLabels = [];
$chartValues = [
    'tambah' => array_fill(1, $dayCount, 0),
    'edit' => array_fill(1, $dayCount, 0),
    'hapus' => array_fill(1, $dayCount, 0),
];
for ($day = 1; $day <= $dayCount; $day++) {
    $chartLabels[] = (string)$day;
}
foreach ($dailyRows as $dailyRow) {
    $day = (int)substr($dailyRow['tanggal'], 8, 2);
    $chartValues[$dailyRow['action']][$day] = (int)$dailyRow['total'];
}
$chartData = [
    'labels' => $chartLabels,
    'tambah' => array_values($chartValues['tambah']),
    'edit' => array_values($chartValues['edit']),
    'hapus' => array_values($chartValues['hapus']),
];

$userStmt = $pdo->prepare(
    "SELECT al.user_id,
            COALESCE(u.nama, al.username) AS nama,
            al.username,
            COUNT(*) AS total,
            SUM(al.action = 'tambah') AS total_tambah,
            SUM(al.action = 'edit') AS total_edit,
            SUM(al.action = 'hapus') AS total_hapus,
            MAX(DATE_ADD(al.created_at, INTERVAL 8 HOUR)) AS aktivitas_terakhir
     FROM activity_log al
     INNER JOIN users u ON u.id = al.user_id
     WHERE u.role = 'user'
       AND al.action IN ('tambah', 'edit', 'hapus')
       AND al.created_at >= ? AND al.created_at < ?
     GROUP BY al.user_id, u.nama, al.username
     ORDER BY total DESC, nama ASC
     LIMIT 20"
);
$userStmt->execute([$startUtc, $endUtc]);
$userSummaries = $userStmt->fetchAll();

$recentStmt = $pdo->prepare(
    "SELECT al.action, al.tabel, al.record_id, al.keterangan,
            al.username, DATE_ADD(al.created_at, INTERVAL 8 HOUR) AS waktu,
            COALESCE(u.nama, al.username) AS nama
     FROM activity_log al
     INNER JOIN users u ON u.id = al.user_id
     WHERE u.role = 'user'
       AND al.action IN ('tambah', 'edit', 'hapus')
       AND al.created_at >= ? AND al.created_at < ?
     ORDER BY al.created_at DESC
     LIMIT 50"
);
$recentStmt->execute([$startUtc, $endUtc]);
$recentActivities = $recentStmt->fetchAll();

include __DIR__ . '/../includes/header.php';
$actionBadge = ['tambah' => 'success', 'edit' => 'warning text-dark', 'hapus' => 'danger'];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Monitoring Pengguna</h4>
        <div class="page-subtitle">Pantau data yang ditambahkan, diedit, dan dihapus oleh pengguna.</div>
    </div>
</div>

<div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-auto">
            <label class="form-label mb-1">Bulan</label>
            <select name="month" class="form-select form-select-sm">
                <?php foreach (MONTHS_ID as $number => $monthName): ?>
                <option value="<?= (int)$number ?>" <?= (int)$number === $month ? 'selected' : '' ?>>
                    <?= htmlspecialchars($monthName) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <label class="form-label mb-1">Tahun</label>
            <select name="year" class="form-select form-select-sm">
                <?php foreach ($years as $availableYear): ?>
                <option value="<?= $availableYear ?>" <?= $availableYear === $year ? 'selected' : '' ?>>
                    <?= $availableYear ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-sm btn-primary">
                <i class="bi bi-funnel me-1"></i>Tampilkan
            </button>
        </div>
        <div class="col-auto">
            <span class="filter-period"><?= htmlspecialchars(MONTHS_ID[$month]) ?> <?= $year ?></span>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-circle bg-primary-subtle text-primary p-3"><i class="bi bi-activity fs-5"></i></div>
            <div><div class="text-muted small">Total Aktivitas</div><div class="fs-4 fw-bold"><?= (int)$summary['total'] ?></div></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-circle bg-success-subtle text-success p-3"><i class="bi bi-plus-circle fs-5"></i></div>
            <div><div class="text-muted small">Data Ditambahkan</div><div class="fs-4 fw-bold"><?= (int)$summary['total_tambah'] ?></div></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-circle bg-warning-subtle text-warning p-3"><i class="bi bi-pencil-square fs-5"></i></div>
            <div><div class="text-muted small">Data Diedit</div><div class="fs-4 fw-bold"><?= (int)$summary['total_edit'] ?></div></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-circle bg-danger-subtle text-danger p-3"><i class="bi bi-trash fs-5"></i></div>
            <div><div class="text-muted small">Data Dihapus</div><div class="fs-4 fw-bold"><?= (int)$summary['total_hapus'] ?></div></div>
        </div></div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-graph-up text-primary"></i>
        <strong>Aktivitas Harian Pengguna</strong>
    </div>
    <div class="card-body">
        <?php if ((int)$summary['total'] > 0): ?>
        <canvas id="userActivityChart" height="90" aria-label="Grafik aktivitas harian pengguna"></canvas>
        <?php else: ?>
        <div class="text-center text-muted py-5">Belum ada aktivitas pengguna pada periode ini.</div>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-people text-primary"></i>
        <strong>Ringkasan Aktivitas per Pengguna</strong>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>No</th><th>Pengguna</th><th>Total</th><th>Ditambahkan</th><th>Diedit</th><th>Dihapus</th><th>Aktivitas Terakhir</th></tr></thead>
                <tbody>
                <?php if (!$userSummaries): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada aktivitas pengguna pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($userSummaries as $index => $userSummary): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($userSummary['nama']) ?> <small class="text-muted">(<?= htmlspecialchars($userSummary['username']) ?>)</small></td>
                        <td><?= (int)$userSummary['total'] ?></td>
                        <td><?= (int)$userSummary['total_tambah'] ?></td>
                        <td><?= (int)$userSummary['total_edit'] ?></td>
                        <td><?= (int)$userSummary['total_hapus'] ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($userSummary['aktivitas_terakhir'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-clock-history text-primary"></i>
        <strong>Rincian Aktivitas Terbaru</strong>
        <span class="badge bg-secondary ms-auto"><?= count($recentActivities) ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblMonitoringUser">
                <thead><tr><th>Pengguna</th><th>Aktivitas</th><th>Jenis Data</th><th>ID</th><th>Keterangan</th><th>Waktu</th></tr></thead>
                <tbody>
                <?php foreach ($recentActivities as $activity): ?>
                <tr>
                    <td><?= htmlspecialchars($activity['nama']) ?> <small class="text-muted">(<?= htmlspecialchars($activity['username']) ?>)</small></td>
                    <td><span class="badge bg-<?= $actionBadge[$activity['action']] ?? 'secondary' ?>"><?= ucfirst($activity['action']) ?></span></td>
                    <td><?= htmlspecialchars($activity['tabel'] ?? '-') ?></td>
                    <td><?= $activity['record_id'] !== null ? (int)$activity['record_id'] : '-' ?></td>
                    <td><?= htmlspecialchars($activity['keterangan'] ?? '-') ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($activity['waktu'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$recentActivities): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada rincian aktivitas pada periode ini.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ((int)$summary['total'] > 0): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const userActivityData = <?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
new Chart(document.getElementById('userActivityChart'), {
    type: 'line',
    data: {
        labels: userActivityData.labels,
        datasets: [
            { label: 'Ditambahkan', data: userActivityData.tambah, borderColor: '#16a34a', backgroundColor: '#16a34a', tension: 0.25 },
            { label: 'Diedit', data: userActivityData.edit, borderColor: '#f59e0b', backgroundColor: '#f59e0b', tension: 0.25 },
            { label: 'Dihapus', data: userActivityData.hapus, borderColor: '#dc2626', backgroundColor: '#dc2626', tension: 0.25 }
        ]
    },
    options: {
        responsive: true,
        interaction: { intersect: false, mode: 'index' },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
});
</script>
<?php endif; ?>

<script>
$(document).ready(function () {
    $('#tblMonitoringUser').DataTable({ order: [[5, 'desc']], pageLength: 25 });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
