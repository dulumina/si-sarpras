# Laporan Revisi SI-Sarpras

Dokumen ini merangkum revisi yang sudah dikerjakan pada SI-Sarpras, lengkap dengan perbandingan tampilan **sebelum** dan **sesudah**.

## Ringkasan

| No | Revisi | Status |
|---|---|---|
| 1 | Master Data Unit (Lokasi/Ruangan dilebur ke Unit + Aset) | Selesai |
| 2 | Template impor aset sesuai model sistem | Selesai |
| 3 | QR code bisa dipindai (URL / kode inventaris) | Selesai |
| 4 | Ekspor laporan CSV + Excel (.xlsx) + PDF | Selesai |
| 5 | Notifikasi email (opsional, konfigurasi `.env`) | Selesai |
| 6 | Alur akun siswa/mahasiswa (buat akun otomatis, registrasi, aktivasi, reset password) | Selesai |
| 7 | Akses kaprodi/pegawai dibatasi per unit | Selesai |
| 8 | Kategori aset baru: Tanah, Bangunan, Peralatan, Perabot | Selesai |
| 9 | Panduan penggunaan diperbarui | Selesai |

---

## 1. Login & Registrasi Akun Siswa/Mahasiswa

**Sebelum**
- Login hanya pakai email.
- Belum ada alur registrasi mandiri siswa/mahasiswa yang membuat data + akun sekaligus.
- Belum ada pemaksaan ganti password saat login pertama.

**Sesudah**
- Login bisa pakai **Email atau NIS/NIM** + password.
- Halaman **Daftar siswa & mahasiswa** membuat data siswa dan akun login sekaligus.
- Password awal default: `sarpras123$` (tidak ditampilkan di layar; admin menyampaikan ke mahasiswa).
- Akun hasil registrasi mandiri berstatus **menunggu aktivasi admin** (bukan langsung aktif).
- Saat login pertama (password masih default), pengguna **wajib mengganti password**.
- Setelah registrasi, admin/super-admin mendapat notifikasi (lonceng + email jika SMTP aktif).

**Sebelum (Login)**

![Sebelum - Login](public/images/revisi/before-01-login.jpg)

**Sesudah (Login)**

![Sesudah - Login](public/images/revisi/after-01-login.png)

**Sesudah (Registrasi siswa/mahasiswa)**

![Sesudah - Registrasi](public/images/revisi/after-02-register.png)

---

## 2. Menu Siswa & Mahasiswa (Kelola Akun)

**Sebelum**
- Belum ada pengelolaan akun login siswa/mahasiswa dari menu Siswa & Mahasiswa.
- Reset password/aktivasi akun dilakukan manual lewat manajemen user.

**Sesudah**
- Admin bisa tambah/import data siswa; sistem **otomatis membuat akun login** (aktif, password default, wajib ganti password).
- Kolom **Akun Login** menampilkan status: Aktif / Menunggu aktivasi / Belum ada.
- Aksi per baris: **Edit**, **Reset password** (kembali ke password awal default), **Aktifkan/Nonaktifkan akun**, **Hapus**.
- Notifikasi pendaftaran baru mengarah ke menu ini.

**Sesudah (Data Siswa & Mahasiswa)**

![Sesudah - Siswa & Mahasiswa](public/images/revisi/after-04-siswa-mahasiswa.png)

**Sesudah (Tambah data + akun otomatis)**

![Sesudah - Tambah Siswa](public/images/revisi/after-05-tambah-siswa.png)

---

## 3. Unit (Pengganti Lokasi/Ruangan)

**Sebelum**
- Ada menu terpisah Lokasi dan Ruangan.
- Peminjaman memilih ruangan terpisah.

**Sesudah**
- Menu **Lokasi** dan **Ruangan** dilebur menjadi **Unit**.
- Gedung/ruangan yang dipinjam dicatat sebagai **Aset** yang memiliki Unit.
- Peminjaman memilih **aset** (termasuk ruangan/barang) yang tersedia.

**Sebelum (Lokasi)**

![Sebelum - Lokasi](public/images/revisi/before-02-lokasi.jpg)

**Sebelum (Ruangan)**

![Sebelum - Ruangan](public/images/revisi/before-03-ruangan.jpg)

**Sesudah (Unit)**

![Sesudah - Unit](public/images/revisi/after-06-unit.png)

---

## 4. Data Aset & Impor Template

**Sebelum**
- Field aset masih mengarah ke Lokasi/Ruangan lama.
- Impor aset belum memakai template model sistem yang baku.

**Sesudah**
- Aset memakai **Unit**.
- Impor aset mendukung **template Excel (.xlsx)** dan CSV sesuai model sistem (kolom: `kode_inventaris`, `nama_aset`, `kategori`, `unit`, `merek`, `model`, `nomor_seri`, `tahun_perolehan`, `tanggal_perolehan`, `nilai_perolehan`, `kondisi`, `status`, `catatan`).
- `kode_inventaris` kosong = dibuat otomatis; jika kode sudah ada = data diperbarui.
- Kategori/Unit dicocokkan berdasarkan nama di sistem.

