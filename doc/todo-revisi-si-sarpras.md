# TODO Revisi SI-Sarpras

> Salinan repo. Update terakhir: 2026-12-23. `[x]` selesai, `[~]` sebagian/mitigasi, `[ ]` belum.

## Keputusan terkunci
- [x] Q1 (Master Data): `Kategori` + `Unit`. Menu Lokasi dilebur ke Unit. Gedung yang bisa dipinjam masuk sebagai Aset.
- [x] Q2 (Ruangan): Menu Ruangan dihapus/dilebur ke Unit/Aset. Ruangan yang bisa dipinjam dicatat sebagai Aset; peminjaman ruangan ikut alur peminjaman aset.

## Keputusan diparkir (pilih sebelum eksekusi bagian ini)
- [ ] D3 Inventarisasi Aset / Laporan Kerusakan:
  - Opsi 1: perkuat "Laporan Kerusakan" (filter periode/unit + rekap semester, fokus riwayat kerusakan). (paling ringan)
  - Opsi 2: ubah nama jadi "Inventarisasi Aset" tapi isi tetap riwayat kerusakan.
  - Opsi 3: modul Inventarisasi Aset penuh (sesi cek semua aset per periode).
- [ ] D4 Role/scope: role `mahasiswa` (R13), role/scope `kaprodi` per unit (R7/R14), pegawai input aset sendiri (R3/R4), alur persetujuan barang milik prodi.
- [ ] D5 Bug/export detail: R6 notifikasi email (channel/config), R12 reproduksi waktu peminjaman, R15 format export (PDF + .xlsx/CSV).

## P1 - Utama: Lebur Lokasi/Ruangan -> Unit + Aset
- [x] P1.1 Skema Unit: migrasi `units` (name, code opsional, is_active). Relasi `assets.unit_id`. Migrasi FK lama (`assets.location_id`, `rooms.location_id`) aman. _(migrasi `2026_12_23_113202_create_units_table`)_
- [x] P1.2 Migrasi data Lokasi/Ruangan: pindahkan `locations` existing ke `units`; jangan orphan FK. Backup DB sebelum migrate. _(migrasi `2026_12_23_113235...`; DB nyata sempat partial lalu diperbaiki manual)_
- [x] P1.3 Ruangan pinjam -> Aset: ruangan yang bisa dipinjam jadi record Aset (kategori Gedung/Ruangan). Migrasikan `loan_items.room_id` ke `asset_id` agar riwayat peminjaman tetap utuh.
- [x] P1.4 CRUD Unit: permission `unit.view/create/edit/delete` (seeder idempotent), controller/request, halaman Inertia (pola Kategori), route + sidebar Master Data (`Kategori`, `Unit`).
- [x] P1.5 Hapus/rapikan menu lama: lepas Lokasi/Ruangan dari sidebar/route/UI; update form aset (pilih Unit), filter/list/detail aset, peminjaman, laporan, dashboard. Redirect/bersihkan referensi `location/room`.
- [x] P1.6 Seeder/data awal Unit: 28 nama unit dari sheet `Unit` (`doc/Aset dan unit STIFA.xlsx`) dimasukkan ke DB nyata; 4 unit lama bekas lokasi (`Gedung A/B/Gudang Sarpras`) sudah dipetakan ke unit baru lalu dihapus (aset dummy direassign: 1->RG BAAK, 2->RG BAPSI, 3->RG Ketua STIFA, 4->RG BAUK). Demo seeder disesuaikan.

## P2 - Inventarisasi / Riwayat Kerusakan (belakangan, setelah D3)
- [x] P2.1 Terapkan opsi D3 terpilih. _(Opsi 1: perkuat laporan kerusakan, tanpa modul inventarisasi penuh)_
- [x] P2.2 Riwayat kerusakan filter rentang waktu (bulan/triwulan/semester) + per Unit. _(filter periode + Unit + status)_
- [x] P2.3 Rekap laporan periode: jumlah aset rusak per unit/periode + ekspor PDF/Excel. _(aset rusak unik + rekap per Unit/Kategori; ekspor ikut filter)_

