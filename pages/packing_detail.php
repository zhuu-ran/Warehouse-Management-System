<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Flow::requireReady();

$id = (int) ($_GET['id'] ?? 0);
$pk = Database::one('SELECT * FROM packing WHERE id_packing = :i', ['i' => $id]);
if (!$pk) {
    flash('error', 'Packing tidak ditemukan.');
    redirect('pages/packing.php');
}
$orders = Database::all('SELECT id_order, nama_order, nama_user FROM orders WHERE id_packing = :i ORDER BY id_order', ['i' => $id]);
$action = url('pages/packing.php');

render_header('Packing #' . $id, ['subtitle' => 'Isi paket yang harus dikemas', 'active' => 'packing_detail.php']);
?>
<div class="toolbar">
    <a class="btn btn-ghost" href="<?= e(url('pages/packing.php')) ?>">← Semua packing</a>
    <div class="row-actions"><?= chip($pk['status']) ?>
        <?php if ($pk['status'] !== 'selesai'): ?>
            <form method="post" action="<?= e($action) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn-primary" name="_do" value="<?= $pk['status'] === 'menunggu' ? 'mulai' : 'selesai' ?>" type="submit"><?= $pk['status'] === 'menunggu' ? 'Mulai packing' : 'Selesaikan packing' ?></button></form>
        <?php endif; ?>
    </div>
</div>

<?php if (!$orders): ?>
    <div class="card pad notice">Packing ini tidak terhubung ke order (data lama). Barang tidak bisa ditampilkan.</div>
<?php endif; ?>

<div class="stack" data-stagger>
<?php foreach ($orders as $o):
    $items = Flow::itemsForOrders([$o['id_order']]); ?>
    <section class="card table-card">
        <div class="card-head pad-x"><h2><a href="<?= e(url('pages/order_detail.php?id=' . (int) $o['id_order'])) ?>">Order #<?= (int) $o['id_order'] ?> · <?= e($o['nama_order']) ?></a></h2><span class="muted">Pemesan: <?= e($o['nama_user']) ?></span></div>
        <div class="table-wrap"><table class="t">
            <thead><tr><th scope="col">Barang</th><th scope="col">Asal rak</th><th scope="col" style="text-align:right">Jumlah dikemas</th></tr></thead>
            <tbody>
            <?php foreach ($items as $i): ?>
                <tr><td><?= e($i['nama_box']) ?></td><td><?= e($i['nama_rak'] ?: '-') ?></td><td style="text-align:right"><?= (int) $i['jumlah'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
<?php endforeach; ?>
    <section class="card pad">
        <div class="kv">
            <div><span>Mulai</span><strong><?= e(fmt_dt($pk['waktu_mulai'])) ?></strong></div>
            <div><span>Selesai</span><strong><?= e(fmt_dt($pk['waktu_selesai'])) ?></strong></div>
        </div>
    </section>
</div>
<?php render_footer();
