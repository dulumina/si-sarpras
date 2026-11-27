# Keamanan

## Model keamanan

- **Deny by default**: hanya command whitelist yang bisa dieksekusi.
- **Auth perangkat**: WebAuthn/FIDO2 passkey saja. Private key tidak pernah dikirim/disimpan server; server menyimpan credential public key/source ter-serialisasi.
- **Enrollment awal**: butuh `setup.secret` file (dibuat via File Manager, di luar public) atau `enroll.json`/`reenroll.secret` yang dikontrol admin.
- **Session**: cookie `Secure`, `HttpOnly`, `SameSite=Strict`, strict mode, idle timeout, absolute expiry, regenerate session id saat login.
- **CSRF**: token session untuk semua POST.
- **Origin/HTTPS**: request ditolak jika HTTPS tidak aktif (kecuali `allow_http=true` untuk dev lokal eksplisit) atau Origin tidak cocok.
- **Rate limit**: login, recovery verify, eksekusi command dibatasi per IP via state file.
- **Replay protection**: challenge WebAuthn satu kali, expired, purpose-bound (`auth`, `stepup`, `enroll`), dihapus sebelum verifikasi.
- **Step-up**: operasi destruktif butuh passkey ulang (window step-up pendek).
- **Konfirmasi destruktif**: ketik persis command, konfirmasi backup, modal warning; audit dicatat.
- **Audit**: JSONL di luar public_html, redaksi secret/token/base64 panjang.
- **Tidak ada shell**: tidak memakai `exec/shell_exec/system/passthru/proc_open` untuk command user.
- **Tidak ada Tinker/arbitrary PHP**.

## Batasan penting

- Browser/WebAuthn membutuhkan HTTPS valid dan RP ID/origin benar.
- Audit IP adalah informasi forensik, bukan identitas kuat.
- Recovery code harus disimpan offline; hash disimpan di state.
- Jangan expose `state/`, `config.php`, `setup.secret`, `*.jsonl` ke web. `.htaccess` dan penempatan di luar docroot adalah lapisan utama.