## P3 - Bug fix (paralel, kecil)
- [x] P3.1 (R1/R8) Foto/lampiran. _(fallback "Buka berkas" ditambah; tombol unggah foto aset diperbaiki agar bisa diklik; unggah foto kerusakan & tampilan dikonfirmasi user)_
- [x] P3.2 (R11) Peminjaman: isi `condition_out` saat serah terima (form input + simpan di handover) dan label jelas "Kondisi Keluar/Masuk". _(modal serah terima + simpan `condition_out`)_
- [x] P3.3 (R12) Waktu peminjaman/persetujuan. _(timezone via `APP_TIMEZONE`; instalasi Palu pakai `Asia/Makassar`/WITA; dikonfirmasi user)_
- [x] P3.4 (R9/R10) Aset status "Dihapus" membingungkan: perjelas "Arsipkan" vs "Penghapusan Aset (status Dihapus)", atur visibilitas/filter default. _(label enum jadi Diarsipkan, teks disposal dirapikan; nilai enum/DB tetap `dihapus`)_
- [x] P3.5 (R4) Upload foto aset: pastikan UX/permission jelas (saat ini tergantung `asset.edit`). _(tombol upload hanya tampil untuk izin edit; user tanpa izin mendapat pesan jelas)_

## P4 - Ekspor & notifikasi
- [x] P4.1 (R5/R15) Ekspor laporan PDF + Excel (.xlsx) untuk 4 laporan + filter periode. _(CSV/XLSX unduhan + PDF via halaman cetak/print-to-PDF browser; tanpa dependency baru)_
- [x] P4.2 (R6) Notifikasi email opsional (config), channel database tetap ada. _(`SARPRAS_NOTIFY_EMAIL` default false; `toMail()` generik di `SarprasNotification`)_

## P5 - Unit/approval lanjutan (setelah D4) — disimpan untuk teman (beri opsi sebelum proses)
- [x] P5.1 (R13) Role `mahasiswa` + matriks permission (opsi A: lihat aset, ajukan pinjam; tanpa akses Unit), akun otomatis saat admin tambah/import siswa (email wajib, password default `sarpras123$`, langsung aktif, wajib ganti password login pertama), registrasi mandiri buat data siswa+akun sekaligus (menunggu aktivasi admin di menu Siswa & Mahasiswa, notif email/db ke admin & super-admin), kelola akun (reset password/aktifkan-nonaktifkan) dari menu Siswa & Mahasiswa, demo seeder & test. _(alur verifikasi NIS lama diganti; akun demo mahasiswa lama dihapus)_
- [x] P5.2 (R7/R14/R16) Role/scope `kaprodi` terikat unit (opsi B: approve + kelola aset unitnya); daftar/detail/kelola aset & peminjaman dibatasi ke unit aset, notifikasi langkah `kaprodi` hanya ke kaprodi unit terkait; `super-admin`/`admin` tetap akses semua.
- [x] P5.3 (R3) Pegawai hanya input/kelola aset unit sendiri (opsi B) + permission `asset.create`/`asset.edit`; form Unit dikunci ke unit pengguna, import aset unit lain ditolak.

## P6 - Import & backlog
- [x] P6.1 (R2) Template import aset berbasis model sistem. _(template XLSX + impor CSV/XLSX; kolom sesuai model; kategori/unit dicocokkan nama; `kode_inventaris` jadi kunci update)_
- [x] P6.2 (Backlog) Kategori aset `Tanah, Bangunan, Peralatan, Perabot` ditambahkan lewat data migration idempoten (berlaku juga di produksi).

## P7 - Penutup
- [x] P7.1 Update `PANDUAN_PENGGUNAAN.md` + screenshot terdampak. _(juga dibuat `LAPORAN_REVISI_SI-SARPRAS.md` dengan perbandingan before/after)_
- [x] P7.2 Test terdampak/regression (241 passed), `vendor/bin/pint --dirty --format agent`, `npm run build`.

## Catatan
- Sumber: `doc/REVISI SISTEM SARPTAS.docx`, `doc/Aset dan unit STIFA.xlsx`.
- Sheet `Unit` (28 nama) = kandidat data awal Unit. Sheet `Aset 2025` = acuan template import saja, jangan di-seed.
- P1 menyentuh FK/data existing: butuh backup DB sebelum migrate di lingkungan nyata.
