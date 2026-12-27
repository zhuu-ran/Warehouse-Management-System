<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);

$orderId = (int) ($_GET['order'] ?? $_POST['id_order'] ?? 0);
$errors = [];

$loadItems = fn(int $oid) => Database::all(
    'SELECT d.id_barang, d.jumlah, b.nama_box, b.stok FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang WHERE d.id_order = :o',
    ['o' => $oid]
);

if (is_post()) {
    csrf_verify();
    $jenis = 'masuk';   // barang keluar dicatat otomatis oleh picking; form ini khusus retur
    $pdo = Database::pdo();

    if (!Database::value('SELECT 1 FROM orders WHERE id_order = :o', ['o' => $orderId])) {
        $errors[] = 'Pilih order terlebih dahulu.';
    } else {
        try {
            $pdo->beginTransaction();
            Flow::moveStock($orderId, $jenis, Auth::id());
            $pdo->commit();
            flash('success', 'Transaksi ' . $jenis . ' tercatat dan stok barang diperbarui.');
            redirect('pages/stock.php');
        } catch (UserError $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}

$orders = Database::all("SELECT o.id_order, o.nama_order FROM orders o WHERE EXISTS (SELECT 1 FROM stock s WHERE s.id_order = o.id_order AND s.jenis = 'keluar') AND NOT EXISTS (SELECT 1 FROM stock s WHERE s.id_order = o.id_order AND s.jenis = 'masuk') ORDER BY o.id_order DESC");
$items = $orderId ? $loadItems($orderId) : [];

render_header('Catat retur', ['subtitle' => 'Barang dari order yang sudah keluar dikembalikan ke stok', 'active' => 'stock_form.php']);
?>
<div class="card form-card" data-stagger>
    <?php foreach ($errors as $err): ?><div class="form-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>

    <form method="get" class="inline-pick">
        <div class="field"><label for="order">Order</label>
            <select id="order" name="order" onchange="this.form.submit()">
                <option value="">— Pilih order yang diretur —</option>
                <?php foreach ($orders as $o): ?>
                    <option value="<?= (int) $o['id_order'] ?>"<?= $orderId === (int) $o['id_order'] ? ' selected' : '' ?>>#<?= (int) $o['id_order'] ?> · <?= e($o['nama_order']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <noscript><button class="btn" type="submit">Tampilkan</button></noscript>
    </form>

    <?php if ($orderId && !$items): ?>
        <p class="muted">Order ini belum punya item. <a href="<?= e(url('pages/order_detail.php?id=' . $orderId)) ?>">Tambahkan item dulu</a>.</p>
    <?php elseif ($items): ?>
        <div class="table-wrap"><table class="t">
            <thead><tr><th scope="col">Barang</th><th scope="col" style="text-align:right">Jumlah order</th><th scope="col" style="text-align:right">Stok sekarang</th></tr></thead>
            <tbody>
            <?php foreach ($items as $i): ?>
                <tr><td><?= e($i['nama_box']) ?></td><td style="text-align:right"><?= (int) $i['jumlah'] ?></td><td style="text-align:right"><?= (int) $i['stok'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>

        <form method="post" class="stack-form" style="margin-top:20px">
            <?= csrf_field() ?><input type="hidden" name="id_order" value="<?= $orderId ?>">
            <p class="muted">Semua barang pada order ini akan masuk kembali ke stok sebagai transaksi <strong>masuk</strong>.</p>
            <div class="form-actions">
                <a class="btn btn-ghost" href="<?= e(url('pages/stock.php')) ?>">Batal</a>
                <button class="btn btn-primary" type="submit">Catat retur</button>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php render_footer();
