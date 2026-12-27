<?php
declare(strict_types=1);

/**
 * Mesin CRUD berbasis konfigurasi.
 * Setiap halaman master data cukup mendefinisikan array konfigurasi lalu memanggil Crud::run($config).
 *
 * Kunci konfigurasi utama:
 *  title, subtitle, table, pk, from, columns, order, search[], where
 *  perm      => ['read' => [...], 'write' => [...]]
 *  allow     => ['create' => bool, 'edit' => bool, 'delete' => bool]
 *  list      => kolom tabel: key, label, type(text|chip|date|datetime|number), html(callable), align, width
 *  fields    => input form: name, label, type(text|number|textarea|select|date|datetime|password),
 *               required, max, min, options(array|sql|Closure), default, span, help, pk
 *  hooks     => before_save(&$data, $mode, $id): ?string | after_save($id, $data, $mode): void
 *               can_delete($row): ?string | before_delete($row): void
 *  form_extra(row): string, top_html(): string, row_actions(row): string, post_handlers[nama] => callable
 */
final class Crud
{
    public static function run(array $c): void
    {
        $c += [
            'perm' => ['read' => ['admin', 'developer'], 'write' => ['admin']],
            'allow' => [],
            'search' => [],
            'where' => '1=1',
            'per_page' => 15,
            'hooks' => [],
            'post_handlers' => [],
            'fields' => [],
            'list' => [],
            'noun' => $c['title'],
        ];
        $c['from'] ??= $c['table'];
        $c['columns'] ??= '*';
        $c['order'] ??= $c['pk'] . ' DESC';

        Auth::requireRole($c['perm']['read']);

        $canWrite = Auth::hasRole($c['perm']['write']);
        $allow = $c['allow'] + ['create' => true, 'edit' => true, 'delete' => true];
        $can = [
            'create' => $canWrite && $allow['create'],
            'edit'   => $canWrite && $allow['edit'],
            'delete' => $canWrite && $allow['delete'],
        ];

        if (is_post()) {
            csrf_verify();
            $do = (string) ($_POST['_do'] ?? '');
            if ($do === 'save') {
                self::save($c, $can);
            } elseif ($do === 'delete' && $can['delete']) {
                self::delete($c);
            } elseif (isset($c['post_handlers'][$do])) {
                ($c['post_handlers'][$do])($c);
                self::back();
            } else {
                http_response_code(400);
                exit('Permintaan tidak valid.');
            }
        }

        $action = $_GET['a'] ?? 'index';
        if ($action === 'create' && $can['create']) {
            self::form($c, null, [], []);
        } elseif ($action === 'edit' && $can['edit']) {
            $row = Database::one("SELECT * FROM `{$c['table']}` WHERE `{$c['pk']}` = :id", ['id' => (string) ($_GET['id'] ?? '')]);
            if (!$row) {
                flash('error', 'Data tidak ditemukan.');
                self::back();
            }
            self::form($c, $row, $row, []);
        } else {
            self::index($c, $can);
        }
    }

    /** Tombol kecil yang mengirim POST dengan CSRF (untuk aksi cepat di baris tabel). */
    public static function postButton(string $do, string|int $id, string $label, string $class = 'btn-sm', string $confirm = ''): string
    {
        return '<form method="post" class="inline-form"' . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
             . csrf_field()
             . '<input type="hidden" name="_do" value="' . e($do) . '">'
             . '<input type="hidden" name="id" value="' . e((string) $id) . '">'
             . '<button type="submit" class="btn ' . e($class) . '">' . e($label) . '</button></form>';
    }

    private static function back(): never
    {
        header('Location: ' . self_url());
        exit;
    }

    /* ------------------------------------------------------------ daftar */

    private static function index(array $c, array $can): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $per = (int) $c['per_page'];

        $where = $c['where'];
        $params = [];
        if ($q !== '' && $c['search']) {
            $parts = [];
            foreach ($c['search'] as $i => $col) {
                $parts[] = "$col LIKE :q$i";
                $params["q$i"] = '%' . $q . '%';
            }
            $where .= ' AND (' . implode(' OR ', $parts) . ')';
        }

        $total = (int) Database::value("SELECT COUNT(*) FROM {$c['from']} WHERE $where", $params, 0);
        $pages = max(1, (int) ceil($total / $per));
        $page = min($page, $pages);
        $offset = ($page - 1) * $per;

        $rows = Database::all(
            "SELECT {$c['columns']} FROM {$c['from']} WHERE $where ORDER BY {$c['order']} LIMIT $per OFFSET $offset",
            $params
        );

        render_header($c['title'], ['subtitle' => $c['subtitle'] ?? '']);

