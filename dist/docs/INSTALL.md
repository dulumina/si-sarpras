# Instalasi (File Manager / Virtualmin, tanpa SSH)

## Asumsi path hosting

- App Laravel: `/home/sarpras/si-sarpras/`
- Docroot: `/home/sarpras/public_html/`
- URL panel: `https://sarpras.ilmujaringan.com/admin-console`

## Langkah

1. **Backup** file server sebelum upload.
2. Upload isi `dist/public_html/admin-console/` ke `/home/sarpras/public_html/admin-console/`.
3. Upload isi `dist/si-sarpras/admin-control/` ke `/home/sarpras/si-sarpras/admin-control/`.
4. Pastikan permission:
   - `/home/sarpras/si-sarpras/admin-control/state` writable oleh PHP (0700/0750 sesuai user web).
   - `config.php` (nanti dibuat installer) harus 0600.
5. Buat file setup secret lewat File Manager (bukan URL publik):
   - Path: `/home/sarpras/si-sarpras/admin-control/setup.secret`
   - Isi: string acak minimal 32 karakter.
   - File ini dihapus otomatis setelah install sukses.
6. Buka `https://sarpras.ilmujaringan.com/admin-console`.
7. Isi form installer: `setup.secret`, nama perangkat admin awal, kode recovery, centang konfirmasi.
8. Installer menampilkan **Enrollment Code** dan **Recovery Code** sekali. Simpan di password manager/offline aman.
9. Daftarkan passkey perangkat admin lewat browser (WebAuthn). Setelah sukses, login normal pakai passkey.

## Catatan environment

- Wajib HTTPS untuk WebAuthn.
- RP ID/origin dihasilkan dari host saat install; jika domain berubah, perbarui `config.php` dengan hati-hati.
- `vendor/` Laravel yang sudah ada dipakai; paket `web-auth/webauthn-lib` sudah ada di repo ini. Jika di hosting target belum ada, upload `vendor/` lengkap sesuai deployment normal Laravel.
- Panel tidak menjalankan migrasi otomatis.

## Disable darurat

- Buat file kosong `/home/sarpras/si-sarpras/admin-control/DISABLED` untuk menonaktifkan panel (HTTP 503). Hapus file untuk mengaktifkan lagi.