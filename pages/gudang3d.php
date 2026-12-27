<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Slots::requireReady();
Slots::reconcileAll();

$data = [];
foreach (Slots::map() as $m) {
    $sl = [];   // per sekat: daftar posisi, 1 = terisi box, 0 = kosong
    foreach ($m['sekat'] as $slots) {
        $sl[] = array_map(fn($s) => $s['terisi'] ? 1 : 0, $slots);
    }
    $data[] = [
        'id' => (int) $m['rak']['id_rak'], 'nama' => $m['rak']['nama_rak'], 'klasifikasi' => $m['rak']['klasifikasi'],
        'barang' => $m['barang'], 'terisi' => $m['terisi'], 'total' => $m['total'], 'sl' => $sl ?: [[0, 0, 0, 0, 0]],
        'kosong' => Slots::compact($m['kosong']),
    ];
}

render_header('Gudang 3D', ['subtitle' => 'Tampilan rak dan tingkat isi. Seret untuk memutar, klik rak untuk detail.', 'scripts' => ['gudang3d.js']]);
?>
<div class="stage-wrap card" data-stagger>
    <?php if (!$data): ?>
        <div class="empty"><h2>Belum ada rak</h2><p>Tambahkan rak dulu agar muncul di tampilan 3D.</p><a class="btn btn-primary" href="<?= e(url('pages/rak.php?a=create')) ?>">Tambah rak</a></div>
    <?php else: ?>
        <div class="stage" id="stage" data-peta-url="<?= e(url('pages/peta_rak.php')) ?>" aria-label="Visualisasi rak gudang 3D"><div class="world" id="world"></div></div>
        <div class="stage-ctrl">
            <button class="btn btn-sm" type="button" data-zoom="1">Perbesar</button>
            <button class="btn btn-sm" type="button" data-zoom="-1">Perkecil</button>
            <button class="btn btn-sm" type="button" data-reset>Reset</button>
        </div>
        <aside class="stage-info" id="stage-info" aria-live="polite"><p class="muted">Klik salah satu rak untuk melihat detailnya.</p></aside>
        <div class="legend"><span><i class="lg lg-fill"></i>Posisi terisi box</span><span><i class="lg lg-empty"></i>Posisi kosong</span></div>
        <script type="application/json" id="rak-data"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endif; ?>
</div>
<?php render_footer();
