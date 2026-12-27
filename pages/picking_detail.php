<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Flow::requireReady();

$id = (int) ($_GET['id'] ?? 0);
$pk = Database::one('SELECT * FROM picking WHERE id_picking = :i', ['i' => $id]);
if (!$pk) {
    flash('error', 'Picking tidak ditemukan.');
    redirect('pages/picking.php');
}
$orders = Database::all('SELECT o.id_order, o.nama_order, o.id_packing FROM orders o WHERE o.id_picking = :i ORDER BY o.id_order', ['i' => $id]);
$items = Flow::itemsForOrders(array_column($orders, 'id_order'));
$total = array_sum(array_map(fn($i) => (int) $i['jumlah'], $items));
$done = $pk['status'] === 'selesai';
$action = url('pages/picking.php');

render_header('Picking #' . $id, ['subtitle' => 'Daftar barang yang harus diambil dari rak', 'active' => 'picking_detail.php']);
?>
<div class="toolbar">
    <a class="btn btn-ghost" href="<?= e(url('pages/picking.php')) ?>">← Semua picking</a>
    <div class="row-actions"><?= chip($pk['status']) ?>
        <?php if ($pk['status'] === 'menunggu' || $pk['status'] === 'proses'): ?>
            <form method="post" action="<?= e($action) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn-primary" name="_do" value="<?= $pk['status'] === 'menunggu' ? 'mulai' : 'selesai' ?>" type="submit"><?= $pk['status'] === 'menunggu' ? 'Mulai picking' : 'Selesaikan picking' ?></button></form>
        <?php endif; ?>
    </div>
</div>

<div class="grid-main" data-stagger>
    <section class="card table-card">
        <div class="card-head pad-x"><h2>Barang yang diambil</h2><span class="muted"><?= count($items) ?> jenis · <?= fmt_num($total) ?> pcs</span></div>
        <div class="table-wrap"><table class="t">
            <thead><tr><th scope="col">Barang</th><th scope="col">Rak</th><th scope="col" style="text-align:right">Jumlah ambil</th><th scope="col" style="text-align:right">Stok sekarang</th></tr></thead>
            <tbody>
            <?php if (!$items): ?><tr><td colspan="4" class="empty-cell">Belum ada order dengan item di picking ini.</td></tr><?php endif; ?>
            <?php foreach ($items as $i): $short = !$done && (int) $i['jumlah'] > (int) $i['stok']; ?>
                <tr>
                    <td><?= e($i['nama_box']) ?></td>
                    <td><?= e($i['nama_rak'] ?: '-') ?></td>
                    <td style="text-align:right"><?= (int) $i['jumlah'] ?></td>
                    <td style="text-align:right"><?= $short ? '<span class="stock-low">' . (int) $i['stok'] . '</span> <span class="chip chip-bad">Kurang</span>' : (int) $i['stok'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <section class="card pad">
        <div class="card-head"><h2>Order di picking ini</h2></div>
        <?php if (!$orders): ?><p class="muted">Belum ada order. Hubungkan lewat tombol Ubah di daftar picking.</p><?php endif; ?>
        <?php foreach ($orders as $o): ?>
            <div class="feed-row"><div><strong><a href="<?= e(url('pages/order_detail.php?id=' . (int) $o['id_order'])) ?>">#<?= (int) $o['id_order'] ?> · <?= e($o['nama_order']) ?></a></strong>
                <small><?= $o['id_packing'] ? 'Packing #' . (int) $o['id_packing'] : 'Packing belum dibuat' ?></small></div></div>
        <?php endforeach; ?>
        <div class="kv" style="margin-top:12px">
            <div><span>Mulai</span><strong><?= e(fmt_dt($pk['waktu_mulai'])) ?></strong></div>
            <div><span>Selesai</span><strong><?= e(fmt_dt($pk['waktu_selesai'])) ?></strong></div>
        </div>
    </section>
</div>
<?php render_footer();
