# Testing

## Automated (local)

Dari root repo:

```bash
php dist/tests/run.php
```

Cakupan saat ini:
- whitelist/parse command, deny command berbahaya/injection.
- `migrate --pretend` diturunkan ke risk read.
- authorization destruktif: butuh step-up, konfirmasi eksplisit sama dengan command, backup.
- rate limit store.
- redaksi audit (secret/token/base64 panjang).
- b64url roundtrip, expired/wrong-purpose challenge state.
- WebAuthn forged/malformed assertion ditolak; credential revoked/invalid ditolak (jika lib web-auth tersedia).
- Engine: fixture normal boot+run, fixture broken bootstrap failure, fixture missing autoload diagnostics.

## Manual yang wajib di staging/hosting

Karena lingkungan ini bukan Virtualmin/browser device nyata, uji berikut belum dieksekusi:

1. **Normal Laravel**: login passkey, jalankan `list`, `migrate:status`, `cache:clear`.
2. **DB missing**: ubah DB host sementara/simulasi; panel tetap load, diagnostics menampilkan DB error aman.
3. **Migrations table missing**: DB kosong; `migrate:status`/`migrate` sesuai kemampuan kernel.
4. **Provider fail**: sengaja buat provider throw; panel masuk RECOVERY.
5. **Maintenance mode**: `php artisan down`; panel standalone tetap bisa diakses.
6. **Autoload missing**: rename `vendor/autoload.php`; diagnostics menampilkan, command Laravel ditolak.
7. **Invalid WebAuthn signature**: gunakan credential palsu/altered response.
8. **Expired challenge**: tunggu > TTL lalu selesaikan auth.
9. **Revoked device**: revoke perangkat lalu coba login.
10. **Unauthorized command**: coba `tinker`, `env`, command arbitrary; harus ditolak.
11. **Destructive confirmation**: `migrate:fresh --force` harus butuh step-up + ketik command + backup + modal warning.

## Catatan

Tes otomatis memakai fixture minimal; tidak memodifikasi aplikasi utama.