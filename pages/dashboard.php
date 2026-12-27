<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin', 'developer']);

/* ---------------------------------------------------- Dashboard developer */
if (Auth::role() === 'developer') {
    // Pemeriksaan yang tidak ditampilkan di Dashboard (masih ada di halaman Sistem & database)
    $sembunyi = ['Versi PHP', 'Ekstensi pdo_mysql', 'Kunci API scanner', 'Migrasi alur pesanan'];
    $results = array_filter(SystemCheck::run(), fn($r) => !in_array($r['name'], $sembunyi, true));
    $sum = SystemCheck::summary($results);
    $scannerCount = (int) Database::value('SELECT COUNT(*) FROM scanner', [], 0);
    $cctvOn = (int) Database::value("SELECT COUNT(*) FROM cctv WHERE status = 'ON'", [], 0);
    $cctvAll = (int) Database::value('SELECT COUNT(*) FROM cctv', [], 0);
    $scansToday = (int) Database::value('SELECT COUNT(*) FROM log_scan WHERE DATE(waktu) = CURDATE()', [], 0);

    render_header('Dashboard developer', ['subtitle' => 'Kondisi sistem, database, dan perangkat terhubung']);
    ?>
    <div class="stats" data-stagger>
        <div class="card stat"><span>Pemeriksaan lolos</span><strong data-count="<?= $sum['ok'] ?>">0</strong></div>
        <div class="card stat <?= $sum['warn'] ? 'stat-warn' : '' ?>"><span>Perlu perhatian</span><strong data-count="<?= $sum['warn'] ?>">0</strong></div>
        <div class="card stat <?= $sum['error'] ? 'stat-bad' : '' ?>"><span>Error</span><strong data-count="<?= $sum['error'] ?>">0</strong></div>
        <div class="card stat"><span>Scan hari ini</span><strong data-count="<?= $scansToday ?>">0</strong></div>
    </div>

    <div class="grid-2" data-stagger>
        <section class="card pad">
            <div class="card-head"><h2>Hasil pemeriksaan</h2><a class="btn btn-sm" href="<?= e(url('pages/system.php')) ?>">Detail</a></div>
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
        <section class="card pad">
            <div class="card-head"><h2>Perangkat</h2></div>
            <div class="kv">
                <div><span>Scanner terdaftar</span><strong><?= fmt_num($scannerCount) ?></strong></div>
                <div><span>CCTV aktif</span><strong><?= fmt_num($cctvOn) ?> / <?= fmt_num($cctvAll) ?></strong></div>
            </div>
            <div class="quick">
                <a class="btn" href="<?= e(url('pages/integrasi_rfid.php')) ?>">Integrasi RFID &amp; scanner</a>
                <a class="btn" href="<?= e(url('pages/integrasi_cctv.php')) ?>">Integrasi CCTV</a>
                <a class="btn" href="<?= e(url('pages/users.php')) ?>">Kelola user</a>
            </div>
        </section>
    </div>
    <?php
    render_footer();
    exit;
}

/* ------------------------------------------------------- Dashboard admin */
$ready = Flow::ready();
$stat = [
    'barang'   => (int) Database::value('SELECT COUNT(*) FROM barang', [], 0),
    'stok'     => (int) Database::value('SELECT COALESCE(SUM(stok),0) FROM barang', [], 0),
    'order'    => (int) Database::value($ready
        ? "SELECT COUNT(*) FROM orders o LEFT JOIN packing k ON k.id_packing = o.id_packing WHERE k.id_packing IS NULL OR k.status <> 'selesai'"
        : "SELECT COUNT(*) FROM orders o LEFT JOIN picking p ON p.id_picking = o.id_picking WHERE p.id_picking IS NULL OR p.status <> 'selesai'", [], 0),
    'tag'      => (int) Database::value('SELECT COUNT(*) FROM rfid_tag', [], 0),
    'scan'     => (int) Database::value('SELECT COUNT(*) FROM log_scan WHERE DATE(waktu) = CURDATE()', [], 0),
];
$low = Database::all('SELECT id_barang, nama_box, stok, stok_minimum FROM barang WHERE stok <= stok_minimum ORDER BY (stok - stok_minimum) ASC LIMIT 5');
// nomor_urut = urutan order dari yang paling lama, sama dengan nomor di halaman Orders
$orders = Database::all(
    'SELECT o.id_order, o.nama_order, o.nama_user, p.status AS picking, ' . ($ready ? 'k.status' : 'NULL') . ' AS packing,
            (SELECT COUNT(*) FROM orders x WHERE x.id_order <= o.id_order) AS nomor_urut,
            (SELECT COUNT(*) FROM detail_pesanan d WHERE d.id_order = o.id_order) AS item
       FROM orders o LEFT JOIN picking p ON p.id_picking = o.id_picking ' . ($ready ? 'LEFT JOIN packing k ON k.id_packing = o.id_packing' : '') . '
      ORDER BY o.id_order DESC LIMIT 5'
);
$scans = Database::all(
    'SELECT l.kode_tag, l.arah, l.waktu, s.nama_scanner FROM log_scan l JOIN scanner s ON s.id_scanner = l.id_scanner ORDER BY l.waktu DESC, l.id_log DESC LIMIT 6'
);

