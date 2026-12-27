<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['developer']);

if (is_post()) {
    csrf_verify();
    $status = ($_POST['status'] ?? '') === 'ON' ? 'ON' : 'OFF';
    Database::run('UPDATE cctv SET status = :s WHERE id_cctv = :c', ['s' => $status, 'c' => (int) ($_POST['id'] ?? 0)]);
    flash('success', 'Status kamera diubah menjadi ' . $status . '.');
    redirect('pages/integrasi_cctv.php');
}

$cams = Database::all(
    "SELECT c.*, (SELECT GROUP_CONCAT(r.nama_rak ORDER BY r.nama_rak SEPARATOR ', ') FROM rak_cctv x JOIN rak r ON r.id_rak = x.id_rak WHERE x.id_cctv = c.id_cctv) AS rak_list
       FROM cctv c ORDER BY c.nama_kamera"
);
$unwatched = Database::all('SELECT r.nama_rak FROM rak r WHERE NOT EXISTS (SELECT 1 FROM rak_cctv x WHERE x.id_rak = r.id_rak) ORDER BY r.nama_rak');
$on = count(array_filter($cams, fn($c) => $c['status'] === 'ON'));

render_header('Integrasi CCTV', ['subtitle' => 'Status kamera dan cakupan pemantauan rak']);
?>
<div class="stats stats-3" data-stagger>
    <div class="card stat"><span>Kamera</span><strong data-count="<?= count($cams) ?>">0</strong></div>
    <div class="card stat"><span>Kamera ON</span><strong data-count="<?= $on ?>">0</strong></div>
    <div class="card stat <?= $unwatched ? 'stat-warn' : '' ?>"><span>Rak tanpa CCTV</span><strong data-count="<?= count($unwatched) ?>">0</strong></div>
</div>

<section class="card table-card" data-stagger>
    <div class="card-head pad-x"><h2>Kamera</h2><a class="btn btn-sm" href="<?= e(url('pages/cctv.php')) ?>">Kelola kamera</a></div>
    <div class="table-wrap"><table class="t">
        <thead><tr><th scope="col">Kamera</th><th scope="col">Lokasi</th><th scope="col">Rak dipantau</th><th scope="col">Status</th><th scope="col" class="col-actions">Aksi</th></tr></thead>
        <tbody>
        <?php if (!$cams): ?><tr><td colspan="5" class="empty-cell">Belum ada kamera.</td></tr><?php endif; ?>
        <?php foreach ($cams as $c): $isOn = $c['status'] === 'ON'; ?>
            <tr>
                <td>#<?= (int) $c['id_cctv'] ?> · <?= e($c['nama_kamera']) ?></td>
                <td><?= e($c['lokasi'] ?: '-') ?></td>
                <td><?= e($c['rak_list'] ?: '-') ?></td>
                <td><?= chip($c['status']) ?></td>
                <td class="col-actions"><div class="row-actions">
                    <form method="post" class="inline-form"><?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $c['id_cctv'] ?>"><input type="hidden" name="status" value="<?= $isOn ? 'OFF' : 'ON' ?>">
                        <button class="btn btn-sm" type="submit"><?= $isOn ? 'Matikan' : 'Nyalakan' ?></button></form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<?php if ($unwatched): ?>
<section class="card pad" data-stagger>
    <div class="card-head"><h2>Rak yang belum dipantau</h2></div>
    <div class="tags"><?php foreach ($unwatched as $r): ?><span class="chip chip-wait"><?= e($r['nama_rak']) ?></span><?php endforeach; ?></div>
    <p class="note">Hubungkan rak ke kamera lewat menu CCTV → Ubah → Rak yang dipantau.</p>
</section>
<?php endif; ?>
<?php render_footer();
