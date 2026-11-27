# Standalone Secure Laravel Artisan Control Panel

Paket ini menambah control panel Artisan **standalone** tanpa mengubah kode aplikasi utama.

## Struktur

```text
dist/
  public_html/admin-console/
    index.php            # satu-satunya entry publik
    .htaccess            # HTTPS, header keamanan, deny file sensitif
    assets/style.css
    assets/app.js
  si-sarpras/admin-control/
    bootstrap.php        # engine bootstrap, tidak memuat Laravel HTTP
    config.example.php
    lib/                 # Http, Store, Security, Audit, Commands, Engine, Diagnostics, WebAuthn, Installer, App
    state/               # dibuat saat install; harus di luar public_html
  docs/
    INSTALL.md
    SECURITY.md
    RECOVERY.md
    TESTING.md
  tests/run.php
```

## Prinsip

- Entry publik hanya `public_html/admin-console/index.php`.
- Engine berada di luar `public_html`.
- Tidak memakai route/middleware/controller/Blade/auth Laravel utama sebagai prasyarat.
- Eksekusi command lewat Laravel Console Kernel (`Kernel::call`), bukan `exec/shell_exec/system/passthru`.
- Command deny-by-default; custom command hanya lewat `config.php`.
- Operasi destruktif butuh warning UI, konfirmasi eksplisit, step-up passkey, konfirmasi backup, dan audit.
- Audit/output disanitasi; tidak menyimpan password/private key/session secret/APP_KEY/.env.