        echo '<div class="toolbar">';
        if ($c['search']) {
            echo '<form method="get" class="search-form" role="search">'
               . '<input type="search" name="q" value="' . e($q) . '" placeholder="Cari ' . e(strtolower($c['noun'])) . '…" aria-label="Cari">'
               . '<button class="btn btn-ghost" type="submit">Cari</button></form>';
        } else {
            echo '<span></span>';
        }
        if ($can['create']) {
            $href = $c['create_href'] ?? (self_url() . '?a=create');
            echo '<a class="btn btn-primary" href="' . e($href) . '">Tambah ' . e(strtolower($c['noun'])) . '</a>';
        }
        echo '</div>';

        if (isset($c['top_html'])) {
            echo ($c['top_html'])();
        }

        echo '<div class="card table-card" data-stagger><div class="table-wrap"><table class="t"><thead><tr>';
        foreach ($c['list'] as $col) {
            $style = (isset($col['width']) ? 'width:' . $col['width'] . ';' : '') . (($col['align'] ?? '') === 'right' ? 'text-align:right;' : '');
            echo '<th scope="col"' . ($style ? ' style="' . e($style) . '"' : '') . '>' . e($col['label']) . '</th>';
        }
        $hasActions = $can['edit'] || $can['delete'] || isset($c['row_actions']);
        if ($hasActions) {
            echo '<th scope="col" class="col-actions">Aksi</th>';
        }
        echo '</tr></thead><tbody>';

