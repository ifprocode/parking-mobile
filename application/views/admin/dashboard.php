<style>
    .monitoring-wrapper {
        max-width: 1320px;
        margin: 0 auto;
    }
    .live-dot {
        display: inline-block;
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background-color: #198754;
        animation: livePulse 1.5s infinite;
    }
    @keyframes livePulse {
        0% { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7); }
        70% { box-shadow: 0 0 0 8px rgba(25, 135, 84, 0); }
        100% { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0); }
    }
    .kpi-card {
        border-radius: 14px;
        transition: transform 0.15s ease;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
    }
    .hourly-chart {
        display: flex;
        align-items: flex-end;
        gap: 6px;
        height: 150px;
        padding-top: 20px;
        overflow-x: auto;
    }
    .hourly-bar-col {
        flex: 1 0 28px;
        display: flex;
        flex-direction: column;
        align-items: center;
        height: 100%;
        justify-content: flex-end;
    }
    .hourly-bar-val {
        font-size: 0.65rem;
        font-weight: 600;
        color: #495057;
        margin-bottom: 2px;
    }
    .hourly-bar {
        width: 100%;
        max-width: 26px;
        min-height: 4px;
        border-radius: 4px 4px 0 0;
        background: #0d6efd;
        transition: height 0.3s ease;
    }
    .hourly-bar.is-now {
        background: #198754;
    }
    .hourly-bar.is-zero {
        background: #e9ecef;
    }
    .hourly-bar-lbl {
        font-size: 0.65rem;
        color: #6c757d;
        margin-top: 4px;
    }
</style>

<?php
    $hourly_map = [];
    $max_hourly = 1;
    if (!empty($hourly_traffic)) {
        foreach ($hourly_traffic as $ht) {
            $h = (int) $ht->hour_in;
            $c = (int) $ht->total_in;
            $hourly_map[$h] = $c;
            if ($c > $max_hourly) {
                $max_hourly = $c;
            }
        }
    }
    $current_hour = (int) date('G');
    $total_vt_today = 0;
    if (!empty($vehicle_types_today)) {
        foreach ($vehicle_types_today as $vt) {
            $total_vt_today += (int) $vt->total_count;
        }
    }
    $today_str = date('Y-m-d');
    $week_start_str = date('Y-m-d', strtotime('-6 days'));
    $month_start_str = date('Y-m-01');
    $is_today_only = (!$show_all && $start_date === $today_str && $end_date === $today_str);
    $is_7days = (!$show_all && $start_date === $week_start_str && $end_date === $today_str);
    $is_this_month = (!$show_all && $start_date === $month_start_str && $end_date === $today_str);
?>

