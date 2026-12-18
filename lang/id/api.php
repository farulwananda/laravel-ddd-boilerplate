<?php

/*
 * Every message the API writes, in Indonesian. Keys are grouped by module; `http` holds the generic texts of
 * ApiExceptionRenderer and the shared middleware.
 */
return [
    'ok' => 'Permintaan berhasil diproses.',

    'http' => [
        'validation_failed' => 'Ada data yang perlu diperbaiki.',
        'unauthenticated' => 'Silakan masuk terlebih dahulu.',
        'too_many_attempts' => 'Terlalu banyak percobaan. Coba lagi nanti.',
        'bad_request' => 'Permintaan tidak valid.',
        'forbidden' => 'Kamu tidak memiliki akses.',
        'not_found' => 'Data tidak ditemukan.',
        'method_not_allowed' => 'Permintaan ini tidak didukung.',
        'payload_too_large' => 'Data yang dikirim terlalu besar.',
        'service_unavailable' => 'Layanan sedang tidak tersedia. Coba lagi beberapa saat lagi.',
        'server_error' => 'Terjadi kesalahan pada server.',
        'not_processable' => 'Permintaan tidak dapat diproses.',
        'api_key_invalid' => 'Aplikasi ini tidak dikenali. Muat ulang halaman lalu coba lagi.',
        'cors_denied' => 'Permintaan dari situs ini tidak diizinkan.',
        'host_invalid' => 'Alamat yang dibuka tidak dikenali.',
    ],

    'idempotency' => [
        'key_invalid' => 'Kode pengaman permintaan tidak valid. Muat ulang halaman lalu coba lagi.',
        'key_reused' => 'Kode pengaman permintaan ini sudah dipakai untuk data lain. Muat ulang halaman lalu coba lagi.',
        'in_progress' => 'Permintaan yang sama sedang diproses. Tunggu sebentar lalu coba lagi.',
    ],

    'auth' => [
        'registered' => 'Pendaftaran berhasil.',
        'logged_in' => 'Berhasil masuk.',
        'logged_out' => 'Berhasil keluar.',
        'reset_link_sent' => 'Jika email terdaftar, link untuk mengatur ulang kata sandi sudah dikirim.',
        'google_token_invalid' => 'Login Google gagal atau sudah kedaluwarsa. Coba masuk dengan Google lagi.',
        'google_email_missing' => 'Akun Google ini tidak punya alamat email. Gunakan akun Google lain.',
        'roles_updated' => 'Peran pengguna berhasil diperbarui.',
        'super_admin_only' => 'Hanya super admin yang bisa mengubah peran super admin.',
        'own_super_admin' => 'Kamu tidak bisa melepas peran super admin dari akunmu sendiri.',
    ],

    'catalog' => [
        'category_created' => 'Kategori berhasil dibuat.',
        'category_updated' => 'Kategori berhasil diperbarui.',
        'category_deleted' => 'Kategori berhasil dihapus.',
        'category_has_products' => 'Kategori ini masih punya produk. Pindahkan atau hapus produknya terlebih dahulu.',
        'product_created' => 'Produk berhasil dibuat.',
        'product_updated' => 'Produk berhasil diperbarui.',
        'product_deleted' => 'Produk berhasil dihapus.',
        'product_unavailable' => 'Ada produk yang sudah tidak tersedia. Muat ulang halaman lalu pilih lagi.',
        'insufficient_stock' => 'Stok :name tinggal :available.',
    ],

    'orders' => [
        'placed' => 'Pesanan berhasil dibuat.',
        'not_found' => 'Pesanan tidak ditemukan.',
        'not_payable' => 'Pesanan :number sudah :status dan tidak bisa dibayar.',
    ],

    'payments' => [
        'created' => 'Pembayaran berhasil dibuat.',
        'gateway_unavailable' => 'Layanan pembayaran sedang gangguan. Coba lagi beberapa saat lagi.',
    ],
];
