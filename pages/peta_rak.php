<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Slots::requireReady();
Slots::reconcileAll();

$filter = (string) ($_GET['f'] ?? '');
$map = Slots::map();
$totalSlot = array_sum(array_column($map, 'total'));
$terisi = array_sum(array_column($map, 'terisi'));
$rakKosong = array_filter($map, fn($m) => !$m['barang']);
$shown = array_filter($map, fn($m) => $filter === 'kosong' ? !$m['barang'] : ($filter === 'terisi' ? (bool) $m['barang'] : true));

render_header('Peta rak', ['subtitle' => 'Posisi box di tiap rak: mana yang kosong dan mana yang terisi']);
?>
<div class="stats" data-stagger>
    <div class="card stat"><span>Jumlah rak</span><strong data-count="<?= count($map) ?>">0</strong></div>
    <div class="card stat <?= $rakKosong ? '' : '' ?>"><span>Rak kosong</span><strong data-count="<?= count($rakKosong) ?>">0</strong></div>
    <div class="card stat"><span>Posisi terisi</span><strong data-count="<?= $terisi ?>">0</strong></div>
    <div class="card stat"><span>Posisi kosong</span><strong data-count="<?= $totalSlot - $terisi ?>">0</strong></div>
</div>

<?php if ($rakKosong): ?>
<section class="card pad" data-stagger>
    <div class="card-head"><h2>Rak kosong, siap diisi barang</h2></div>
    <div class="tags">
        <?php foreach ($rakKosong as $m): ?>
            <a class="btn btn-sm btn-soft" href="<?= e(url('pages/barang.php?a=create&rak=' . (int) $m['rak']['id_rak'])) ?>"><?= e($m['rak']['nama_rak']) ?> · isi barang</a>
        <?php endforeach; ?>
    </div>
    <p class="note">Barang baru yang masuk bisa ditempatkan di salah satu rak ini. Posisinya terisi otomatis sesuai stok.</p>
</section>
<?php endif; ?>

<div class="toolbar">
    <div class="seg" role="group" aria-label="Filter rak">
        <a class="<?= $filter === '' ? 'on' : '' ?>" href="<?= e(url('pages/peta_rak.php')) ?>">Semua rak</a>
        <a class="<?= $filter === 'kosong' ? 'on' : '' ?>" href="<?= e(url('pages/peta_rak.php?f=kosong')) ?>">Rak kosong</a>
        <a class="<?= $filter === 'terisi' ? 'on' : '' ?>" href="<?= e(url('pages/peta_rak.php?f=terisi')) ?>">Rak terisi</a>
    </div>
    <div class="legend-inline"><span><i class="slot-dot filled"></i>Terisi</span><span><i class="slot-dot"></i>Kosong</span></div>
</div>

<?php if (!$map): ?>
    <div class="card empty"><h2>Belum ada rak</h2><p>Tambahkan rak di menu Rak. Sekat dan posisinya dibuat otomatis.</p><a class="btn btn-primary" href="<?= e(url('pages/rak.php?a=create')) ?>">Tambah rak</a></div>
<?php elseif (!$shown): ?>
    <div class="card empty"><p>Tidak ada rak pada filter ini.</p></div>
<?php else: ?>
<div class="peta-grid" data-stagger>
    <?php foreach ($shown as $m): $r = $m['rak']; ?>
        <section class="card rak-card">
            <div class="rak-head">
                <div><h2><?= e($r['nama_rak']) ?></h2><small><?= e($r['klasifikasi'] ?: 'Tanpa klasifikasi') ?></small></div>
                <div class="rak-meta"><?= $m['barang'] ? '<strong>' . e($m['barang']) . '</strong>' : '<span class="chip chip-wait">Rak kosong</span>' ?>
                    <small><?= (int) $m['terisi'] ?> / <?= (int) $m['total'] ?> box</small></div>
            </div>
            <div class="bar" role="img" aria-label="<?= (int) $m['terisi'] ?> dari <?= (int) $m['total'] ?> posisi terisi"><i style="width:<?= $m['total'] ? (int) round($m['terisi'] / $m['total'] * 100) : 0 ?>%"></i></div>
            <div class="sekat-list">
                <?php foreach ($m['sekat'] as $letter => $slots): ?>
                    <div class="sekat-row"><span class="sekat-label">Sekat <?= e($letter) ?></span>
                        <?php foreach ($slots as $s): ?>
                            <span class="slot<?= $s['terisi'] ? ' filled' : '' ?>" title="<?= e($s['kode'] . ' · ' . ($s['terisi'] ? $s['barang'] : 'kosong')) ?>"
                                  aria-label="<?= e($s['kode'] . ($s['terisi'] ? ', terisi ' . $s['barang'] : ', kosong')) ?>"><?= e($s['kode']) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="kosong-line"><?= $m['kosong'] ? 'Kosong: <strong>' . e(Slots::compact($m['kosong'])) . '</strong>' : 'Rak penuh' ?></p>
            <?php if (!$m['barang']): ?>
                <a class="btn btn-sm btn-primary" href="<?= e(url('pages/barang.php?a=create&rak=' . (int) $r['id_rak'])) ?>">Isi dengan barang</a>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php render_footer();
