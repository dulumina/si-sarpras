<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Inventory code
    |--------------------------------------------------------------------------
    |
    | Format kode inventaris otomatis: {prefix}{separator}{tahun}{separator}{nomor}.
    | Bisa disesuaikan lewat env. Pengguna tetap boleh mengisi kode manual.
    |
    */

    'inventory_code' => [
        'prefix' => env('SARPRAS_INVENTORY_CODE_PREFIX', 'INV'),
        'separator' => env('SARPRAS_INVENTORY_CODE_SEPARATOR', '-'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification channels
    |--------------------------------------------------------------------------
    |
    | Kanal notifikasi aplikasi. Default hanya database (in-app). Bisa diubah
    | ke daftar dipisah koma, mis. "database,mail", bila kanal lain disiapkan.
    |
    */

    'notification_channels' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('SARPRAS_NOTIFICATION_CHANNELS', 'database')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Loan reminders
    |--------------------------------------------------------------------------
    |
    | Jumlah hari sebelum jatuh tempo peminjaman saat pengingat dikirim, serta
    | apakah notifikasi keterlambatan diulang setiap hari. Bila diulang,
    | kolom overdue_reminder_sent_at hanya mencatat pengiriman terakhir.
    |
    */

    'loan_reminder_days' => (int) env('SARPRAS_LOAN_REMINDER_DAYS', 1),

    'notify_overdue_daily' => (bool) env('SARPRAS_NOTIFY_OVERDUE_DAILY', false),

    /*
    |--------------------------------------------------------------------------
    | Maintenance reminders
    |--------------------------------------------------------------------------
    |
    | Jumlah hari sebelum jatuh tempo jadwal pemeliharaan saat pengingat
    | dikirim. Pengingat hanya dikirim sekali per jadwal per hari.
    |
    */

    'maintenance_reminder_days' => (int) env('SARPRAS_MAINTENANCE_REMINDER_DAYS', 3),

    /*
    |--------------------------------------------------------------------------
    | Timezone
    |--------------------------------------------------------------------------
    |
    | Zona waktu yang dipakai scheduler pengingat.
    |
    */

    'timezone' => env('SARPRAS_TIMEZONE', 'Asia/Jakarta'),

    /*
    |--------------------------------------------------------------------------
    | Email notifications
    |--------------------------------------------------------------------------
    |
    | Kirim salinan notifikasi sarpras ke email pengguna (selain database).
    | Butuh konfigurasi MAIL_* yang valid di .env.
    |
    */

    'notify_email' => (bool) env('SARPRAS_NOTIFY_EMAIL', false),

];
