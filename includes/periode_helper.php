<?php
// includes/periode_helper.php
// Helper untuk manajemen rentang Periode A s/d Periode B (berbasis parameter URL per halaman)

function getPeriodeFilter(): array {
    $isPeriode = isset($_GET['periode_mode']) && $_GET['periode_mode'] === 'on';

    $a = isset($_GET['periode_a']) ? max(1, min(12, (int)$_GET['periode_a'])) : 1;
    $b = isset($_GET['periode_b']) ? max(1, min(12, (int)$_GET['periode_b'])) : (int)date('n');
    $y = isset($_GET['periode_year']) ? (int)$_GET['periode_year'] : (int)date('Y');

    if ($isPeriode) {
        return [
            'is_periode'  => true,
            'month_start' => min($a, $b),
            'month_end'   => max($a, $b),
            'year'        => $y,
            'periode_a'   => $a,
            'periode_b'   => $b,
        ];
    }

    return [
        'is_periode'  => false,
        'month_start' => null,
        'month_end'   => null,
        'year'        => null,
        'periode_a'   => $a,
        'periode_b'   => $b,
    ];
}

/**
 * Render dropdown Periode A, Periode B, Tahun (saat mode periode aktif)
 * dan tombol toggle Periode di samping filter.
 */
function renderPeriodeWidget(): string {
    $months = defined('MONTHS_ID') ? MONTHS_ID : [
        1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',
        5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',
        9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
    ];
    $shortMonths = [
        1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',
        5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',
        9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'
    ];
    $years     = range((int)date('Y'), 2020);
    $isPeriode = isset($_GET['periode_mode']) && $_GET['periode_mode'] === 'on';
    $pa        = isset($_GET['periode_a']) ? max(1, min(12, (int)$_GET['periode_a'])) : 1;
    $pb        = isset($_GET['periode_b']) ? max(1, min(12, (int)$_GET['periode_b'])) : (int)date('n');
    $py        = isset($_GET['periode_year']) ? (int)$_GET['periode_year'] : (int)date('Y');
    $mStart    = min($pa, $pb);
    $mEnd      = max($pa, $pb);
    $baseUrl   = strtok($_SERVER['REQUEST_URI'], '?');

    ob_start();
    if ($isPeriode):
    ?>
        <input type="hidden" name="periode_mode" value="on">
        <input type="hidden" name="periode_a" value="<?= $pa ?>">
        <input type="hidden" name="periode_b" value="<?= $pb ?>">
        <div class="col-auto">
            <label class="form-label mb-1">Periode A</label>
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary bg-white text-dark dropdown-toggle d-flex align-items-center justify-content-between" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="min-width:125px;border-color:#dee2e6;">
                    <span><?= $months[$pa] ?></span>
                </button>
                <div class="dropdown-menu p-2 shadow-sm border-0" style="min-width:230px;border-radius:10px;z-index:1055;">
                    <div class="text-muted fw-semibold mb-2 px-1" style="font-size:0.72rem;letter-spacing:.3px;">PILIH BULAN AWAL</div>
                    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:4px;">
                        <?php foreach ($shortMonths as $k => $sv): ?>
                        <a href="<?= htmlspecialchars($baseUrl) ?>?periode_mode=on&amp;periode_a=<?= $k ?>&amp;periode_b=<?= $pb ?>&amp;periode_year=<?= $py ?>"
                           class="btn btn-sm py-1 px-1 text-center <?= $k == $pa ? 'btn-primary text-white fw-semibold' : 'btn-light text-dark' ?>"
                           style="font-size:0.78rem;border-radius:6px;" title="<?= $months[$k] ?>">
                            <?= $sv ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-auto">
            <label class="form-label mb-1">Periode B</label>
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary bg-white text-dark dropdown-toggle d-flex align-items-center justify-content-between" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="min-width:125px;border-color:#dee2e6;">
                    <span><?= $months[$pb] ?></span>
                </button>
                <div class="dropdown-menu p-2 shadow-sm border-0" style="min-width:230px;border-radius:10px;z-index:1055;">
                    <div class="text-muted fw-semibold mb-2 px-1" style="font-size:0.72rem;letter-spacing:.3px;">PILIH BULAN AKHIR</div>
                    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:4px;">
                        <?php foreach ($shortMonths as $k => $sv): ?>
                        <a href="<?= htmlspecialchars($baseUrl) ?>?periode_mode=on&amp;periode_a=<?= $pa ?>&amp;periode_b=<?= $k ?>&amp;periode_year=<?= $py ?>"
                           class="btn btn-sm py-1 px-1 text-center <?= $k == $pb ? 'btn-primary text-white fw-semibold' : 'btn-light text-dark' ?>"
                           style="font-size:0.78rem;border-radius:6px;" title="<?= $months[$k] ?>">
                            <?= $sv ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-auto">
            <label class="form-label mb-1">Tahun</label>
            <select name="periode_year" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($years as $y): ?>
                <option value="<?= $y ?>" <?= $y == $py ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto align-self-end">
            <span class="filter-period">
                <?= $mStart === $mEnd ? $months[$mStart] : ($months[$mStart] . ' - ' . $months[$mEnd]) ?> <?= $py ?>
            </span>
        </div>
        <div class="col-auto align-self-end">
            <a href="<?= htmlspecialchars($baseUrl) ?>" class="btn btn-sm btn-primary" title="Klik untuk kembali ke filter Bulan & Tahun">
                <i class="bi bi-calendar3 me-1"></i>Bulan &amp; Tahun
            </a>
        </div>
    <?php else: ?>
        <div class="col-auto align-self-end">
            <a href="<?= htmlspecialchars($baseUrl) ?>?periode_mode=on&amp;periode_a=1&amp;periode_b=<?= (int)date('n') ?>&amp;periode_year=<?= (int)date('Y') ?>" class="btn btn-sm btn-outline-primary" title="Pilih rentang Periode A sampai Periode B">
                <i class="bi bi-calendar2-range me-1"></i>Periode
            </a>
        </div>
    <?php
    endif;
    return ob_get_clean();
}
