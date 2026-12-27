<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Flow::requireReady();

/** Baris item (pilih barang + jumlah) pada form order baru. */
function order_item_row(array $barang, string $selected = '', string $qty = '1'): string
{
    $h = '<div class="item-row"><select name="item_barang[]" aria-label="Barang"><option value="">— Pilih barang —</option>';
    foreach ($barang as $b) {
        $h .= '<option value="' . (int) $b['id_barang'] . '"' . ((string) $b['id_barang'] === $selected ? ' selected' : '') . '>'
            . e($b['nama_box']) . ' (stok ' . (int) $b['stok'] . ')</option>';
    }
    return $h . '</select><input type="number" name="item_jumlah[]" min="1" value="' . e($qty) . '" aria-label="Jumlah">'
         . '<button type="button" class="btn btn-sm btn-danger" data-remove-row>Hapus</button></div>';
}

/** Simpan item order baru lalu buat picking otomatis. */
function order_after_save(string $id, array $data, string $mode): void
{
    if ($mode !== 'create') {
        return;
    }
    $ids = (array) ($_POST['item_barang'] ?? []);
    $qty = (array) ($_POST['item_jumlah'] ?? []);
    $want = [];
    foreach ($ids as $i => $bid) {
        $bid = (int) $bid;
        $n = (int) ($qty[$i] ?? 0);
        if ($bid > 0 && $n > 0) {
            $want[$bid] = ($want[$bid] ?? 0) + $n;
        }
    }
    if (!$want) {
        throw new UserError('Pilih minimal satu barang untuk order ini.');
    }
    foreach ($want as $bid => $n) {
        $b = Database::one('SELECT nama_box, stok FROM barang WHERE id_barang = :b', ['b' => $bid]);
        if (!$b) {
            throw new UserError('Barang tidak ditemukan.');
        }
        if ($n > (int) $b['stok']) {
            throw new UserError('Stok ' . $b['nama_box'] . ' hanya ' . (int) $b['stok'] . ', sedangkan dipesan ' . $n . '.');
        }
        Database::run('INSERT INTO detail_pesanan (id_order, id_barang, jumlah) VALUES (:o, :b, :j)', ['o' => $id, 'b' => $bid, 'j' => $n]);
    }
    Flow::ensurePicking((int) $id);
}

/** Ambil order dari POST untuk aksi tahap. */
function order_for_action(): array
{
    $oid = (int) ($_POST['id'] ?? 0);
    $o = Database::one(
        'SELECT o.*, p.status AS picking_status, k.status AS packing_status
           FROM orders o LEFT JOIN picking p ON p.id_picking = o.id_picking LEFT JOIN packing k ON k.id_packing = o.id_packing
          WHERE o.id_order = :o',
        ['o' => $oid]
    );
    if (!$o) {
        throw new UserError('Order tidak ditemukan.');
    }
    return $o;
}