        if (!$rows) {
            $cols = count($c['list']) + ($hasActions ? 1 : 0);
            echo '<tr><td colspan="' . $cols . '" class="empty-cell">'
               . ($q !== '' ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data. ' . ($can['create'] ? 'Klik “Tambah” untuk mulai.' : ''))
               . '</td></tr>';
        }

        foreach ($rows as $row) {
            $id = (string) $row[$c['pk']];
            echo '<tr>';
            foreach ($c['list'] as $col) {
                $align = ($col['align'] ?? '') === 'right' ? ' style="text-align:right"' : '';
                echo '<td' . $align . '>' . self::cell($col, $row) . '</td>';
            }
            if ($hasActions) {
                echo '<td class="col-actions"><div class="row-actions">';
                if (isset($c['row_actions'])) {
                    echo ($c['row_actions'])($row);
                }
                if ($can['edit']) {
                    echo '<a class="btn btn-sm" href="' . e(self_url() . '?a=edit&id=' . rawurlencode($id)) . '">Ubah</a>';
                }
                if ($can['delete']) {
                    echo '<form method="post" class="inline-form" data-confirm="Hapus ' . e(strtolower($c['noun'])) . ' ini? Tindakan ini tidak bisa dibatalkan.">'
                       . csrf_field() . '<input type="hidden" name="_do" value="delete"><input type="hidden" name="id" value="' . e($id) . '">'
                       . '<button class="btn btn-sm btn-danger" type="submit">Hapus</button></form>';
                }
                echo '</div></td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table></div>';

        echo '<div class="table-foot"><span>' . fmt_num($total) . ' data</span>';
        if ($pages > 1) {
            echo '<nav class="pager" aria-label="Halaman">';
            for ($i = 1; $i <= $pages; $i++) {
                $href = self_url() . '?' . http_build_query(['q' => $q, 'p' => $i]);
                echo '<a href="' . e($href) . '"' . ($i === $page ? ' class="on" aria-current="page"' : '') . '>' . $i . '</a>';
            }
            echo '</nav>';
        }
        echo '</div></div>';

        render_footer();
    }

    private static function cell(array $col, array $row): string
    {
        if (isset($col['html'])) {
            return ($col['html'])($row);
        }
        $v = $row[$col['key']] ?? null;
        return match ($col['type'] ?? 'text') {
            'chip'     => chip($v),
            'date'     => e(fmt_date($v)),
            'datetime' => e(fmt_dt($v)),
            'number'   => e(fmt_num($v ?? 0)),
            default    => ($v === null || $v === '') ? '<span class="muted">-</span>' : e($v),
        };
    }

    /* -------------------------------------------------------------- form */

    private static function form(array $c, ?array $row, array $old, array $errors, string $formError = ''): void
    {
        $mode = $row === null ? 'create' : 'edit';
        $id = $row ? (string) $row[$c['pk']] : '';
        render_header(($mode === 'create' ? 'Tambah ' : 'Ubah ') . strtolower($c['noun']), ['subtitle' => $c['subtitle'] ?? '']);

        echo '<div class="card form-card" data-stagger><form method="post" novalidate autocomplete="off">'
           . csrf_field() . '<input type="hidden" name="_do" value="save"><input type="hidden" name="_id" value="' . e($id) . '">';

        if ($formError !== '') {
            echo '<div class="form-error" role="alert">' . e($formError) . '</div>';
        }

        echo '<div class="form-grid">';
        foreach ($c['fields'] as $f) {
            $name = $f['name'];
            $isPk = !empty($f['pk']);
            $type = $f['type'] ?? 'text';
            $value = $old[$name] ?? ($mode === 'create' ? ($f['default'] ?? '') : '');
            if ($type === 'password') {
                $value = '';
            }
            if ($type === 'datetime' && $value) {
                $value = date('Y-m-d\TH:i', (int) strtotime((string) $value));
            }
            $readonly = $isPk && $mode === 'edit';
            $span = ($f['span'] ?? 1) === 2 ? ' span-2' : '';
            $err = $errors[$name] ?? '';
            $required = !empty($f['required']) && !($type === 'password' && $mode === 'edit');

            echo '<div class="field' . $span . ($err ? ' has-error' : '') . '">';
            echo '<label for="f_' . e($name) . '">' . e($f['label']) . ($required ? ' <span class="req" title="Wajib diisi">*</span>' : '') . '</label>';

            $attrs = ' id="f_' . e($name) . '" name="' . e($name) . '"' . ($readonly ? ' readonly' : '')
                   . ($required ? ' required' : '') . (!empty($f['max']) ? ' maxlength="' . (int) $f['max'] . '"' : '');

            switch ($type) {
                case 'textarea':
                    echo '<textarea rows="4"' . $attrs . '>' . e($value) . '</textarea>';
                    break;
                case 'select':
                    echo '<select' . $attrs . '>';
                    if (empty($f['no_blank'])) {
                        echo '<option value="">' . e($f['blank'] ?? '— Pilih —') . '</option>';
                    }
                    foreach (self::options($f) as $ov => $ol) {
                        echo '<option value="' . e($ov) . '"' . ((string) $value === (string) $ov ? ' selected' : '') . '>' . e($ol) . '</option>';
                    }
                    echo '</select>';
                    break;
                case 'number':
                    echo '<input type="number" inputmode="numeric" step="1"' . (isset($f['min']) ? ' min="' . (int) $f['min'] . '"' : '')
                       . $attrs . ' value="' . e($value) . '">';
                    break;
                case 'date':
                    echo '<input type="date"' . $attrs . ' value="' . e($value) . '">';
                    break;
                case 'datetime':
                    echo '<input type="datetime-local"' . $attrs . ' value="' . e($value) . '">';
                    break;
                case 'password':
                    echo '<input type="password" autocomplete="new-password"' . $attrs . '>';
                    break;
                default:
                    echo '<input type="text"' . $attrs . ' value="' . e($value) . '">';
            }
            if (!empty($f['help'])) {
                echo '<small class="help">' . e($f['help']) . '</small>';
            }
            if ($err) {
                echo '<small class="err">' . e($err) . '</small>';
            }
            echo '</div>';
        }
        echo '</div>';

        if (isset($c['form_extra'])) {
            echo ($c['form_extra'])($row, $old);
        }

        echo '<div class="form-actions"><a class="btn btn-ghost" href="' . e(self_url()) . '">Batal</a>'
           . '<button class="btn btn-primary" type="submit">Simpan</button></div></form></div>';

        render_footer();
    }

    private static function options(array $f): array
    {
        $o = $f['options'] ?? [];
        if ($o instanceof Closure) {
            return $o();
        }
        if (is_string($o)) {
            return Database::pairs($o);
        }
        if (array_is_list($o)) {
            return array_combine($o, $o);
        }
        return $o;
    }

    /* ------------------------------------------------------------ simpan */

    private static function save(array $c, array $can): void
    {
        $id = (string) ($_POST['_id'] ?? '');
        $mode = $id === '' ? 'create' : 'edit';
        if (!$can[$mode]) {
            http_response_code(403);
            exit('Anda tidak memiliki izin untuk tindakan ini.');
        }

        $data = [];
        $errors = [];
        foreach ($c['fields'] as $f) {
            $name = $f['name'];
            if (!empty($f['pk']) && $mode === 'edit') {
                continue;
            }
            $type = $f['type'] ?? 'text';
            $raw = $_POST[$name] ?? '';
            $raw = is_string($raw) ? ($type === 'password' ? $raw : trim($raw)) : '';
            $label = $f['label'];

            if ($raw === '') {
                if (!empty($f['required']) && !($type === 'password' && $mode === 'edit')) {
                    $errors[$name] = $label . ' wajib diisi.';
                }
                $data[$name] = null;
                continue;
            }

            switch ($type) {
                case 'number':
                    if (!preg_match('/^-?\d+$/', $raw)) {
                        $errors[$name] = $label . ' harus berupa angka bulat.';
                    } elseif (isset($f['min']) && (int) $raw < (int) $f['min']) {
                        $errors[$name] = $label . ' minimal ' . (int) $f['min'] . '.';
                    }
                    $data[$name] = (int) $raw;
                    break;
                case 'select':
                    if (!array_key_exists($raw, self::options($f))) {
                        $errors[$name] = 'Pilihan ' . strtolower($label) . ' tidak valid.';
                    }
                    $data[$name] = $raw;
                    break;
                case 'date':
                    $d = DateTime::createFromFormat('Y-m-d', $raw);
                    if (!$d || $d->format('Y-m-d') !== $raw) {
                        $errors[$name] = 'Format tanggal tidak valid.';
                    }
                    $data[$name] = $raw;
                    break;
                case 'datetime':
                    $d = DateTime::createFromFormat('Y-m-d\TH:i', $raw);
                    if (!$d) {
                        $errors[$name] = 'Format waktu tidak valid.';
                        $data[$name] = null;
                    } else {
                        $data[$name] = $d->format('Y-m-d H:i:00');
                    }
                    break;
                default:
                    if (!empty($f['max']) && mb_strlen($raw) > (int) $f['max']) {
                        $errors[$name] = $label . ' maksimal ' . (int) $f['max'] . ' karakter.';
                    }
                    $data[$name] = $raw;
            }
        }

        $formError = '';
        if (!$errors && isset($c['hooks']['before_save'])) {
            $msg = ($c['hooks']['before_save'])($data, $mode, $id);
            if (is_string($msg) && $msg !== '') {
                $formError = $msg;
            }
        }

        $pdo = Database::pdo();
        if (!$errors && $formError === '') {
            try {
                $pdo->beginTransaction();
                if ($mode === 'create') {
                    $cols = array_keys($data);
                    $sql = "INSERT INTO `{$c['table']}` (`" . implode('`,`', $cols) . '`) VALUES (:' . implode(',:', $cols) . ')';
                    Database::run($sql, $data);
                    $id = !empty($data[$c['pk']]) ? (string) $data[$c['pk']] : Database::lastId();
                } else {
                    $sets = [];
                    foreach (array_keys($data) as $col) {
                        $sets[] = "`$col` = :$col";
                    }
                    if ($sets) {
                        Database::run("UPDATE `{$c['table']}` SET " . implode(', ', $sets) . " WHERE `{$c['pk']}` = :__id", $data + ['__id' => $id]);
                    }
                }
                if (isset($c['hooks']['after_save'])) {
                    ($c['hooks']['after_save'])($id, $data, $mode);
                }
                $pdo->commit();
                flash('success', ucfirst(strtolower($c['noun'])) . ($mode === 'create' ? ' berhasil ditambahkan.' : ' berhasil diperbarui.'));
                self::back();
            } catch (UserError $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $formError = $ex->getMessage();
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                $formError = 'Data tidak bisa disimpan: nilainya sudah dipakai atau tidak cocok dengan data terkait.';
            }
        }

        $row = $mode === 'edit' ? (Database::one("SELECT * FROM `{$c['table']}` WHERE `{$c['pk']}` = :id", ['id' => $id]) ?? []) : null;
        self::form($c, $row, $_POST + ($row ?? []), $errors, $formError);
        exit;
    }

    /* ------------------------------------------------------------- hapus */

    private static function delete(array $c): void
    {
        $id = (string) ($_POST['id'] ?? '');
        $row = Database::one("SELECT * FROM `{$c['table']}` WHERE `{$c['pk']}` = :id", ['id' => $id]);
        if (!$row) {
            flash('error', 'Data tidak ditemukan.');
            self::back();
        }
        if (isset($c['hooks']['can_delete'])) {
            $msg = ($c['hooks']['can_delete'])($row);
            if (is_string($msg) && $msg !== '') {
                flash('error', $msg);
                self::back();
            }
        }
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            if (isset($c['hooks']['before_delete'])) {
                ($c['hooks']['before_delete'])($row);
            }
            Database::run("DELETE FROM `{$c['table']}` WHERE `{$c['pk']}` = :id", ['id' => $id]);
            $pdo->commit();
            flash('success', ucfirst(strtolower($c['noun'])) . ' berhasil dihapus.');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            flash('error', 'Tidak bisa dihapus karena masih dipakai oleh data lain.');
        }
        self::back();
    }
}
