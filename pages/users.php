<?php
require __DIR__ . '/../core/bootstrap.php';

Crud::run([
    'title' => 'Users', 'noun' => 'User', 'subtitle' => 'Kelola akun admin dan developer',
    'table' => 'users', 'pk' => 'id_user',
    'from' => 'users u',
    // nomor_urut = urutan user dari yang paling lama (1, 2, 3, ...). ID asli di database tidak diubah.
    'columns' => 'u.*, (SELECT COUNT(*) FROM users x WHERE x.id_user <= u.id_user) AS nomor_urut',
    'order' => 'u.id_user ASC',
    'search' => ['u.nama', 'u.username'],
    'perm' => ['read' => ['developer'], 'write' => ['developer']],
    'list' => [
        ['key' => 'id_user', 'label' => 'No', 'width' => '8%', 'html' => fn($r) => '#' . (int) $r['nomor_urut']],
        ['key' => 'nama', 'label' => 'Nama'],
        ['key' => 'username', 'label' => 'Username'],
        ['key' => 'role', 'label' => 'Role', 'type' => 'chip'],
    ],
    'fields' => [
        ['name' => 'nama', 'label' => 'Nama', 'required' => true, 'max' => 100],
        ['name' => 'username', 'label' => 'Username', 'required' => true, 'max' => 50],
        ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true, 'help' => 'Saat mengubah user, kosongkan jika tidak ingin mengganti password.'],
        ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'no_blank' => true, 'required' => true, 'default' => 'admin',
         'options' => ['admin' => 'Admin', 'developer' => 'Developer']],
    ],
    'hooks' => [
        'before_save' => function (array &$data, string $mode, string $id): ?string {
            $dup = Database::value('SELECT 1 FROM users WHERE username = :u AND id_user <> :i', ['u' => $data['username'], 'i' => (int) $id]);
            if ($dup) {
                return 'Username sudah dipakai user lain.';
            }
            if ($mode === 'edit' && (int) $id === Auth::id() && $data['role'] !== 'developer') {
                return 'Role akun yang sedang Anda pakai tidak bisa diturunkan.';
            }
            if (($data['password'] ?? '') === '' || $data['password'] === null) {
                if ($mode === 'create') {
                    return 'Password wajib diisi.';
                }
                unset($data['password']);
            } elseif (strlen($data['password']) < 6) {
                return 'Password minimal 6 karakter.';
            } else {
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            return null;
        },
        'can_delete' => function (array $row): ?string {
            if ((int) $row['id_user'] === Auth::id()) {
                return 'Anda tidak bisa menghapus akun yang sedang dipakai.';
            }
            if (Database::value('SELECT 1 FROM orders WHERE id_user = :u UNION SELECT 1 FROM stock WHERE id_user = :u2 LIMIT 1', ['u' => $row['id_user'], 'u2' => $row['id_user']])) {
                return 'User sudah punya order atau transaksi sehingga tidak bisa dihapus.';
            }
            return null;
        },
    ],
]);