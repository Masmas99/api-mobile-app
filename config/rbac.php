<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    |
    | Daftar permission statis yang dikenali aplikasi (nama => deskripsi).
    | Permission tidak disimpan di database; ubah file ini untuk menambah
    | atau menghapus permission.
    |
    */

    'permissions' => [
        'users.view' => 'Lihat daftar dan detail user',
        'users.create' => 'Membuat user baru',
        'users.update' => 'Mengubah data user dan role-nya',
        'users.delete' => 'Menghapus user',
        'ads.view' => 'Lihat daftar dan detail iklan',
        'ads.create' => 'Membuat iklan baru',
        'ads.update' => 'Mengubah iklan',
        'ads.delete' => 'Menghapus iklan',
        'roles.view' => 'Lihat daftar dan detail role',
        'permissions.view' => 'Lihat daftar permission',
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    |
    | Role statis beserta label, deskripsi, dan permission yang dimiliki.
    | Gunakan ['*'] untuk memberikan semua permission yang terdaftar di atas.
    | Role yang valid pada kolom users.role: superadmin, user.
    |
    */

    'roles' => [
        'superadmin' => [
            'label' => 'Superadmin',
            'description' => 'Akses penuh ke semua fitur.',
            'permissions' => ['*'],
        ],
        'user' => [
            'label' => 'User',
            'description' => 'Hanya dapat mengakses profil sendiri.',
            'permissions' => [],
        ],
    ],

];
