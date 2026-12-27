<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Flow::requireReady();

$id = (int) ($_GET['id'] ?? $_POST['id_order'] ?? 0);
$order = Database::one(
    'SELECT o.*, p.status AS picking_status, k.status AS packing_status
       FROM orders o LEFT JOIN picking p ON p.id_picking = o.id_picking LEFT JOIN packing k ON k.id_packing = o.id_packing
      WHERE o.id_order = :id',
    ['id' => $id]
);
if (!$order) {
    flash('error', 'Order tidak ditemukan.');
    redirect('pages/orders.php');
}
$self = url('pages/order_detail.php?id=' . $id);
$locked = Flow::orderLocked($id);

if (is_post()) {
    csrf_verify();
    $do = (string) ($_POST['_do'] ?? '');

    if ($locked) {
        flash('error', 'Barang untuk order ini sudah diambil (picking selesai), jadi item tidak bisa diubah.');
    } elseif ($do === 'add') {
        $barang = (int) ($_POST['id_barang'] ?? 0);
        $jumlah = (int) ($_POST['jumlah'] ?? 0);
        $b = Database::one('SELECT id_barang, nama_box, stok FROM barang WHERE id_barang = :b', ['b' => $barang]);
        if (!$b) {
            flash('error', 'Pilih barang terlebih dahulu.');
        } elseif ($jumlah < 1) {
            flash('error', 'Jumlah minimal 1.');
        } else {
            $exist = Database::one('SELECT id_detail_pesanan, jumlah FROM detail_pesanan WHERE id_order = :o AND id_barang = :b', ['o' => $id, 'b' => $barang]);
            $total = $jumlah + (int) ($exist['jumlah'] ?? 0);
            if ($total > (int) $b['stok']) {
                flash('error', 'Stok ' . $b['nama_box'] . ' hanya ' . (int) $b['stok'] . ' (di order ini sudah ' . (int) ($exist['jumlah'] ?? 0) . ').');
            } else {
                if ($exist) {
                    Database::run('UPDATE detail_pesanan SET jumlah = :j WHERE id_detail_pesanan = :d', ['j' => $total, 'd' => $exist['id_detail_pesanan']]);
                } else {
                    Database::run('INSERT INTO detail_pesanan (id_order, id_barang, jumlah) VALUES (:o, :b, :j)', ['o' => $id, 'b' => $barang, 'j' => $jumlah]);
                }
                flash('success', 'Item ditambahkan ke order.');
            }
        }
    } elseif ($do === 'del') {
        Database::run('DELETE FROM detail_pesanan WHERE id_detail_pesanan = :d AND id_order = :o', ['d' => (int) ($_POST['id_detail'] ?? 0), 'o' => $id]);
        flash('success', 'Item dihapus dari order.');
    }
    header('Location: ' . $self);
    exit;
}

$items = Database::all(
    'SELECT d.id_detail_pesanan, d.jumlah, b.nama_box, b.stok, r.nama_rak
       FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang LEFT JOIN rak r ON r.id_rak = b.id_rak
      WHERE d.id_order = :o ORDER BY d.id_detail_pesanan',
    ['o' => $id]
);
$barangOptions = Database::all('SELECT id_barang, nama_box, stok FROM barang WHERE stok > 0 ORDER BY nama_box');
$tx = Database::all('SELECT id_transaksi, jenis, jumlah, waktu FROM stock WHERE id_order = :o ORDER BY id_transaksi DESC', ['o' => $id]);
$totalQty = array_sum(array_map(fn($i) => (int) $i['jumlah'], $items));

render_header('Order #' . $id, ['subtitle' => $order['nama_order'], 'active' => 'order_detail.php']);
?>
<div class="toolbar">
    <a class="btn btn-ghost" href="<?= e(url('pages/orders.php')) ?>">← Semua order</a>
    <div class="row-actions">
        <?php if ($next = Flow::nextAction($order)): ?>
            <form method="post" action="<?= e(url('pages/orders.php')) ?>" class="inline-form"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn-primary" name="_do" value="<?= e($next[0]) ?>" type="submit"><?= e($next[1]) ?></button></form>
        <?php endif; ?>
        <?php if ($order['id_picking']): ?><a class="btn" href="<?= e(url('pages/picking_detail.php?id=' . (int) $order['id_picking'])) ?>">Lihat picking</a><?php endif; ?>
        <?php if ($order['id_packing']): ?><a class="btn" href="<?= e(url('pages/packing_detail.php?id=' . (int) $order['id_packing'])) ?>">Lihat packing</a><?php endif; ?>
    </div>