Crud::run([
    'title' => 'Orders', 'noun' => 'Order', 'subtitle' => 'Satu alur: pilih barang, lalu picking dan packing berjalan otomatis',
    'table' => 'orders', 'pk' => 'id_order',
    'from' => 'orders o LEFT JOIN picking p ON p.id_picking = o.id_picking LEFT JOIN packing k ON k.id_packing = o.id_packing',
    // nomor_urut = urutan order dari yang paling lama (1, 2, 3, ...). ID asli di database tidak diubah.
    'columns' => 'o.*, p.status AS picking_status, k.status AS packing_status,
                  (SELECT COUNT(*) FROM orders x WHERE x.id_order <= o.id_order) AS nomor_urut,
                  (SELECT COUNT(*) FROM detail_pesanan d WHERE d.id_order = o.id_order) AS item',
    'order' => 'o.id_order DESC',
    'search' => ['o.nama_order', 'o.nama_user'],
    'perm' => ['read' => ['admin'], 'write' => ['admin']],
    'list' => [
        ['key' => 'id_order', 'label' => 'No', 'width' => '7%', 'html' => fn($r) => '#' . (int) $r['nomor_urut']],
        ['key' => 'nama_order', 'label' => 'Nama order'],
        ['key' => 'nama_user', 'label' => 'Pemesan'],
        ['key' => 'item', 'label' => 'Item', 'type' => 'number', 'align' => 'right'],
        ['key' => 'tahap', 'label' => 'Tahap', 'html' => function ($r) {
            [$key, $label, $n] = Flow::stage($r);
            return '<div class="stage-cell">' . Flow::miniSteps($n) . '<span class="stage-' . e($key) . '">' . e($label) . '</span></div>';
        }],
    ],
    'fields' => [
        ['name' => 'nama_order', 'label' => 'Nama order', 'required' => true, 'max' => 100, 'span' => 2],
    ],
    'hooks' => [
        'before_save' => function (array &$data, string $mode, string $id): ?string {
            if ($mode === 'create') {
                $data['id_user'] = Auth::id();
                $data['nama_user'] = (string) (Auth::user()['nama'] ?? '');
            }
            return null;
        },
        'after_save' => 'order_after_save',
        'can_delete' => function (array $row): ?string {
            $started = Database::value("SELECT 1 FROM picking WHERE id_picking = :p AND status <> 'menunggu'", ['p' => (int) $row['id_picking']]);
            if ($row['id_packing'] || $started || Flow::orderLocked((int) $row['id_order'])) {
                return 'Order ini sudah masuk proses picking/packing, jadi tidak bisa dihapus.';
            }
            return null;
        },
        'before_delete' => function (array $row): void {
            Database::run('DELETE FROM detail_pesanan WHERE id_order = :o', ['o' => $row['id_order']]);
            if ($row['id_picking']) {
                Database::run('UPDATE orders SET id_picking = NULL WHERE id_order = :o', ['o' => $row['id_order']]);
                // picking otomatis ikut dihapus bila tidak dipakai order lain
                Database::run('DELETE FROM picking WHERE id_picking = :p AND NOT EXISTS (SELECT 1 FROM orders WHERE id_picking = :p2)',
                    ['p' => $row['id_picking'], 'p2' => $row['id_picking']]);
            }
        },
    ],
    'form_extra' => function (?array $row, array $old): string {
        if ($row !== null) {
            return '<p class="note" style="padding-top:16px">Item order diubah lewat tombol <strong>Item</strong> di daftar order.</p>';
        }
        $barang = Database::all('SELECT id_barang, nama_box, stok FROM barang WHERE stok > 0 ORDER BY nama_box');
        $sel = (array) ($_POST['item_barang'] ?? []);
        $qty = (array) ($_POST['item_jumlah'] ?? []);
        $h = '<fieldset class="items-field"><legend>Barang yang dipesan <span class="req" title="Wajib diisi">*</span></legend>'
           . '<p class="help">Pilih dari menu Barang. Picking dibuat otomatis setelah order disimpan.</p><div id="item-rows">';
        if (!$barang) {
            $h .= '<p class="muted">Belum ada barang dengan stok. Tambahkan dulu di menu Barang.</p>';
        } else {
            $rows = max(1, count($sel));
            for ($i = 0; $i < $rows; $i++) {
                $h .= order_item_row($barang, (string) ($sel[$i] ?? ''), (string) ($qty[$i] ?? '1'));
            }
        }
        $h .= '</div><button type="button" class="btn btn-sm" id="add-item-row">+ Tambah barang</button>'
            . '<template id="item-row-template">' . order_item_row($barang) . '</template></fieldset>'
            . '<script>(function(){var box=document.getElementById("item-rows"),tpl=document.getElementById("item-row-template"),add=document.getElementById("add-item-row");'
            . 'if(!box||!tpl||!add)return;add.addEventListener("click",function(){box.appendChild(tpl.content.cloneNode(true));});'
            . 'box.addEventListener("click",function(e){var b=e.target.closest("[data-remove-row]");if(!b)return;var r=b.closest(".item-row");'
            . 'if(box.querySelectorAll(".item-row").length>1){r.remove();}else{r.querySelector("select").value="";}});})();</script>';
        return $h;
    },
    'row_actions' => function (array $r): string {
        $h = '<a class="btn btn-sm btn-soft" href="' . e(url('pages/order_detail.php?id=' . (int) $r['id_order'])) . '">Item</a>';
        if ($next = Flow::nextAction($r)) {
            $h .= Crud::postButton($next[0], $r['id_order'], $next[1], 'btn-sm btn-primary');
        }
        return $h;
    },
    'post_handlers' => [
        'mulai_picking' => function (array $c): void {
            try {
                $o = order_for_action();
            } catch (UserError $e) {
                flash('error', $e->getMessage());
                return;
            }
            Flow::run(function () use ($o) {
                Flow::startPicking(Flow::ensurePicking((int) $o['id_order']));
            }, 'Picking dimulai.');
        },
        'selesai_picking' => function (array $c): void {
            try {
                $o = order_for_action();
            } catch (UserError $e) {
                flash('error', $e->getMessage());
                return;
            }
            Flow::run(fn() => Flow::finishPicking((int) $o['id_picking'], Auth::id()), 'Picking selesai. Stok berkurang dan packing dibuat otomatis.');
        },
        'mulai_packing' => function (array $c): void {
            try {
                $o = order_for_action();
            } catch (UserError $e) {
                flash('error', $e->getMessage());
                return;
            }
            Flow::run(fn() => Flow::startPacking((int) $o['id_packing']), 'Packing dimulai.');
        },
        'selesai_packing' => function (array $c): void {
            try {
                $o = order_for_action();
            } catch (UserError $e) {
                flash('error', $e->getMessage());
                return;
            }
            Flow::run(fn() => Flow::finishPacking((int) $o['id_packing']), 'Packing selesai. Order selesai.');
        },
        'buat_packing' => function (array $c): void {
            try {
                $o = order_for_action();
            } catch (UserError $e) {
                flash('error', $e->getMessage());
                return;
            }
            if (($o['picking_status'] ?? '') !== 'selesai') {
                flash('error', 'Packing hanya bisa dibuat setelah picking selesai.');
                return;
            }
            Flow::ensurePacking((int) $o['id_order']);
            flash('success', 'Packing untuk order "' . $o['nama_order'] . '" dibuat.');
        },
    ],
]);