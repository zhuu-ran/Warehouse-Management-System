</main>
    </div>
</div>

<div class="gud-ticker" role="region" aria-label="Informasi tugas besar">
    <div class="gud-ticker__track" style="gap: 96px; font-weight: 700;">
        <span style="font-weight: 700;">Tugas Besar Basis Data dan Pemrograman, by: Tyara, Aldy, Owen, Fajar</span>
        <span aria-hidden="true" style="color: #ff8a3d; font-weight: 700;">&bull;</span>
        <span style="font-weight: 700;">Tugas Besar Basis Data dan Pemrograman, by: Tyara, Aldy, Owen, Fajar</span>
    </div>
</div>

<div class="modal" id="confirm-modal" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
        <h2 id="confirm-title">Konfirmasi</h2>
        <p id="confirm-text"></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-modal-cancel>Batal</button>
            <button type="button" class="btn btn-danger-solid" data-modal-ok>Ya, lanjutkan</button>
        </div>
    </div>
</div>

<script>window.WMS = { base: <?= json_encode(base_url()) ?>, csrf: <?= json_encode(csrf_token()) ?> };</script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach ($GLOBALS['_page_scripts'] ?? [] as $js): ?>
<script src="<?= e(asset('js/' . $js)) ?>" defer></script>
<?php endforeach; ?>
<script>
// Ingat posisi scroll sidebar saat pindah halaman
window.addEventListener('load', function () {
    var bar = document.getElementById('sidebar');
    if (!bar) return;
    try {
        bar.scrollTop = Number(sessionStorage.getItem('posisiSidebar') || 0);
    } catch (e) {}

    // pastikan menu yang aktif terlihat
    var aktif = bar.querySelector('.nav-item.on');
    if (aktif) aktif.scrollIntoView({ block: 'nearest' });

    bar.addEventListener('scroll', function () {
        try { sessionStorage.setItem('posisiSidebar', bar.scrollTop); } catch (e) {}
    });
});
</script>
</body>
</html>