</div>

<?= Flow::stepper(Flow::stage($order)[2]) ?>

<?php if ($locked): ?>
    <div class="card pad notice">Barang untuk order ini sudah diambil, jadi daftar item dikunci supaya sama dengan stok yang tercatat.</div>
<?php endif; ?>

<div class="grid-main" data-stagger>
    <section class="card table-card">
        <div class="card-head pad-x"><h2>Item pesanan</h2><span class="muted"><?= count($items) ?> jenis · <?= fmt_num($totalQty) ?> pcs</span></div>
        <div class="table-wrap"><table class="t">
            <thead><tr><th scope="col">Barang</th><th scope="col">Rak</th><th scope="col" style="text-align:right">Jumlah</th><th scope="col" style="text-align:right">Stok sekarang</th><?php if (!$locked): ?><th scope="col" class="col-actions">Aksi</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if (!$items): ?><tr><td colspan="5" class="empty-cell">Belum ada item. Pilih barang di formulir samping.</td></tr><?php endif; ?>
            <?php foreach ($items as $i): $short = (int) $i['jumlah'] > (int) $i['stok'] && !$locked; ?>
                <tr>
                    <td><?= e($i['nama_box']) ?></td>
                    <td><?= e($i['nama_rak'] ?: '-') ?></td>
                    <td style="text-align:right"><?= (int) $i['jumlah'] ?></td>
                    <td style="text-align:right"><?= $short ? '<span class="stock-low">' . (int) $i['stok'] . '</span>' : (int) $i['stok'] ?></td>
                    <?php if (!$locked): ?>
                    <td class="col-actions"><div class="row-actions">
                        <form method="post" class="inline-form" data-confirm="Hapus item ini dari order?">
                            <?= csrf_field() ?><input type="hidden" name="_do" value="del"><input type="hidden" name="id_order" value="<?= $id ?>">
                            <input type="hidden" name="id_detail" value="<?= (int) $i['id_detail_pesanan'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                        </form>
                    </div></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <div class="stack">
        <?php if (!$locked): ?>
        <section class="card pad">
            <div class="card-head"><h2>Ambil dari barang</h2></div>
            <form method="post" class="stack-form">
                <?= csrf_field() ?><input type="hidden" name="_do" value="add"><input type="hidden" name="id_order" value="<?= $id ?>">
                <div class="field"><label for="id_barang">Barang</label>
                    <select id="id_barang" name="id_barang" required>
                        <option value="">— Pilih barang —</option>
                        <?php foreach ($barangOptions as $b): ?>
                            <option value="<?= (int) $b['id_barang'] ?>"><?= e($b['nama_box']) ?> (stok <?= (int) $b['stok'] ?>)</option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="field"><label for="jumlah">Jumlah</label><input id="jumlah" name="jumlah" type="number" min="1" value="1" required></div>
                <button class="btn btn-primary btn-block" type="submit">Tambah ke order</button>
            </form>
        </section>
        <?php endif; ?>
        <section class="card pad">
            <div class="card-head"><h2>Alur order</h2></div>
            <div class="kv">
                <div><span>Pemesan</span><strong><?= e($order['nama_user']) ?></strong></div>
                <div><span>Picking</span><strong><?= $order['id_picking'] ? chip($order['picking_status'] ?? 'menunggu') : '<span class="muted">Belum</span>' ?></strong></div>
                <div><span>Packing</span><strong><?= $order['id_packing'] ? chip($order['packing_status'] ?? 'menunggu') : '<span class="muted">Belum</span>' ?></strong></div>
            </div>
            <?php if ($tx): ?>
                <h3 class="mini-title">Transaksi stok</h3>
                <?php foreach ($tx as $t): ?>
                    <div class="feed-row"><div><strong><?= chip($t['jenis']) ?> <?= (int) $t['jumlah'] ?> pcs</strong><small><?= e(fmt_dt($t['waktu'])) ?></small></div></div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php render_footer();