**Sebelum (Daftar Aset)**

![Sebelum - Daftar Aset](public/images/revisi/before-04-aset.jpg)

**Sebelum (Tambah Aset)**

![Sebelum - Tambah Aset](public/images/revisi/before-05-tambah-aset.jpg)

**Sesudah (Daftar Aset)**

![Sesudah - Daftar Aset](public/images/revisi/after-07-aset.png)

---

## 5. Peminjaman (Pilih Aset / Ruangan sebagai Aset)

**Sebelum**
- Form peminjaman memilih ruangan terpisah.

**Sesudah**
- Form peminjaman memilih **aset yang tersedia** (termasuk ruangan yang didata sebagai aset).
- Jadwal bentrok tetap ditolak otomatis.

**Sebelum (Form Peminjaman)**

![Sebelum - Form Peminjaman](public/images/revisi/before-06-form-peminjaman.jpg)

**Sesudah (Form Peminjaman)**

![Sesudah - Form Peminjaman](public/images/revisi/after-08-form-peminjaman.png)

---

## 6. Ekspor Laporan (CSV / Excel / PDF)

**Sebelum**
- Ekspor laporan terbatas (CSV).

**Sesudah**
- 4 menu laporan bisa ekspor **CSV**, **Excel (.xlsx)**, dan **PDF** (cetak/PDF browser).
- Filter periode/unit/status tetap dipakai saat ekspor.

**Sebelum (Laporan Aset)**

![Sebelum - Laporan Aset](public/images/revisi/before-07-laporan-aset.jpg)

**Sesudah (Laporan Aset)**

![Sesudah - Laporan Aset](public/images/revisi/after-09-laporan-aset.png)

---

## 7. Pengaturan Profil

**Sebelum**
- Ada menu/aksi hapus akun di pengaturan profil.

**Sesudah**
- Menu hapus akun dihapus dari pengaturan profil (pengelolaan akun lewat admin/menu yang sesuai).

**Sebelum (Profil)**

![Sebelum - Profil](public/images/revisi/before-08-profil.jpg)

**Sesudah (Profil)**

![Sesudah - Profil](public/images/revisi/after-10-profil.png)

---

## 8. Keamanan / Password

**Sebelum**
- Belum ada alur paksa ganti password default untuk akun yang dibuat admin/registrasi.

**Sesudah**
- Akun baru (dibuat admin/import/registrasi) punya `must_change_password = true`.
- Saat login pertama, user diarahkan ke halaman **Ubah Password** dan tidak bisa lanjut sebelum mengganti password.

**Sesudah (Halaman Keamanan/Ubah Password)**

![Sesudah - Keamanan](public/images/revisi/after-11-keamanan.png)

---

## 9. Notifikasi Email & Real-time

- Notifikasi in-app (lonceng/database) **selalu aktif**.
- Email **opsional** lewat `.env`:
  - `SARPRAS_NOTIFY_EMAIL=true`
  - `MAIL_MAILER=smtp`
  - `MAIL_HOST=smtp.gmail.com`
  - `MAIL_PORT=587`
  - `MAIL_USERNAME=sarprasstifa@gmail.com`
  - `MAIL_PASSWORD=<Google App Password>`
  - `MAIL_FROM_ADDRESS=sarprasstifa@gmail.com`
  - `MAIL_FROM_NAME="SARPRAS STIFA"`
- Pendaftaran mandiri mengirim notifikasi ke role **admin** dan **super-admin** (email + lonceng).
- Aktivasi akun oleh admin mengirim email ke mahasiswa (tanpa password).
- Lonceng notifikasi diperbarui otomatis (polling 15 detik) + bunyi blip pelan saat ada notifikasi baru.

## 10. Hak Akses (Ringkas)

- **Mahasiswa/siswa**: lihat aset, ajukan/lihat peminjaman; tidak akses Unit, User/Role/Permission, menu admin.
- **Kaprodi**: approve + kelola aset/peminjaman sesuai unitnya.
- **Pegawai**: input/kelola aset unit sendiri.
- **Super-admin/Admin**: akses penuh sesuai kebutuhan operasional.

## Catatan Penting

- Password default akun siswa/mahasiswa: `sarpras123$` (disampaikan admin secara langsung, tidak ditampilkan di sistem).
- Akun registrasi mandiri **tidak langsung aktif** sampai admin mengaktifkan di menu Siswa & Mahasiswa.
- Untuk Gmail, `MAIL_PASSWORD` wajib memakai **Google App Password** (bukan password login biasa).
- File `.env` berisi kredensial; jangan di-commit ke repository.