render_header('Dashboard', ['subtitle' => 'Ringkasan aktivitas gudang hari ini', 'scripts' => ['dashboard.js']]);
?>
<div class="stats" data-stagger>
    <div class="card stat"><span>Jenis barang</span><strong data-count="<?= $stat['barang'] ?>">0</strong></div>
    <div class="card stat"><span>Total stok</span><strong data-count="<?= $stat['stok'] ?>">0</strong></div>
    <div class="card stat"><span>Order berjalan</span><strong data-count="<?= $stat['order'] ?>">0</strong></div>
    <div class="card stat"><span>Tag RFID</span><strong data-count="<?= $stat['tag'] ?>">0</strong></div>
    <div class="card stat"><span>Scan hari ini</span><strong data-count="<?= $stat['scan'] ?>" id="scan-today">0</strong></div>
</div>

<div class="grid-main" data-stagger>
    <section class="card table-card">
        <div class="card-head pad-x"><h2>Order terbaru</h2><a class="btn btn-sm" href="<?= e(url('pages/orders.php')) ?>">Semua order</a></div>
        <div class="table-wrap"><table class="t">
            <thead><tr><th scope="col">No</th><th scope="col">Nama order</th><th scope="col">Pemesan</th><th scope="col">Picking</th><th scope="col">Packing</th><th scope="col" style="text-align:right">Item</th></tr></thead>
            <tbody>
            <?php if (!$orders): ?><tr><td colspan="6" class="empty-cell">Belum ada order.</td></tr><?php endif; ?>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= (int) $o['nomor_urut'] ?></td>
                    <td><a href="<?= e(url('pages/order_detail.php?id=' . (int) $o['id_order'])) ?>"><?= e($o['nama_order']) ?></a></td>
                    <td><?= e($o['nama_user']) ?></td>
                    <td><?= $o['picking'] ? chip($o['picking']) : '<span class="muted">Belum</span>' ?></td>
                    <td><?= $o['packing'] ? chip($o['packing']) : '<span class="muted">Belum</span>' ?></td>
                    <td style="text-align:right"><?= (int) $o['item'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <section class="card pad">
        <div class="card-head"><h2>Log scan terbaru</h2><span class="live" title="Diperbarui otomatis"><i></i>Live</span></div>
        <div id="scan-feed" class="feed">
            <?php if (!$scans): ?><p class="muted">Belum ada pembacaan RFID.</p><?php endif; ?>
            <?php foreach ($scans as $s): ?>
                <div class="feed-row">
                    <div><strong><?= e($s['kode_tag']) ?></strong><small><?= e($s['nama_scanner']) ?><?= $s['arah'] ? ' · ' . e($s['arah']) : '' ?></small></div>
                    <span><?= e(date('H:i', (int) strtotime((string) $s['waktu']))) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section class="card pad" data-stagger>
    <div class="card-head"><h2>Stok menipis</h2><a class="btn btn-sm" href="<?= e(url('pages/barang.php')) ?>">Kelola barang</a></div>
    <?php if (!$low): ?>
        <p class="muted">Semua barang masih di atas batas minimum.</p>
    <?php else: ?>
        <div class="low-list">
            <?php foreach ($low as $b):
                $pct = $b['stok_minimum'] > 0 ? min(100, (int) round($b['stok'] / $b['stok_minimum'] * 100)) : 0; ?>
                <div class="low-row">
                    <div><strong><?= e($b['nama_box']) ?></strong><small>Stok <?= (int) $b['stok'] ?> · minimum <?= (int) $b['stok_minimum'] ?></small></div>
                    <div class="bar" role="img" aria-label="<?= $pct ?> persen dari batas minimum"><i style="width:<?= $pct ?>%"></i></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php render_footer();