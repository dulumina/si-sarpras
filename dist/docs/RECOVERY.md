# Recovery Mode

Recovery mode adalah prioritas tertinggi panel ini.

## Kapan aktif

- `vendor/autoload.php` hilang.
- `bootstrap/app.php` gagal.
- Console kernel tidak bisa di-resolve/bootstrap.
- Provider/route/config error memecah bootstrap console Laravel.
- DB tidak tersedia (diagnostik tetap ditampilkan; command DB/migrate ditolak).

## Yang tetap bisa dilakukan

- Login recovery dengan recovery code (bukan passkey, bukan URL rahasia).
- Melihat diagnostics aman: error bootstrap ter-sanitasi, PHP version/SAPI/extensions, keberadaan composer/autoload/bootstrap/.env (tanpa isi .env), permission direktori, status maintenance, cek DB aman, status tabel migrations jika DB tersedia, error log Laravel terakhir yang disanitasi.
- Melihat audit ringkas.

## Yang tidak bisa dilakukan saat kernel gagal

- Menjalankan `migrate`, `migrate:status`, `cache:*`, dan command Laravel lain yang butuh kernel.
- UI akan menampilkan pesan jelas: kernel belum siap, migrasi tidak dapat dijalankan.

## Catatan khusus Laravel 13

`Application::configure(...)->withRouting(web:...)` dapat memuat `routes/web.php` selama console boot. Jika file route rusak, bootstrap console juga bisa gagal; panel masuk recovery dan tidak boleh mencoba menjalankan migrasi.

## Pemulihan

1. Perbaiki file penyebab (autoload, composer install di deployment normal, provider/config/route) lewat File Manager/backup.
2. Reload panel; saat bootstrap normal, mode NORMAL aktif.
3. Jalankan `migrate:status` dulu, lalu `migrate` bila aman. Operasi destruktif tetap butuh step-up passkey + konfirmasi eksplisit.