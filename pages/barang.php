<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Slots::reconcileAll();

$hasSlots = Slots::ready();
$posisiSql = $hasSlots
    ? "(SELECT GROUP_CONCAT(s.kode ORDER BY CAST(t.nomor_tingkat AS UNSIGNED), t.id_tingkat, s.nomor SEPARATOR ',')
          FROM rak_slot s JOIN tingkat_rak t ON t.id_tingkat = s.id_tingkat WHERE s.id_barang = b.id_barang)"
    : 'NULL';

Crud::run([
    'title' => 'Barang', 'noun' => 'Barang', 'subtitle' => 'Sumber stok. 1 stok = 1 box, satu rak untuk satu jenis barang',
    'table' => 'barang', 'pk' => 'id_barang',
    'from' => 'barang b LEFT JOIN rak r ON r.id_rak = b.id_rak',
    // nomor_urut = urutan barang dari yang paling lama (1, 2, 3, ...). Dihitung ulang setiap tabel dibuka,
    // jadi otomatis rapi lagi setelah ada barang yang dihapus. ID asli di database tidak diubah.
    'columns' => "b.*, r.nama_rak, $posisiSql AS posisi,
        (SELECT COUNT(*) FROM barang x WHERE x.id_barang <= b.id_barang) AS nomor_urut,
        (SELECT COALESCE(SUM(d.jumlah), 0)
           FROM detail_pesanan d JOIN orders o ON o.id_order = d.id_order LEFT JOIN picking pk ON pk.id_picking = o.id_picking
          WHERE d.id_barang = b.id_barang AND COALESCE(pk.status, '') <> 'selesai') AS dipesan",
    'order' => 'b.id_barang DESC',
    'search' => ['b.nama_box', 'b.kategori', 'r.nama_rak'],
    'perm' => ['read' => ['admin'], 'write' => ['admin']],
    'list' => [
        ['key' => 'id_barang', 'label' => 'No', 'width' => '6%', 'html' => fn($r) => '#' . (int) $r['nomor_urut']],
        ['key' => 'nama_box', 'label' => 'Nama box'],
        ['key' => 'kategori', 'label' => 'Kategori'],
        ['key' => 'nama_rak', 'label' => 'Rak'],
        ['key' => 'posisi', 'label' => 'Posisi', 'html' => fn($r) => $r['posisi']
            ? '<span class="muted-code">' . e(Slots::compact(explode(',', (string) $r['posisi']))) . '</span>' : '<span class="muted">-</span>'],
        ['key' => 'stok', 'label' => 'Stok', 'align' => 'right', 'html' => function ($r) {
            $low = (int) $r['stok'] <= (int) $r['stok_minimum'];
            return '<span class="' . ($low ? 'stock-low' : '') . '">' . (int) $r['stok'] . '</span>' . ($low ? ' <span class="chip chip-bad" title="Di bawah atau sama dengan stok minimum">Menipis</span>' : '');
        }],
        ['key' => 'dipesan', 'label' => 'Dipesan', 'align' => 'right', 'html' => fn($r) => (int) $r['dipesan'] > 0
            ? '<span title="Sudah masuk order tetapi belum diambil (picking belum selesai)">' . (int) $r['dipesan'] . '</span>' : '<span class="muted">0</span>'],
        ['key' => 'stok_minimum', 'label' => 'Minimum', 'type' => 'number', 'align' => 'right'],
    ],
    'fields' => [
        ['name' => 'nama_box', 'label' => 'Nama box', 'required' => true, 'max' => 100],
        ['name' => 'kategori', 'label' => 'Kategori', 'max' => 100],
        ['name' => 'id_rak', 'label' => 'Rak', 'type' => 'select', 'blank' => '— Belum ditempatkan —', 'span' => 2,
         'default' => (string) ($_GET['rak'] ?? ''),
         'help' => 'Hanya rak kosong yang bisa dipilih: satu rak untuk satu jenis barang. Lihat menu Peta rak.',
         'options' => function (): array {
             $cur = (int) ($_GET['id'] ?? $_POST['_id'] ?? 0);
             return Database::pairs(
                 "SELECT r.id_rak v, CONCAT(r.nama_rak, ' (', COALESCE(NULLIF(r.klasifikasi, ''), '-'), ')') l
                    FROM rak r WHERE NOT EXISTS (SELECT 1 FROM barang b WHERE b.id_rak = r.id_rak AND b.id_barang <> :c)
                   ORDER BY r.nama_rak",
                 ['c' => $cur]
             );
         }],
        ['name' => 'stok', 'label' => 'Stok (box)', 'type' => 'number', 'min' => 0, 'default' => 0, 'required' => true,
         'help' => '1 stok = 1 box. Maksimal sesuai kapasitas rak (20 box). Posisi di rak terisi otomatis.'],
        ['name' => 'stok_minimum', 'label' => 'Stok minimum', 'type' => 'number', 'min' => 0, 'default' => 0, 'required' => true,
         'help' => 'Barang ditandai menipis jika stok ≤ nilai ini.'],
    ],
    'hooks' => [
        'before_save' => function (array &$data, string $mode, string $id): ?string {
            if (!Slots::ready()) {
                return null;
            }
            $rak = (int) ($data['id_rak'] ?? 0);
            $stok = (int) ($data['stok'] ?? 0);
            if ($rak) {
                $other = Database::value('SELECT nama_box FROM barang WHERE id_rak = :r AND id_barang <> :i LIMIT 1', ['r' => $rak, 'i' => (int) $id]);
                if ($other) {
                    return 'Rak ini sudah dipakai ' . $other . '. Satu rak hanya untuk satu jenis barang.';
                }
                $cap = Slots::capacity($rak);
                if ($stok > $cap) {
                    return 'Stok maksimal ' . $cap . ' box untuk rak ini (1 stok = 1 box).';
                }
            } elseif ($stok > 0) {
                return 'Pilih rak untuk menaruh barang ini.';
            }
            return null;
        },
        'after_save' => fn(string $id, array $data, string $mode) => Slots::resync((int) $id),
        'can_delete' => function (array $row): ?string {
            $o = Database::value('SELECT GROUP_CONCAT(DISTINCT d.id_order ORDER BY d.id_order SEPARATOR ", #") FROM detail_pesanan d WHERE d.id_barang = :b', ['b' => $row['id_barang']]);
            return $o ? 'Barang ini dipakai di order #' . $o . ', jadi tidak bisa dihapus.' : null;
        },
        'before_delete' => function (array $row): void {
            Slots::release((int) $row['id_barang']);
            Database::run('DELETE FROM detail_opname WHERE id_barang = :b', ['b' => $row['id_barang']]);
        },
    ],
]);