<div class="monitoring-wrapper px-3 px-md-4 mt-3 mb-5">
    <!-- Monitoring Header Bar -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="live-dot" id="live-indicator"></span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">LIVE MONITORING</span>
                    <span class="text-muted small" id="live-date"><?= date('d M Y') ?></span>
                    <span class="fw-bold small text-dark" id="live-clock"><?= date('H:i:s') ?></span>
                </div>
                <h4 class="fw-bold mb-0 mt-1">Dashboard Monitoring Parkir</h4>
                <small class="text-muted">
                    Login sebagai <strong><?= htmlspecialchars(isset($user_name) ? $user_name : 'Admin') ?></strong>
                    &bull; Periode: <strong class="text-primary" id="active-period-label"><?= htmlspecialchars($period_label) ?></strong>
                    &bull; Update terakhir: <span id="last-updated"><?= date('H:i:s') ?></span>
                </small>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="form-check form-switch mb-0 me-1">
                    <input class="form-check-input" type="checkbox" role="switch" id="autoRefreshSwitch" checked>
                    <label class="form-check-label small fw-semibold" for="autoRefreshSwitch">Auto 30d</label>
                </div>
                <button type="button" id="btnRefreshMonitoring" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                </button>
                <a href="<?= base_url('admin/vehicles') ?>" class="btn btn-sm btn-primary">
                    <i class="bi bi-car-front me-1"></i> List Kendaraan
                </a>
                <a href="<?= base_url('dashboard') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-grid me-1"></i> Menu Operasi
                </a>
            </div>
        </div>

        <!-- Date Filter Bar -->
        <div class="card-footer bg-light border-top py-2 px-3 px-md-4">
            <form action="<?= base_url('admin') ?>" method="GET" class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fw-bold text-muted"><i class="bi bi-calendar-range me-1"></i> Filter Tanggal:</span>
                    <input type="date" name="start_date" class="form-control form-control-sm" style="width: auto;" value="<?= htmlspecialchars($start_date) ?>">
                    <span class="small text-muted">s/d</span>
                    <input type="date" name="end_date" class="form-control form-control-sm" style="width: auto;" value="<?= htmlspecialchars($end_date) ?>">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-funnel-fill me-1"></i> Tampilkan
                    </button>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <a href="<?= base_url('admin?start_date=' . $today_str . '&end_date=' . $today_str) ?>" class="btn btn-sm <?= $is_today_only ? 'btn-dark' : 'btn-outline-secondary' ?>">Hari Ini</a>
                    <a href="<?= base_url('admin?start_date=' . $week_start_str . '&end_date=' . $today_str) ?>" class="btn btn-sm <?= $is_7days ? 'btn-dark' : 'btn-outline-secondary' ?>">7 Hari</a>
                    <a href="<?= base_url('admin?start_date=' . $month_start_str . '&end_date=' . $today_str) ?>" class="btn btn-sm <?= $is_this_month ? 'btn-dark' : 'btn-outline-secondary' ?>">Bulan Ini</a>
                    <a href="<?= base_url('admin?all=1') ?>" class="btn btn-sm <?= $show_all ? 'btn-dark' : 'btn-outline-secondary' ?>">Semua Data</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Primary Live KPI Row -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card kpi-card bg-warning text-dark border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small fw-semibold text-uppercase opacity-75">Di Dalam (Periode)</div>
                            <h2 class="fw-bold mb-0 mt-1" id="kpi-inside-period"><?= (int) $metrics['total_inside'] ?></h2>
                            <small class="opacity-75">Total aktif sekarang: <strong id="kpi-inside"><?= (int) $overall_metrics['total_inside'] ?></strong></small>
                        </div>
                        <i class="bi bi-p-circle-fill fs-2 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card kpi-card bg-primary text-white border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small text-white-50 text-uppercase fw-semibold">Kendaraan Masuk</div>
                            <h2 class="fw-bold mb-0 mt-1" id="kpi-in-today"><?= (int) $metrics['total_in'] ?></h2>
                            <small class="text-white-50">Batal: <span id="kpi-cancelled-today"><?= isset($metrics['total_cancelled']) ? (int) $metrics['total_cancelled'] : 0 ?></span></small>
                        </div>
                        <i class="bi bi-box-arrow-in-right fs-2 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card kpi-card bg-success text-white border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small text-white-50 text-uppercase fw-semibold">Kendaraan Keluar</div>
                            <h2 class="fw-bold mb-0 mt-1" id="kpi-out-today"><?= (int) $metrics['total_out'] ?></h2>
                            <small class="text-white-50">Total keluar: <span id="kpi-out-overall"><?= (int) $overall_metrics['total_out'] ?></span></small>
                        </div>
                        <i class="bi bi-box-arrow-right fs-2 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card kpi-card bg-dark text-white border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small text-white-50 text-uppercase fw-semibold">Pendapatan (Periode)</div>
                            <h4 class="fw-bold mb-0 mt-1 text-info" id="kpi-income-today">Rp <?= number_format($metrics['total_income'], 0, ',', '.') ?></h4>
                            <small class="text-white-50">Total: <span id="kpi-income-overall">Rp <?= number_format($overall_metrics['total_income'], 0, ',', '.') ?></span></small>
                        </div>
                        <i class="bi bi-wallet2 fs-2 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Middle Row: Hourly Traffic + Vehicle Type Breakdown -->
    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
                    <span class="fw-bold small"><i class="bi bi-bar-chart-fill text-primary me-1"></i> Trafik Kendaraan Masuk per Jam</span>
                    <small class="text-muted"><?= htmlspecialchars($period_label) ?></small>
                </div>
                <div class="card-body px-3 py-2">
                    <div class="hourly-chart" id="hourly-chart">
                        <?php for ($h = 0; $h < 24; $h++): ?>
                            <?php
                                $count = isset($hourly_map[$h]) ? $hourly_map[$h] : 0;
                                $pct = $count > 0 ? max(8, round(($count / $max_hourly) * 100)) : 3;
                                $bar_class = $count === 0 ? 'is-zero' : ($is_today_only && $h === $current_hour ? 'is-now' : '');
                            ?>
                            <div class="hourly-bar-col" title="Jam <?= sprintf('%02d:00', $h) ?>: <?= $count ?> kendaraan">
                                <span class="hourly-bar-val"><?= $count > 0 ? $count : '' ?></span>
                                <div class="hourly-bar <?= $bar_class ?>" style="height: <?= $pct ?>%;"></div>
                                <span class="hourly-bar-lbl"><?= sprintf('%02d', $h) ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
                    <span class="fw-bold small"><i class="bi bi-pie-chart-fill text-info me-1"></i> Jenis Kendaraan</span>
                    <span class="badge bg-light text-dark border" id="vt-total-today"><?= $total_vt_today ?> unit</span>
                </div>
                <div class="card-body px-3 py-2" id="vehicle-types-today-container">
                    <?php if (empty($vehicle_types_today)): ?>
                        <div class="text-muted text-center small py-4">Belum ada transaksi pada periode ini</div>
                    <?php else: ?>
                        <?php foreach ($vehicle_types_today as $vt): ?>
                            <?php $vt_pct = $total_vt_today > 0 ? round(($vt->total_count / $total_vt_today) * 100) : 0; ?>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-semibold"><?= htmlspecialchars($vt->vehicle_type) ?></span>
                                    <span><strong><?= (int) $vt->total_count ?></strong> <span class="text-muted">(<?= $vt_pct ?>%)</span></span>
                                </div>
                                <div class="progress" style="height: 7px;">
                                    <div class="progress-bar bg-primary" style="width: <?= $vt_pct ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <hr class="my-2">
                    <div class="d-flex justify-content-between small text-muted">
                        <span>Total Transaksi (<?= htmlspecialchars($period_label) ?>)</span>
                        <strong class="text-dark" id="kpi-in-period-total"><?= number_format($metrics['total_in'], 0, ',', '.') ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Operator / Gate Monitoring + Overall Breakdown -->
    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
                    <span class="fw-bold small"><i class="bi bi-people-fill text-success me-1"></i> Monitoring Operator / Gate</span>
                    <small class="text-muted"><?= htmlspecialchars($period_label) ?></small>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Operator</th>
                                <th>Gate</th>
                                <th class="text-center">Transaksi</th>
                                <th class="text-end pe-3">Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody id="operator-today-tbody">
                            <?php if (empty($income_per_user_today)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada transaksi pada periode ini</td></tr>
                            <?php else: ?>
                                <?php foreach ($income_per_user_today as $iu): ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold"><i class="bi bi-person-circle text-muted me-1"></i><?= htmlspecialchars($iu->name ?: 'Sistem') ?></td>
                                        <td><span class="badge bg-light text-dark border">Gate <?= htmlspecialchars($iu->gate ?: '-') ?></span></td>
                                        <td class="text-center"><span class="badge bg-primary rounded-pill"><?= (int) $iu->total_trx ?></span></td>
                                        <td class="text-end pe-3 fw-bold text-success">Rp <?= number_format($iu->total_income ?: 0, 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
                    <span class="fw-bold small"><i class="bi bi-cash-stack text-primary me-1"></i> Akumulasi per Operator</span>
                    <small class="text-muted"><?= htmlspecialchars($period_label) ?></small>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Operator</th>
                                <th>Gate</th>
                                <th class="text-end pe-3">Total Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody id="operator-overall-tbody">
                            <?php if (empty($income_per_user)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada data pada periode ini</td></tr>
                            <?php else: ?>
                                <?php foreach ($income_per_user as $iu): ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold"><i class="bi bi-person-circle text-muted me-1"></i><?= htmlspecialchars($iu->name) ?></td>
                                        <td><span class="badge bg-light text-dark border">Gate <?= htmlspecialchars($iu->gate ?: '-') ?></span></td>
                                        <td class="text-end pe-3 fw-bold text-success">Rp <?= number_format($iu->total_income ?: 0, 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- All Filtered Transactions Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold small"><i class="bi bi-activity text-danger me-1"></i> Data Transaksi Kendaraan</span>
                <span class="badge bg-primary rounded-pill" id="recent-count-badge"><?= count($recent_transactions) ?> data</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <input type="text" id="quickTableSearch" class="form-control form-control-sm" style="width: 190px;" placeholder="Cari plat / resi / operator...">
                <a href="<?= base_url('admin/vehicles') ?>" class="btn btn-sm btn-outline-primary py-1 px-2" style="font-size: 0.78rem;">Kelola Kendaraan</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Foto</th>
                        <th>Resi / Plat</th>
                        <th>Jenis</th>
                        <th>Operator / Gate</th>
                        <th>Masuk</th>
                        <th>Keluar</th>
                        <th class="text-end">Tarif</th>
                        <th class="text-center pe-3">Status</th>
                    </tr>
                </thead>
                <tbody id="recent-transactions-tbody">
                    <?php if (empty($recent_transactions)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_transactions as $t): ?>
                            <?php $has_photo = !empty($t->photo_in) && file_exists(FCPATH . 'foto/' . $t->photo_in); ?>
                            <tr>
                                <td class="ps-3">
                                    <?php if ($has_photo): ?>
                                        <img src="<?= base_url('foto/' . $t->photo_in) ?>" alt="Foto" loading="lazy"
                                             class="rounded border" style="width: 44px; height: 34px; object-fit: cover; cursor: pointer;"
                                             data-bs-toggle="modal" data-bs-target="#monitoringPhotoModal"
                                             onclick="document.getElementById('monitoringModalImage').src='<?= base_url('foto/' . $t->photo_in) ?>'">
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No Photo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary"><?= htmlspecialchars($t->plate_number) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($t->receipt_number) ?></small>
                                </td>
                                <td><span class="badge bg-info text-dark"><?= htmlspecialchars($t->vehicle_type ?: '-') ?></span></td>
                                <td>
                                    <div><?= htmlspecialchars($t->operator_name ?: 'Sistem') ?></div>
                                    <small class="text-muted">Gate <?= htmlspecialchars($t->operator_gate ?: '-') ?></small>
                                </td>
                                <td>
                                    <span class="fw-semibold"><?= date('H:i:s', strtotime($t->time_in)) ?></span><br>
                                    <small class="text-muted"><?= date('d M Y', strtotime($t->time_in)) ?></small>
                                </td>
                                <td>
                                    <?php if ($t->time_out): ?>
                                        <span class="fw-semibold"><?= date('H:i:s', strtotime($t->time_out)) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold">Rp <?= number_format($t->total_fare ?: 0, 0, ',', '.') ?></td>
                                <td class="text-center pe-3">
                                    <?php if (isset($t->status) && $t->status === 'cancelled'): ?>
                                        <span class="badge bg-secondary">Batal</span>
                                    <?php elseif ($t->time_out): ?>
                                        <span class="badge bg-success">Keluar</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Di Dalam</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Photo Preview Modal -->
<div class="modal fade" id="monitoringPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">Foto Kendaraan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-0">
                <img id="monitoringModalImage" src="" alt="Foto Kendaraan" class="img-fluid w-100">
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const liveClock = document.getElementById('live-clock');
    const lastUpdated = document.getElementById('last-updated');
    const autoRefreshSwitch = document.getElementById('autoRefreshSwitch');
    const btnRefresh = document.getElementById('btnRefreshMonitoring');
    const liveIndicator = document.getElementById('live-indicator');
    const quickTableSearch = document.getElementById('quickTableSearch');
    const monitoringFilterQuery = <?= json_encode($show_all ? 'all=1' : ('start_date=' . rawurlencode($start_date) . '&end_date=' . rawurlencode($end_date))) ?>;
    const isTodayOnly = <?= $is_today_only ? 'true' : 'false' ?>;

    function applyQuickSearch() {
        if (!quickTableSearch) return;
        const keyword = quickTableSearch.value.trim().toLowerCase();
        const rows = document.querySelectorAll('#recent-transactions-tbody tr');
        rows.forEach(function(row) {
            if (row.children.length < 2) return;
            const text = row.textContent.toLowerCase();
            row.style.display = (!keyword || text.indexOf(keyword) !== -1) ? '' : 'none';
        });
    }
    if (quickTableSearch) {
        quickTableSearch.addEventListener('input', applyQuickSearch);
    }

    function pad2(n) { return String(n).padStart(2, '0'); }
    function formatRp(num) {
        return 'Rp ' + Math.round(Number(num) || 0).toLocaleString('id-ID');
    }
    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Live clock every second
    setInterval(function() {
        const now = new Date();
        if (liveClock) {
            liveClock.textContent = pad2(now.getHours()) + ':' + pad2(now.getMinutes()) + ':' + pad2(now.getSeconds());
        }
    }, 1000);

    function renderMonitoringData(data) {
        if (!data || !data.metrics || !data.overall_metrics) return;

        document.getElementById('kpi-inside-period').textContent = data.metrics.total_inside || 0;
        document.getElementById('kpi-inside').textContent = data.overall_metrics.total_inside || 0;
        document.getElementById('kpi-in-today').textContent = data.metrics.total_in || 0;
        document.getElementById('kpi-cancelled-today').textContent = data.metrics.total_cancelled || 0;
        document.getElementById('kpi-out-today').textContent = data.metrics.total_out || 0;
        document.getElementById('kpi-out-overall').textContent = data.overall_metrics.total_out || 0;
        document.getElementById('kpi-income-today').textContent = formatRp(data.metrics.total_income);
        document.getElementById('kpi-income-overall').textContent = formatRp(data.overall_metrics.total_income);

        if (data.server_time && lastUpdated) {
            lastUpdated.textContent = data.server_time;
        }

        // Update Hourly Chart
        const hourlyMap = {};
        let maxHourly = 1;
        (data.hourly_traffic || []).forEach(function(item) {
            const h = parseInt(item.hour_in, 10);
            const c = parseInt(item.total_in, 10);
            hourlyMap[h] = c;
            if (c > maxHourly) maxHourly = c;
        });
        const nowHour = new Date().getHours();
        let chartHtml = '';
        for (let h = 0; h < 24; h++) {
            const c = hourlyMap[h] || 0;
            const pct = c > 0 ? Math.max(8, Math.round((c / maxHourly) * 100)) : 3;
            const cls = c === 0 ? 'is-zero' : (isTodayOnly && h === nowHour ? 'is-now' : '');
            chartHtml += '<div class="hourly-bar-col" title="Jam ' + pad2(h) + ':00: ' + c + ' kendaraan">'
                + '<span class="hourly-bar-val">' + (c > 0 ? c : '') + '</span>'
                + '<div class="hourly-bar ' + cls + '" style="height: ' + pct + '%;"></div>'
                + '<span class="hourly-bar-lbl">' + pad2(h) + '</span>'
                + '</div>';
        }
        document.getElementById('hourly-chart').innerHTML = chartHtml;

        // Update Vehicle Types Today
        const vtList = data.vehicle_types_today || [];
        let totalVt = 0;
        vtList.forEach(function(v) { totalVt += parseInt(v.total_count, 10) || 0; });
        document.getElementById('vt-total-today').textContent = totalVt + ' unit';

        let vtHtml = '';
        if (vtList.length === 0) {
            vtHtml = '<div class="text-muted text-center small py-4">Belum ada transaksi pada periode ini</div>';
        } else {
            vtList.forEach(function(v) {
                const cnt = parseInt(v.total_count, 10) || 0;
                const pct = totalVt > 0 ? Math.round((cnt / totalVt) * 100) : 0;
                vtHtml += '<div class="mb-2">'
                    + '<div class="d-flex justify-content-between small mb-1">'
                    + '<span class="fw-semibold">' + escapeHtml(v.vehicle_type) + '</span>'
                    + '<span><strong>' + cnt + '</strong> <span class="text-muted">(' + pct + '%)</span></span>'
                    + '</div>'
                    + '<div class="progress" style="height: 7px;"><div class="progress-bar bg-primary" style="width: ' + pct + '%;"></div></div>'
                    + '</div>';
            });
        }
        vtHtml += '<hr class="my-2"><div class="d-flex justify-content-between small text-muted">'
            + '<span>Total Transaksi (' + escapeHtml(data.period_label || '') + ')</span>'
            + '<strong class="text-dark" id="kpi-in-period-total">' + (Number(data.metrics.total_in) || 0).toLocaleString('id-ID') + '</strong>'
            + '</div>';
        document.getElementById('vehicle-types-today-container').innerHTML = vtHtml;

        // Update Operator Today
        const opToday = data.income_per_user_today || [];
        let opTodayHtml = '';
        if (opToday.length === 0) {
            opTodayHtml = '<tr><td colspan="4" class="text-center text-muted py-3">Belum ada transaksi pada periode ini</td></tr>';
        } else {
            opToday.forEach(function(iu) {
                opTodayHtml += '<tr>'
                    + '<td class="ps-3 fw-semibold"><i class="bi bi-person-circle text-muted me-1"></i>' + escapeHtml(iu.name || 'Sistem') + '</td>'
                    + '<td><span class="badge bg-light text-dark border">Gate ' + escapeHtml(iu.gate || '-') + '</span></td>'
                    + '<td class="text-center"><span class="badge bg-primary rounded-pill">' + (parseInt(iu.total_trx, 10) || 0) + '</span></td>'
                    + '<td class="text-end pe-3 fw-bold text-success">' + formatRp(iu.total_income) + '</td>'
                    + '</tr>';
            });
        }
        document.getElementById('operator-today-tbody').innerHTML = opTodayHtml;

        // Update Operator Accumulation (Filtered)
        const opAll = data.income_per_user || [];
        let opAllHtml = '';
        if (opAll.length === 0) {
            opAllHtml = '<tr><td colspan="3" class="text-center text-muted py-3">Belum ada data pada periode ini</td></tr>';
        } else {
            opAll.forEach(function(iu) {
                opAllHtml += '<tr>'
                    + '<td class="ps-3 fw-semibold"><i class="bi bi-person-circle text-muted me-1"></i>' + escapeHtml(iu.name) + '</td>'
                    + '<td><span class="badge bg-light text-dark border">Gate ' + escapeHtml(iu.gate || '-') + '</span></td>'
                    + '<td class="text-end pe-3 fw-bold text-success">' + formatRp(iu.total_income) + '</td>'
                    + '</tr>';
            });
        }
        document.getElementById('operator-overall-tbody').innerHTML = opAllHtml;

        // Update Recent Transactions
        const recent = data.recent_transactions || [];
        const countBadge = document.getElementById('recent-count-badge');
        if (countBadge) {
            countBadge.textContent = recent.length + ' data';
        }
        let recentHtml = '';
        if (recent.length === 0) {
            recentHtml = '<tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>';
        } else {
            recent.forEach(function(t) {
                const photoCell = t.photo_url
                    ? '<img src="' + escapeHtml(t.photo_url) + '" alt="Foto" loading="lazy" class="rounded border" style="width: 44px; height: 34px; object-fit: cover; cursor: pointer;" data-bs-toggle="modal" data-bs-target="#monitoringPhotoModal" onclick="document.getElementById(\'monitoringModalImage\').src=this.src">'
                    : '<span class="badge bg-secondary">No Photo</span>';

                let statusBadge = '<span class="badge bg-warning text-dark">Di Dalam</span>';
                if (t.status === 'cancelled') {
                    statusBadge = '<span class="badge bg-secondary">Batal</span>';
                } else if (t.time_out) {
                    statusBadge = '<span class="badge bg-success">Keluar</span>';
                }

                recentHtml += '<tr>'
                    + '<td class="ps-3">' + photoCell + '</td>'
                    + '<td><div class="fw-bold text-primary">' + escapeHtml(t.plate_number) + '</div><small class="text-muted">' + escapeHtml(t.receipt_number) + '</small></td>'
                    + '<td><span class="badge bg-info text-dark">' + escapeHtml(t.vehicle_type) + '</span></td>'
                    + '<td><div>' + escapeHtml(t.operator_name) + '</div><small class="text-muted">Gate ' + escapeHtml(t.operator_gate) + '</small></td>'
                    + '<td><span class="fw-semibold">' + escapeHtml(t.time_in) + '</span><br><small class="text-muted">' + escapeHtml(t.date_in) + '</small></td>'
                    + '<td>' + (t.time_out ? '<span class="fw-semibold">' + escapeHtml(t.time_out) + '</span>' : '<span class="text-muted">-</span>') + '</td>'
                    + '<td class="text-end fw-bold">' + formatRp(t.total_fare) + '</td>'
                    + '<td class="text-center pe-3">' + statusBadge + '</td>'
                    + '</tr>';
            });
        }
        document.getElementById('recent-transactions-tbody').innerHTML = recentHtml;
        applyQuickSearch();
    }

    let isFetching = false;
    function fetchMonitoringData() {
        if (isFetching) return;
        isFetching = true;
        btnRefresh.disabled = true;

        fetch('<?= base_url('admin/monitoring_data') ?>?' + monitoringFilterQuery, { cache: 'no-store' })
            .then(function(res) { return res.json(); })
            .then(function(data) { renderMonitoringData(data); })
            .catch(function(err) { console.error('Monitoring refresh error:', err); })
            .finally(function() {
                isFetching = false;
                btnRefresh.disabled = false;
            });
    }

    btnRefresh.addEventListener('click', fetchMonitoringData);

    let refreshTimer = setInterval(function() {
        if (autoRefreshSwitch.checked && !document.hidden) {
            fetchMonitoringData();
        }
    }, 30000);

    autoRefreshSwitch.addEventListener('change', function() {
        if (liveIndicator) {
            liveIndicator.style.backgroundColor = this.checked ? '#198754' : '#6c757d';
            liveIndicator.style.animation = this.checked ? 'livePulse 1.5s infinite' : 'none';
        }
    });
});
</script>
