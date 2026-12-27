<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['developer']);

$results = SystemCheck::run();
$sum = SystemCheck::summary($results);
$tablesOk = !array_filter($results, fn($r) => $r['name'] === 'Tabel database' && $r['status'] === 'error');
$counts = $tablesOk ? SystemCheck::tableCounts() : [];

render_header('Sistem & database', ['subtitle' => 'Pemeriksaan lingkungan, koneksi, dan integritas data']);
?>
<div class="toolbar">
    <span class="muted"><?= $sum['ok'] ?> lolos · <?= $sum['warn'] ?> peringatan · <?= $sum['error'] ?> error</span>
    <a class="btn btn-primary" href="<?= e(url('pages/system.php')) ?>">Periksa ulang</a>
</div>

<div class="grid-2" data-stagger>
    <section class="card pad">
        <div class="card-head"><h2>Hasil pemeriksaan</h2></div>
        <ul class="check-list">
            <?php foreach ($results as $r): ?>
                <li class="check check-<?= e($r['status']) ?>">
                    <span class="dot" aria-hidden="true"></span>
                    <div><strong><?= e($r['name']) ?></strong><small><?= e($r['detail']) ?></small></div>
                    <?php if ($r['href']): ?><a class="btn btn-sm" href="<?= e(url($r['href'])) ?>">Buka</a><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="card table-card">
        <div class="card-head pad-x"><h2>Isi tabel</h2></div>
        <div class="table-wrap"><table class="t">
            <thead><tr><th scope="col">Tabel</th><th scope="col" style="text-align:right">Jumlah baris</th></tr></thead>
            <tbody>
            <?php if (!$counts): ?><tr><td colspan="2" class="empty-cell">Tabel belum lengkap.</td></tr><?php endif; ?>
            <?php foreach ($counts as $t => $n): ?>
                <tr><td><code><?= e($t) ?></code></td><td style="text-align:right"><?= fmt_num($n) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
</div>
<?php render_footer();
