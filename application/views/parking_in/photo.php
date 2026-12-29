<div style="background-color: #000; height: 78vh; min-height: 430px; position: relative;">
    
    <!-- Top Action Bar -->
    <div class="d-flex justify-content-between align-items-center p-3 position-absolute w-100" style="z-index: 10; top: 0;">
        <a href="<?= base_url('dashboard') ?>" class="text-white text-decoration-none fs-4"><i class="bi bi-x-lg"></i></a>
        <div class="d-flex align-items-center gap-2">
            <?php if (!empty($recent_transactions)): ?>
                <a href="#recent-transactions-section" class="btn btn-sm btn-dark bg-opacity-75 border border-light text-white rounded-pill px-3">
                    <i class="bi bi-printer-fill me-1"></i> Cetak Ulang (<?= count($recent_transactions) ?>)
                </a>
            <?php endif; ?>
            <a href="#" class="text-white text-decoration-none fs-4"><i class="bi bi-arrow-repeat"></i></a>
        </div>
    </div>

    <!-- Real Camera Viewfinder -->
    <div class="d-flex align-items-center justify-content-center h-100 position-relative overflow-hidden">
        <video id="camera-stream" autoplay playsinline style="width: 100%; height: 100%; object-fit: cover;"></video>
        
        <!-- Grid lines for alignment -->
        <div style="width: 80%; height: 58%; border: 2px solid rgba(255,255,255,0.5); position: absolute; z-index: 5;">
            <div style="position: absolute; top: 33%; left: 0; right: 0; border-top: 1px solid rgba(255,255,255,0.3);"></div>
            <div style="position: absolute; top: 66%; left: 0; right: 0; border-top: 1px solid rgba(255,255,255,0.3);"></div>
            <div style="position: absolute; top: 0; bottom: 0; left: 33%; border-left: 1px solid rgba(255,255,255,0.3);"></div>
            <div style="position: absolute; top: 0; bottom: 0; left: 66%; border-left: 1px solid rgba(255,255,255,0.3);"></div>
        </div>
    </div>

    <!-- Capture Area -->
    <div class="position-absolute w-100 text-center" style="bottom: 18px; z-index: 10;">
        <button id="capture-btn" class="btn btn-danger rounded-circle mb-2 d-inline-flex justify-content-center align-items-center" style="width: 70px; height: 70px; box-shadow: 0 0 15px rgba(255,0,0,0.5); border: 2px solid white;">
            <i class="bi bi-camera-fill fs-2"></i>
        </button>
        <div class="bg-dark text-white p-2 mx-auto rounded" style="width: 80%; opacity: 0.9;">
            <div class="fw-bold fs-6">WAKTU: <?= date('H:i:s d M Y') ?></div>
            <small>Ambil Foto Plat/Kendaraan</small>
        </div>
    </div>
</div>

