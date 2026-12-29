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
</style>

<?php
    $today_str = date('Y-m-d');
    $week_start_str = date('Y-m-d', strtotime('-6 days'));
    $month_start_str = date('Y-m-01');
    $is_today_only = ($start_date === $today_str && $end_date === $today_str);
    $is_7days = ($start_date === $week_start_str && $end_date === $today_str);
    $is_this_month = ($start_date === $month_start_str && $end_date === $today_str);
    $is_all_dates = ($start_date === '' && $end_date === '');
    $has_filter = (!empty($search) || !empty($start_date) || !empty($end_date) || !empty($status) || !empty($operator_id));
?>

<div class="monitoring-wrapper px-3 px-md-4 mt-3 mb-5">
    <!-- Dashboard Monitoring Header -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="live-dot"></span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">MONITORING KENDARAAN</span>
                    <span class="text-muted small"><?= date('d M Y') ?></span>
                    <span class="fw-bold small text-dark" id="vehicles-live-clock"><?= date('H:i:s') ?></span>
                </div>
                <h4 class="fw-bold mb-0 mt-1">Dashboard Monitoring Kendaraan</h4>
                <small class="text-muted">
                    Login sebagai <strong><?= htmlspecialchars(isset($user_name) ? $user_name : 'Admin') ?></strong>
                    &bull; Menampilkan <strong><?= count($transactions) ?></strong> data transaksi
                </small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= base_url('admin') ?>" class="btn btn-sm btn-primary">
                    <i class="bi bi-speedometer2 me-1"></i> Dashboard Utama
                </a>
                <a href="<?= base_url('dashboard') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-grid me-1"></i> Menu Operasi
                </a>
            </div>
        </div>
    </div>

    <?php if($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= $this->session->flashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $this->session->flashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Summary KPI Row -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card kpi-card bg-warning text-dark border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small fw-semibold text-uppercase opacity-75">Sedang di Dalam</div>
                            <h2 class="fw-bold mb-0 mt-1"><?= (int) $summary['total_inside'] ?></h2>
                            <small class="opacity-75">Sesuai filter aktif</small>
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
                            <div class="small text-white-50 text-uppercase fw-semibold">Total Masuk</div>
                            <h2 class="fw-bold mb-0 mt-1"><?= (int) $summary['total_in'] ?></h2>
                            <small class="text-white-50">Batal: <?= (int) $summary['total_cancelled'] ?></small>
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
                            <div class="small text-white-50 text-uppercase fw-semibold">Sudah Keluar</div>
                            <h2 class="fw-bold mb-0 mt-1"><?= (int) $summary['total_out'] ?></h2>
                            <small class="text-white-50">Selesai parkir</small>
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
                            <div class="small text-white-50 text-uppercase fw-semibold">Total Pendapatan</div>
                            <h4 class="fw-bold mb-0 mt-1 text-info">Rp <?= number_format($summary['total_income'], 0, ',', '.') ?></h4>
                            <small class="text-white-50">Non-batal</small>
                        </div>
                        <i class="bi bi-wallet2 fs-2 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body p-3">
            <form action="<?= base_url('admin/vehicles') ?>" method="GET" class="row g-2 align-items-center">
                <div class="col-6 col-md-auto">
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($start_date) ?>" title="Tanggal Mulai">
                </div>
                <div class="col-auto d-none d-md-block text-muted small">s/d</div>
                <div class="col-6 col-md-auto">
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($end_date) ?>" title="Tanggal Akhir">
                </div>
                <div class="col-12 col-md">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari Nomor Tiket / Plat Nomor..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-6 col-md-auto">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="belum_keluar" <?= ($status === 'belum_keluar') ? 'selected' : '' ?>>Di Dalam</option>
                        <option value="keluar" <?= ($status === 'keluar') ? 'selected' : '' ?>>Sudah Keluar</option>
                        <option value="batal" <?= ($status === 'batal') ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-6 col-md-auto">
                    <select name="operator_id" class="form-select form-select-sm">
                        <option value="">Semua Operator</option>
                        <?php if(!empty($users)): ?>
                            <?php foreach($users as $u): ?>
                                <?php $u_inactive = isset($u->is_active) && (int)$u->is_active === 0; ?>
                                <option value="<?= (int) $u->id ?>" <?= ($operator_id == $u->id) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($u->name) ?><?= $u_inactive ? ' (Nonaktif)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i> Cari</button>
                    <?php if($has_filter): ?>
                        <a href="<?= base_url('admin/vehicles') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Quick Date Presets -->
            <div class="d-flex flex-wrap align-items-center gap-1 mt-2 pt-2 border-top">
                <span class="small text-muted me-1"><i class="bi bi-calendar-event me-1"></i> Cepat:</span>
                <a href="<?= base_url('admin/vehicles?start_date=' . $today_str . '&end_date=' . $today_str) ?>" class="btn btn-sm py-0 px-2 <?= $is_today_only ? 'btn-dark' : 'btn-outline-secondary' ?>" style="font-size: 0.78rem;">Hari Ini</a>
                <a href="<?= base_url('admin/vehicles?start_date=' . $week_start_str . '&end_date=' . $today_str) ?>" class="btn btn-sm py-0 px-2 <?= $is_7days ? 'btn-dark' : 'btn-outline-secondary' ?>" style="font-size: 0.78rem;">7 Hari</a>
                <a href="<?= base_url('admin/vehicles?start_date=' . $month_start_str . '&end_date=' . $today_str) ?>" class="btn btn-sm py-0 px-2 <?= $is_this_month ? 'btn-dark' : 'btn-outline-secondary' ?>" style="font-size: 0.78rem;">Bulan Ini</a>
                <a href="<?= base_url('admin/vehicles') ?>" class="btn btn-sm py-0 px-2 <?= $is_all_dates && empty($search) && empty($status) && empty($operator_id) ? 'btn-dark' : 'btn-outline-secondary' ?>" style="font-size: 0.78rem;">Semua Data</a>
            </div>
        </div>
    </div>

    <!-- Vehicles Monitoring Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
            <span class="fw-bold small"><i class="bi bi-car-front-fill text-primary me-1"></i> Data Kendaraan</span>
            <span class="badge bg-primary rounded-pill"><?= count($transactions) ?> data</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Foto</th>
                            <th>Plat / Resi</th>
                            <th>Jenis</th>
                            <th>Operator / Gate</th>
                            <th>Waktu Masuk</th>
                            <th>Waktu Keluar</th>
                            <th class="text-end">Tarif</th>
                            <th class="text-center">Status</th>
                            <th class="text-center pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($transactions)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">Belum ada data transaksi.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach($transactions as $t): ?>
                            <?php $has_photo = !empty($t->photo_in) && file_exists(FCPATH . 'foto/' . $t->photo_in); ?>
                            <tr>
                                <td class="ps-3">
                                    <?php if($has_photo): ?>
                                        <img src="<?= base_url('foto/'.$t->photo_in) ?>" alt="Foto" loading="lazy"
                                             class="rounded border" style="width: 48px; height: 36px; object-fit: cover; cursor: pointer;"
                                             data-bs-toggle="modal" data-bs-target="#photoModal"
                                             onclick="document.getElementById('modalImage').src='<?= base_url('foto/'.$t->photo_in) ?>'">
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No Photo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary"><?= htmlspecialchars($t->plate_number) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($t->receipt_number) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark"><?= isset($t->vehicle_type) && $t->vehicle_type ? htmlspecialchars($t->vehicle_type) : '-' ?></span>
                                </td>
                                <td>
                                    <div><i class="bi bi-person-circle text-muted me-1"></i><?= isset($t->operator_name) && $t->operator_name ? htmlspecialchars($t->operator_name) : 'Sistem' ?></div>
                                    <small class="text-muted">Gate <?= isset($t->operator_gate) && $t->operator_gate ? htmlspecialchars($t->operator_gate) : '-' ?></small>
                                </td>
                                <td>
                                    <span class="fw-semibold"><?= date('H:i:s', strtotime($t->time_in)) ?></span><br>
                                    <small class="text-muted"><?= date('d M Y', strtotime($t->time_in)) ?></small>
                                </td>
                                <td>
                                    <?php if($t->time_out): ?>
                                        <span class="fw-semibold"><?= date('H:i:s', strtotime($t->time_out)) ?></span><br>
                                        <small class="text-muted"><?= date('d M Y', strtotime($t->time_out)) ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold">
                                    <?php if($t->total_fare): ?>
                                        Rp <?= number_format($t->total_fare, 0, ',', '.') ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if(isset($t->status) && $t->status == 'cancelled'): ?>
                                        <span class="badge bg-secondary">Batal</span>
                                    <?php elseif($t->time_out): ?>
                                        <span class="badge bg-success">Keluar</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Di Dalam</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center pe-3 text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-reprint-vehicle" title="Cetak Ulang Struk" data-url="<?= base_url('parkingin/print_ticket/' . rawurlencode($t->receipt_number)) ?>">
                                        <i class="bi bi-printer-fill"></i>
                                    </button>
                                    <?php if(!isset($t->status) || $t->status != 'cancelled'): ?>
                                        <a href="<?= base_url('admin/cancel_vehicle/'.$t->id) ?>" class="btn btn-sm btn-outline-warning" title="Batalkan" onclick="return confirm('Yakin ingin membatalkan kendaraan ini (Tidak jadi parkir)?')">
                                            <i class="bi bi-x-circle"></i> Batal
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= base_url('admin/reactivate_vehicle/'.$t->id) ?>" class="btn btn-sm btn-outline-success" title="Aktifkan Kembali" onclick="return confirm('Yakin ingin mengaktifkan kembali kendaraan ini?')">
                                            <i class="bi bi-check-circle"></i> Aktifkan
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= base_url('admin/delete_vehicle/'.$t->id) ?>" class="btn btn-sm btn-outline-danger" title="Hapus Permanen" onclick="return confirm('Yakin ingin menghapus permanen data kendaraan ini? Data dan foto akan dihapus.')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Photo Modal -->
<div class="modal fade" id="photoModal" tabindex="-1" aria-labelledby="photoModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h6 class="modal-title fw-bold" id="photoModalLabel">Foto Kendaraan</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center p-0">
        <img id="modalImage" src="" alt="Foto Besar" class="img-fluid w-100">
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const clockEl = document.getElementById('vehicles-live-clock');
    function pad2(n) { return String(n).padStart(2, '0'); }
    setInterval(function() {
        const now = new Date();
        if (clockEl) {
            clockEl.textContent = pad2(now.getHours()) + ':' + pad2(now.getMinutes()) + ':' + pad2(now.getSeconds());
        }
    }, 1000);

    document.querySelectorAll('.btn-reprint-vehicle').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const url = this.getAttribute('data-url');
            if (!url) return;
            let iframe = document.getElementById('print-iframe');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'print-iframe';
                iframe.style.display = 'none';
                document.body.appendChild(iframe);
            }
            iframe.src = url + '?t=' + Date.now();
        });
    });
});
</script>
