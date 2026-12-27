<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['developer']);

$scanners = Database::all(
    'SELECT s.id_scanner, s.nama_scanner, s.lokasi,
            (SELECT MAX(l.waktu) FROM log_scan l WHERE l.id_scanner = s.id_scanner) AS terakhir,
            (SELECT COUNT(*) FROM log_scan l WHERE l.id_scanner = s.id_scanner AND DATE(l.waktu) = CURDATE()) AS hari_ini
       FROM scanner s ORDER BY s.nama_scanner'
);
$tagCount = (int) Database::value('SELECT COUNT(*) FROM rfid_tag', [], 0);
$tagLoose = (int) Database::value('SELECT COUNT(*) FROM rfid_tag WHERE id_tingkat IS NULL', [], 0);

/** Status scanner berdasarkan waktu scan terakhir. */
$state = function (?string $t): string {
    if (!$t) return 'Mati';
    $age = time() - (int) strtotime($t);
    return $age <= 900 ? 'Aktif' : ($age <= 86400 ? 'Idle' : 'Mati');
};

render_header('Integrasi RFID & scanner', ['subtitle' => 'Kondisi scanner dan tag RFID']);
?>
<div class="stats stats-3" data-stagger>
    <div class="card stat"><span>Scanner terdaftar</span><strong data-count="<?= count($scanners) ?>">0</strong></div>
    <div class="card stat"><span>Tag RFID</span><strong data-count="<?= $tagCount ?>">0</strong></div>
    <div class="card stat <?= $tagLoose ? 'stat-warn' : '' ?>"><span>Tag belum dipasang di rak</span><strong data-count="<?= $tagLoose ?>">0</strong></div>
</div>

<section class="card table-card" data-stagger>
    <div class="card-head pad-x"><h2>Kondisi scanner</h2><a class="btn btn-sm" href="<?= e(url('pages/scanner.php')) ?>">Kelola scanner</a></div>
    <div class="table-wrap"><table class="t">
        <thead><tr><th scope="col">Scanner</th><th scope="col">Lokasi</th><th scope="col">Scan terakhir</th><th scope="col" style="text-align:right">Scan hari ini</th><th scope="col">Status</th></tr></thead>
        <tbody>
        <?php if (!$scanners): ?><tr><td colspan="5" class="empty-cell">Belum ada scanner terdaftar.</td></tr><?php endif; ?>
        <?php foreach ($scanners as $s): $st = $state($s['terakhir']); ?>
            <tr>
                <td>#<?= (int) $s['id_scanner'] ?> · <?= e($s['nama_scanner']) ?></td>
                <td><?= e($s['lokasi'] ?: '-') ?></td>
                <td><?= e(time_ago($s['terakhir'])) ?></td>
                <td style="text-align:right"><?= (int) $s['hari_ini'] ?></td>
                <td><?= chip($st) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="note pad-x">Aktif: ada scan dalam 15 menit terakhir. Idle: dalam 24 jam. Mati: lebih lama atau belum pernah.</p>
</section>
<?php render_footer();