<!-- Recent Transactions for Logged-in Operator (Reprint if Print Failed) -->
<div id="recent-transactions-section" class="container mt-3 mb-4">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
            <span class="fw-bold small"><i class="bi bi-clock-history me-1 text-primary"></i> Transaksi Terakhir Anda</span>
            <small class="text-muted">Cetak ulang jika gagal print</small>
        </div>
        <div class="list-group list-group-flush">
            <?php if (empty($recent_transactions)): ?>
                <div class="list-group-item text-center text-muted small py-3">
                    Belum ada transaksi terakhir.
                </div>
            <?php else: ?>
                <?php foreach ($recent_transactions as $trx): ?>
                    <?php
                        $has_photo = !empty($trx->photo_in) && file_exists(FCPATH . 'foto/' . $trx->photo_in);
                    ?>
                    <div class="list-group-item d-flex align-items-center justify-content-between gap-2 py-2">
                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                            <?php if ($has_photo): ?>
                                <img src="<?= base_url('foto/' . $trx->photo_in) ?>" alt="Foto" loading="lazy" class="rounded border flex-shrink-0" style="width: 48px; height: 48px; object-fit: cover;">
                            <?php else: ?>
                                <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 48px; height: 48px;">
                                    <i class="bi bi-car-front"></i>
                                </div>
                            <?php endif; ?>
                            <div class="text-truncate">
                                <div class="fw-bold small text-truncate">
                                    Resi: <?= htmlspecialchars($trx->receipt_number) ?>
                                </div>
                                <div class="small text-muted text-truncate">
                                    <?= htmlspecialchars($trx->plate_number) ?>
                                    <?php if (!empty($trx->vehicle_type)): ?>
                                        &bull; <span class="badge bg-info text-dark"><?= htmlspecialchars($trx->vehicle_type) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <?= date('H:i:s d M Y', strtotime($trx->time_in)) ?> &bull; Rp <?= number_format($trx->total_fare ? $trx->total_fare : 0, 0, ',', '.') ?>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary flex-shrink-0 btn-reprint" data-url="<?= base_url('parkingin/print_ticket/' . rawurlencode($trx->receipt_number)) ?>">
                            <i class="bi bi-printer-fill"></i> Cetak
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loading-overlay" class="position-fixed w-100 h-100 d-none flex-column align-items-center justify-content-center" style="top: 0; left: 0; background: rgba(0,0,0,0.8); z-index: 9999;">
    <div class="spinner-border text-light mb-3" role="status" style="width: 3rem; height: 3rem;"></div>
    <h5 class="text-white fw-bold">Menyimpan...</h5>
    <small class="text-white-50">Mohon tunggu sebentar.</small>
</div>

<!-- Hidden Canvas for Snapshot -->
<canvas id="snapshot-canvas" class="d-none"></canvas>

<!-- Hidden form to submit captured data -->
<form id="ocr-form" action="<?= base_url('parkingin/save') ?>" method="post" class="d-none">
    <input type="hidden" name="plate_number" id="plate_number">
    <input type="hidden" name="photo_base64" id="photo_base64">
    <input type="hidden" name="tarif_id" value="<?= isset($tarif_id) ? $tarif_id : '' ?>">
</form>

<!-- Removed Tesseract.js -->

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const video = document.getElementById('camera-stream');
        const canvas = document.getElementById('snapshot-canvas');
        const captureBtn = document.getElementById('capture-btn');
        const loadingOverlay = document.getElementById('loading-overlay');
        const ocrForm = document.getElementById('ocr-form');
        const plateInput = document.getElementById('plate_number');
        const photoInput = document.getElementById('photo_base64');

        // Request access to the camera (prefer back camera on mobile)
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: "environment" } 
            })
            .then(function(stream) {
                video.srcObject = stream;
            })
            .catch(function(error) {
                console.error("Error accessing the camera: ", error);
                alert("Tidak dapat mengakses kamera. Pastikan Anda telah memberikan izin dan mengakses web melalui localhost atau HTTPS.");
            });
        } else {
            alert("Browser ini tidak mendukung akses kamera.");
        }

        let isSubmitting = false;

        // Capture Button Event
        captureBtn.addEventListener('click', function() {
            if (isSubmitting) {
                return;
            }
            if (!video.videoWidth || !video.videoHeight) {
                alert("Kamera belum siap, silakan tunggu sebentar.");
                return;
            }

            isSubmitting = true;
            captureBtn.disabled = true;

            // 1. Show Loading Overlay
            loadingOverlay.classList.remove('d-none');
            loadingOverlay.classList.add('d-flex');
            
            // 2. Draw current video frame to canvas
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const context = canvas.getContext('2d');
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            // 3. Get Base64 image
            const base64Image = canvas.toDataURL('image/jpeg');
            photoInput.value = base64Image;

            // 4. Default plate to "-"
            plateInput.value = "-";
                
            // 5. Submit the form
            ocrForm.submit();
        });

        // Reprint Button Event for Recent Transactions
        document.querySelectorAll('.btn-reprint').forEach(function(btn) {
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

                // Append timestamp so clicking reprint multiple times on the same receipt always reloads
                iframe.src = url + '?t=' + Date.now();
            });
        });
    });
</script>
