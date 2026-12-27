<?php
require __DIR__ . '/../core/bootstrap.php';

Crud::run([
    'title' => 'Log scan', 'noun' => 'Log', 'subtitle' => 'Riwayat pembacaan RFID oleh scanner',
    'table' => 'log_scan', 'pk' => 'id_log',
    'from' => 'log_scan l JOIN scanner s ON s.id_scanner = l.id_scanner
               LEFT JOIN rfid_tag t ON t.kode_tag = l.kode_tag
               LEFT JOIN tingkat_rak tr ON tr.id_tingkat = t.id_tingkat
               LEFT JOIN rak r ON r.id_rak = tr.id_rak',
    'columns' => 'l.*, s.nama_scanner, r.nama_rak, tr.nomor_tingkat',
    'order' => 'l.waktu DESC, l.id_log DESC',
    'search' => ['l.kode_tag', 's.nama_scanner', 'r.nama_rak'],
    'perm' => ['read' => ['admin', 'developer'], 'write' => []],
    'allow' => ['create' => false, 'edit' => false, 'delete' => false],
    'list' => [
        ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'datetime'],
        ['key' => 'kode_tag', 'label' => 'Kode tag', 'html' => fn($r) => '<code>' . e($r['kode_tag']) . '</code>'],
        ['key' => 'nama_scanner', 'label' => 'Scanner'],
        ['key' => 'arah', 'label' => 'Arah', 'type' => 'chip'],
        ['key' => 'nama_rak', 'label' => 'Posisi tag', 'html' => fn($r) => $r['nama_rak'] ? e($r['nama_rak'] . ' · tingkat ' . $r['nomor_tingkat']) : '<span class="muted">-</span>'],
    ],
    'top_html' => function (): string {
        $scanners = Database::all('SELECT id_scanner, nama_scanner FROM scanner ORDER BY nama_scanner');
        $tags = Database::all('SELECT kode_tag FROM rfid_tag ORDER BY kode_tag');
        $h = '<form method="post" class="card pad scan-form" data-stagger>' . csrf_field() . '<input type="hidden" name="_do" value="scan">'
           . '<div class="card-head"><h2>Catat pembacaan manual</h2><small class="muted">Untuk uji coba atau jika scanner tidak mengirim otomatis</small></div>'
           . '<div class="inline-fields">'
           . '<div class="field"><label for="kode_tag">Kode tag</label><input id="kode_tag" name="kode_tag" list="tag-list" required autocomplete="off"><datalist id="tag-list">';
        foreach ($tags as $t) {
            $h .= '<option value="' . e($t['kode_tag']) . '">';
        }
        $h .= '</datalist></div><div class="field"><label for="id_scanner">Scanner</label><select id="id_scanner" name="id_scanner" required><option value="">— Pilih —</option>';
        foreach ($scanners as $s) {
            $h .= '<option value="' . (int) $s['id_scanner'] . '">' . e($s['nama_scanner']) . '</option>';
        }
        return $h . '</select></div><div class="field"><label for="arah">Arah</label><select id="arah" name="arah"><option value="">—</option><option value="masuk">Masuk</option><option value="keluar">Keluar</option></select></div>'
             . '<button class="btn btn-primary" type="submit">Catat scan</button></div></form>';
    },
    'post_handlers' => [
        'scan' => function (array $c): void {
            $r = record_scan((string) ($_POST['kode_tag'] ?? ''), (int) ($_POST['id_scanner'] ?? 0), (string) ($_POST['arah'] ?? ''));
            flash($r['ok'] ? 'success' : 'error', $r['message']);
        },
    ],
]);
