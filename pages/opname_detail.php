<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);

$id = (int) ($_GET['id'] ?? $_POST['id_opname'] ?? 0);
$opname = Database::one('SELECT * FROM stock_opname WHERE id_opname = :i', ['i' => $id]);
if (!$opname) {
    flash('error', 'Data opname tidak ditemukan.');
    redirect('pages/stock_opname.php');
}
$locked = $opname['status'] === 'selesai';
$self = url('pages/opname_detail.php?id=' . $id);

if (is_post() && !$locked) {
    csrf_verify();
    $do = (string) ($_POST['_do'] ?? '');
    $fisik = (array) ($_POST['fisik'] ?? []);
    $pdo = Database::pdo();

    try {
        $pdo->beginTransaction();
        $barang = Database::all('SELECT id_barang, nama_box, stok, id_rak FROM barang FOR UPDATE');
        Database::run('DELETE FROM detail_opname WHERE id_opname = :i', ['i' => $id]);
        foreach ($barang as $b) {
            $v = $fisik[$b['id_barang']] ?? '';
            if ($v === '' || !preg_match('/^\d+$/', (string) $v)) {
                continue;                                       // barang yang belum dihitung dilewati
            }
            Database::run(
                'INSERT INTO detail_opname (id_opname, id_barang, jumlah_fisik, jumlah_sistem) VALUES (:o, :b, :f, :s)',
                ['o' => $id, 'b' => $b['id_barang'], 'f' => (int) $v, 's' => (int) $b['stok']]
            );
            if ($do === 'apply') {
                if ($b['id_rak'] && (int) $v > Slots::capacity((int) $b['id_rak'])) {
                    throw new UserError($b['nama_box'] . ': jumlah fisik ' . (int) $v . ' melebihi kapasitas rak (' . Slots::capacity((int) $b['id_rak']) . ' box).');
                }
                Database::run('UPDATE barang SET stok = :f WHERE id_barang = :b', ['f' => (int) $v, 'b' => $b['id_barang']]);
                Slots::resync((int) $b['id_barang']);
            }
        }
        $status = $do === 'apply' ? 'selesai' : 'berjalan';
        Database::run('UPDATE stock_opname SET status = :s WHERE id_opname = :i', ['s' => $status, 'i' => $id]);
        $pdo->commit();
        flash('success', $do === 'apply' ? 'Opname selesai dan stok barang disesuaikan dengan jumlah fisik.' : 'Hasil hitung disimpan.');
    } catch (UserError $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
    header('Location: ' . $self);
    exit;
}

$rows = Database::all(
    'SELECT b.id_barang, b.nama_box, b.stok, d.jumlah_fisik, d.jumlah_sistem
       FROM barang b LEFT JOIN detail_opname d ON d.id_barang = b.id_barang AND d.id_opname = :i
      ORDER BY b.nama_box',
    ['i' => $id]
);

render_header('Opname #' . $id, ['subtitle' => 'Tanggal ' . fmt_date($opname['tanggal']) . ($locked ? ' · selesai' : ''), 'active' => 'opname_detail.php']);
?>
<div class="toolbar"><a class="btn btn-ghost" href="<?= e(url('pages/stock_opname.php')) ?>">← Semua opname</a><?= chip($opname['status']) ?></div>

<form method="post" class="card table-card" data-stagger>
    <?= csrf_field() ?><input type="hidden" name="id_opname" value="<?= $id ?>">
    <div class="table-wrap"><table class="t" id="opname-table">
        <thead><tr><th scope="col">Barang</th><th scope="col" style="text-align:right">Stok sistem</th><th scope="col" style="text-align:right;width:160px">Jumlah fisik</th><th scope="col" style="text-align:right">Selisih</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="4" class="empty-cell">Belum ada barang untuk dihitung.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r):
            $sistem = $locked && $r['jumlah_sistem'] !== null ? (int) $r['jumlah_sistem'] : (int) $r['stok']; ?>
            <tr data-sistem="<?= $sistem ?>">
                <td><?= e($r['nama_box']) ?></td>
                <td style="text-align:right"><?= $sistem ?></td>
                <td style="text-align:right">
                    <?php if ($locked): ?>
                        <?= $r['jumlah_fisik'] === null ? '<span class="muted">-</span>' : (int) $r['jumlah_fisik'] ?>
                    <?php else: ?>
                        <input class="num-input" type="number" min="0" name="fisik[<?= (int) $r['id_barang'] ?>]" value="<?= $r['jumlah_fisik'] ?? '' ?>" aria-label="Jumlah fisik <?= e($r['nama_box']) ?>">
                    <?php endif; ?>
                </td>
                <td style="text-align:right" class="selisih"><?= $r['jumlah_fisik'] === null ? '-' : ((int) $r['jumlah_fisik'] - $sistem) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php if (!$locked): ?>
    <div class="form-actions pad">
        <button type="button" class="btn btn-ghost" id="fill-system">Isi sama dengan stok sistem</button>
        <button class="btn" type="submit" name="_do" value="save">Simpan hasil hitung</button>
        <button class="btn btn-primary" type="submit" name="_do" value="apply" data-confirm-submit="Selesaikan opname? Stok barang akan diganti dengan jumlah fisik yang sudah diisi.">Selesaikan &amp; sesuaikan stok</button>
    </div>
    <?php endif; ?>
</form>
<?php render_footer();
