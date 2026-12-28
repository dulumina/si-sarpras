# Panduan Penggunaan SI-Sarpras

Panduan ini menjelaskan cara memakai setiap fitur aplikasi dan hak akses tiap peran. Semua tampilan pada screenshot memakai data contoh lokal.

## Daftar Isi

1. [Akses dan akun demo](#1-akses-dan-akun-demo)
2. [Hak akses tiap peran](#2-hak-akses-tiap-peran)
3. [Alur persetujuan](#3-alur-persetujuan)
4. [Panduan per peran](#4-panduan-per-peran)
5. [Langkah penggunaan per fitur](#5-langkah-penggunaan-per-fitur)
6. [Troubleshooting](#6-troubleshooting)

## 1. Akses dan akun demo di Lokal

Buka `http://127.0.0.1:8000/login` (sesuaikan dengan alamat deployment). Login bisa memakai **email atau NIS/NIM**.

**Akun demo (lokal):**

| Email | Peran | Kata sandi |
|---|---|---|
| `superadmin@localhost` | `super-admin` | `password` |
| `admin@localhost` | `admin` | `password` |
| `pimpinan@localhost` | `pimpinan` | `password` |
| `pegawai@localhost` | `pegawai` | `password` |
| `petugas-teknis@localhost` | `petugas-teknis` | `password` |
| `auditor@localhost` | `auditor` | `password` |

Akun demo dibuat oleh `DemoDataSeeder` dan **tidak dibuat di lingkungan production**. Kata sandi `password` hanya untuk uji coba lokal.

**Registrasi siswa/mahasiswa (mandiri):**
- Buka tautan **Daftar siswa & mahasiswa** di halaman login.
- Isi NIS/NIM, nama, kelas (opsional), email, dan **no. HP (wajib)**.
- Sistem membuat data siswa + akun login sekaligus dengan password awal default **`sarpras123$`**.
- Akun hasil registrasi **menunggu aktivasi admin** di menu **Siswa & Mahasiswa**. Setelah diaktifkan, admin menyampaikan password awal ke mahasiswa secara langsung.
- Saat login pertama, pengguna wajib mengganti password.

![Halaman login](public/images/panduan/01-login.jpg)
![Halaman registrasi siswa/mahasiswa](public/images/panduan/41-register.jpg)

## 2. Hak akses tiap peran

Keterangan: **L** = lihat, **T** = tambah, **U** = ubah, **H** = hapus/arsipkan, **S** = setujui/tolak, **P** = proses, **E** = ekspor, **-** = menu tidak tampil.

| Modul / menu | Super Admin | Admin IT | Pimpinan | Petugas Unit (pegawai) | Petugas Teknis | Mahasiswa |
|---|---|---|---|---|---|---|
| Dashboard | L | L | L | L | L | L |
| Data Aset | L T U H | L T U H | L | L T U (unit sendiri) | L | L |
| Kategori | L T U H | L T U H | L | L | - | - |
| Unit | L T U H | L T U H | L | L | L | - |
| Siswa & Mahasiswa | L T U H | L T U H | - | - | - | - |
| Peminjaman | L T S | L T S | L S | L T | - | L T |
| Laporan Kerusakan | L T P | L T P | L | L T | L T P | - |
| Jadwal Pemeliharaan | L T U H P | L T U H P | L | - | L P | - |
| Pengadaan | L T S | L T S | L S | L T | - | - |
| Penghapusan Aset | L T S | L T S | L S | L | - | - |
| 4 menu Laporan + CSV/Excel/PDF | L E | L E | L E | - | - | - |
| Audit Log | L | L | - | - | - | - |
| Alur Persetujuan | L U | - | - | - | - | - |
| User Management | L T U H | L T U H (assign role) | - | - | - | - |
| Role / Permissions | L T U H | - | - | - | - | - |
| Notifikasi & Pengaturan | penuh | penuh | penuh | penuh | penuh | penuh |

Catatan penting:

- Menu sidebar hanya menampilkan modul yang permission *.view*-nya dimiliki pengguna. Grup yang tidak punya satu pun menu akan hilang.
- Menu **Platform** hanya tampil untuk superadmin@localhost.
- **Auditor** memiliki hak akses yang sama dengan **Mahasiswa**; tidak bisa membuka Audit Log maupun menu Laporan.
- **Mahasiswa/siswa** hanya dapat melihat aset dan mengajukan/melihat peminjaman; tidak melihat Unit, User/Role/Permission, atau menu admin.
- **Pegawai** yang punya unit_id hanya mengelola aset unitnya sendiri.
- **Kaprodi** (bila dipakai di alur persetujuan) bertindak sesuai unitnya; super-admin/admin tetap akses semua.
- Notifikasi bisa dipakai semua pengguna yang sudah login; tidak memerlukan permission khusus.
- Isi dashboard menyesuaikan permission. Panel sarpras dan ringkasan hanya tampil bila pengguna memiliki akses ke modul terkait dan datanya tersedia.

![Dashboard superadmin](public/images/panduan/02-dashboard-superadmin.jpg)
![Dashboard admin](public/images/panduan/37-dashboard-admin.jpg)
![Dashboard pimpinan](public/images/panduan/38-dashboard-pimpinan.jpg)
![Dashboard pegawai](public/images/panduan/39-dashboard-pegawai.jpg)
![Dashboard petugas teknis](public/images/panduan/40-dashboard-petugas-teknis.jpg)

## 3. Alur persetujuan

## 3. Alur persetujuan

Alur persetujuan diambil dari tabel `approval_flows` per **modul** dan **jenis unit**. Saat modul tidak punya flow aktif, sistem memakai alur bawaan.

Jenis unit ditentukan dari flag **Unit Universitas** pada master Unit:
- Jika pengajuan melibatkan aset dari unit yang ditandai **Unit Universitas** ? pakai alur *Unit Universitas*.
- Selain itu ? pakai alur *Unit Biasa* (default).

| Modul | Unit Biasa (default) | Unit Universitas |
|---|---|---|
| Peminjaman (`loan`) | 1. Petugas Unit (`pegawai`) 2. Pimpinan Unit (`kaprodi`) 3. Pimpinan (`pimpinan`) | 1. Admin IT (`admin`) 2. Pimpinan (`pimpinan`) |
| Pengadaan (`procurement`) | 1. Pimpinan Unit (`kaprodi`) 2. Pimpinan (`pimpinan`) | 1. Admin IT (`admin`) 2. Pimpinan (`pimpinan`) |
| Penghapusan (`disposal`) | 1. Pimpinan Unit (`kaprodi`) 2. Pimpinan (`pimpinan`) | 1. Admin IT (`admin`) 2. Pimpinan (`pimpinan`) |

Langkah penting:
- Pengajuan baru masuk status `pending` di langkah 1 (snapshot langkah disimpan saat pengajuan dibuat).
- Pemeriksa yang cocok dengan role langkah aktif dapat **Setujui** atau **Tolak**.
- Jika disetujui dan masih ada langkah berikutnya, status tetap `pending` tetapi maju ke langkah berikutnya.
- Jika langkah terakhir disetujui, status menjadi `approved`. Jika ditolak, status menjadi `rejected`.
- Super Admin dapat mengubah urutan/role/judul langkah per kombinasi modul � jenis unit di menu **Alur Persetujuan**.

**Diagram alur (contoh: Peminjaman, Unit Biasa)**

```mermaid
flowchart TD
    A["Pengajuan dibuat<br/>Status: Pending"] --> B{"Langkah 1<br/>Petugas Unit (pegawai)"}
    B -- Setujui --> C{"Langkah 2<br/>Pimpinan Unit (kaprodi)"}
    B -- Tolak --> R["Ditolak"]
    C -- Setujui --> D{"Langkah 3<br/>Pimpinan"}
    C -- Tolak --> R
    D -- Setujui --> E["Disetujui"]
    D -- Tolak --> R
    E --> F["Tindak lanjut modul<br/>(serah terima / terima barang / realisasi)"]
```

**Diagram alur (contoh: Peminjaman, Unit Universitas)**

```mermaid
flowchart TD
    A["Pengajuan dibuat<br/>Status: Pending"] --> B{"Langkah 1<br/>Admin IT (admin)"}
    B -- Setujui --> C{"Langkah 2<br/>Pimpinan"}
    B -- Tolak --> R["Ditolak"]
    C -- Setujui --> E["Disetujui"]
    C -- Tolak --> R
    E --> F["Tindak lanjut modul"]
```

## 4. Panduan per peran

Bab ini menjelaskan akses tiap peran dalam bahasa sehari-hari, lalu memberi contoh skenario nyata dari login sampai selesai.

> **Dua alur yang sering tertukar:** **Pengadaan** membuat aset baru, sedangkan **Peminjaman** memakai aset yang sudah ada. Barang hasil pengadaan tidak otomatis dipinjam; setelah diterima, aset baru bisa diajukan lewat peminjaman.

### 4.1 Mahasiswa - peminjam

**Akses yang dimiliki**

- Dashboard
- **Data Aset**, **Kategori**, **Unit** — lihat saja
- **Peminjaman**, **Laporan Kerusakan**, **Jadwal Pemeliharaan**, **Pengadaan**, **Penghapusan Aset** — lihat saja
- **4 menu Laporan** + ekspor **CSV/Excel/PDF**
- **Audit Log**

**Yang tidak bisa dilakukan**

- Tidak ada tombol Tambah/Edit/Hapus/Setujui/Proses
- Tidak bisa mengajukan peminjaman, pengadaan, atau penghapusan
- Tidak bisa mengelola master data, user, atau alur persetujuan

**Contoh skenario**

1. Login sebagai `mahasiswa@localhost`, buka **Data Aset**, lalu cek proyektor mana yang masih tersedia beserta kondisinya.
2. Ruang rapat membutuhkan proyektor tambahan. Karena mahasiswa tidak bisa mengajukan pengadaan sendiri, mahasiswa meminta pegawai membuat pengajuan.
3. **Pegawai** membuka **Pengadaan → Ajukan Pengadaan**, mengisi nama usulan, alasan, dan barang, lalu klik **Kirim Usulan**.
4. **Admin** membuka detail dan klik **Setujui** (langkah 1).
5. **Pimpinan** membuka detail yang sama dan klik **Setujui** (langkah 2).
6. **Admin** klik **Terima Barang**, sehingga aset baru muncul di **Data Aset**.
7. Jika proyektor akan dipakai, **pegawai/admin** yang membuat **Ajukan Peminjaman**. Mahasiswa memantau statusnya di menu **Peminjaman**.
8. Di akhir periode, **admin/pimpinan** membuka **Audit Log** dan **Laporan** untuk memastikan setiap pengadaan dan peminjaman tercatat serta disetujui berjenjang.

### 4.2 Admin IT - pengelola operasional

**Akses yang dimiliki**

- Dashboard penuh
- **Data Aset**: tambah, edit, arsipkan, unggah foto, impor aset (template Excel/CSV), cetak label, scan QR
- **Kategori / Unit**: tambah, edit, hapus
- **Peminjaman**: ajukan, setujui/tolak, serah terima, catat pengembalian, batalkan
- **Laporan Kerusakan**: buat, tugaskan petugas, proses, selesaikan, batalkan
- **Jadwal Pemeliharaan**: buat, edit, hapus, catat realisasi
- **Pengadaan**: ajukan, setujui/tolak, terima barang
- **Penghapusan Aset**: ajukan, setujui/tolak, realisasikan
- **Alur Persetujuan** (khusus Super Admin)
- **Audit Log** dan **4 menu Laporan** + CSV

**Yang tidak bisa dilakukan**

- Menu **Role Management/Permission** dan **Alur Persetujuan** tidak tampil untuk Admin IT
- Tidak bisa mengubah alur pengadaan/penghapusan dari UI

**Contoh skenario**

1. Login sebagai `admin@localhost`. Dashboard menunjukkan ada kerusakan yang belum selesai.
2. Buka **Laporan Kerusakan**, pilih laporan berstatus menunggu, klik **Tugaskan Petugas**, pilih Petugas Teknis, lalu **Tugaskan**.
3. Buka **Peminjaman**, buka pengajuan baru, lalu klik **Setujui** (langkah 1). Setelah pimpinan menyetujui, klik **Serah Terima** dan isi **Kondisi Keluar** per barang (kondisi masuk diisi saat pengembalian).
4. Pegawai melapor membutuhkan ATK. Admin membuka **Pengadaan → Ajukan Pengadaan**.
5. Setelah pimpinan menyetujui, admin klik **Terima Barang** sehingga aset baru tercetak.
6. Sore hari, admin memeriksa **Audit Log** dan mengekspor **Laporan Aset** (CSV/Excel/PDF) untuk arsip.

### 4.3 Pimpinan — penandatangan terakhir

**Akses yang dimiliki**

- Dashboard
- **Kategori / Unit / Data Aset** — lihat saja
- **Peminjaman** — lihat + **Setujui / Tolak**
- **Laporan Kerusakan** dan **Jadwal Pemeliharaan** — lihat saja
- **Pengadaan** — lihat + **Setujui / Tolak**
- **Penghapusan Aset** — lihat + **Setujui / Tolak**
- **4 menu Laporan** + CSV

**Yang tidak bisa dilakukan**

- Tidak ada tombol tambah/edit/proses
- Tidak bisa **Terima Barang**, **Serah Terima**, **Realisasikan**, atau menugaskan petugas
- Tidak bisa membuka **Audit Log** dan **Alur Persetujuan**
- Tidak bisa mengelola User/Role/Permission

**Contoh skenario**

1. Login sebagai `pimpinan@localhost`, buka **Peminjaman**.
2. Cari pengajuan yang langkah admin sudah selesai (giliran langkah 2).
3. Buka detail. Panel **Alur Persetujuan** menunjukkan `Menunggu keputusan`, lalu klik **Setujui** dan isi catatan bila perlu.
4. Ulangi untuk **Pengadaan** dan **Penghapusan** yang menunggu giliran.
5. Buka **Rekap Kerusakan** atau **Laporan Aset**, atur filter (periode/unit/status sesuai menu), klik **Terapkan**, lalu ekspor **CSV/Excel/PDF** untuk bahan rapat.

### 4.4 Petugas Unit (pegawai) - pengelola/pemakai barang unit

**Akses yang dimiliki**

- Dashboard
- **Data Aset / Kategori / Unit** — lihat saja
- **Peminjaman**: ajukan, lihat, batalkan pengajuan sendiri
- **Laporan Kerusakan**: buat, lihat, batalkan
- **Pengadaan**: ajukan dan lihat
- **Penghapusan Aset**: lihat saja
- Tidak melihat menu **Jadwal Pemeliharaan**, **Laporan**, dan **Audit Log**

**Contoh skenario**

1. Login sebagai akun Petugas Unit (`pegawai`). Butuh laptop untuk presentasi, buka **Peminjaman → Ajukan Peminjaman**.
2. Isi keperluan, waktu mulai, dan batas kembali. Pilih aset lewat kolom `Cari dan pilih aset yang tersedia`, lalu klik **Kirim Pengajuan**.
3. Tunggu **admin** menyetujui langkah 1 dan **pimpinan** menyetujui langkah 2. Status dapat dipantau di halaman detail.
4. Setelah disetujui, admin melakukan serah terima. Setelah selesai dipakai, admin mencatat pengembalian.
5. Jika proyektor di ruangan rusak, buka **Laporan Kerusakan → Buat Laporan**, pilih aset, urgensi, deskripsi, dan foto, lalu klik **Kirim Laporan**.
6. Jika membutuhkan barang yang belum ada, buka **Pengadaan → Ajukan Pengadaan** dan tunggu persetujuan.

### 4.5 Petugas Teknis - penanganan servis

**Akses yang dimiliki**

- Dashboard
- **Data Aset** dan **Unit** — lihat saja
- **Laporan Kerusakan**: buat, lihat, **Mulai Proses**, **Selesaikan**
- **Jadwal Pemeliharaan**: lihat dan **Catat realisasi**
- Tidak melihat menu **Kategori**, **Unit**, **Peminjaman**, **Pengadaan**, **Penghapusan**, **Laporan**, dan **Audit Log**

**Contoh skenario**

1. Login sebagai akun Petugas Teknis (Petugas Teknis), buka **Laporan Kerusakan**.
2. Centang **Hanya tugas saya** agar hanya melihat laporan yang ditugaskan admin.
3. Buka satu laporan, klik **Mulai Proses**. Setelah selesai, klik **Selesaikan**, isi `Tindakan Perbaikan`, `Biaya (Rp)`, dan `Suku Cadang`, lalu **Simpan Penyelesaian**.
4. Buka **Jadwal Pemeliharaan**. Pada jadwal yang jatuh tempo, klik ikon **Catat realisasi**, isi tanggal, lalu **Simpan**.
5. Jika menemukan kerusakan baru saat servis, klik **Buat Laporan** sendiri.

### 4.6 Superadmin — pemilik sistem

**Akses yang dimiliki**

- Semua akses admin dan pimpinan
- **User Management**: buat, edit, hapus user
- **Role Management**: buat role dan atur permission
- **Permissions**: tambah permission dan **Scan** untuk membandingkan dengan kode
- **Alur Persetujuan**: ubah langkah (modul peminjaman)
- **Audit Log** dan semua laporan

**Contoh skenario**

1. Login sebagai `superadmin@localhost`. Ada pegawai baru, buka **User Management → New User**, isi nama/email/password, pilih role Petugas Unit, lalu **Create User**.
2. Untuk menyesuaikan penyetuju peminjaman, buka **Alur Persetujuan**, ubah peran/judul langkah, lalu **Simpan Alur**.
3. Setelah menambah permission baru di kode, buka **Permissions → Scan → Add all missing**.
4. Periksa **Audit Log** untuk memastikan tidak ada aktivitas mencurigakan.

### 4.7 Rantai lengkap dalam satu cerita

Contoh "mahasiswa membutuhkan barang" dari awal sampai akhir:

1. **Mahasiswa** mengecek stok di **Data Aset**.
2. **Mahasiswa** meminta **pegawai** mengajukan **Pengadaan**.
3. **Admin** menyetujui, **pimpinan** menyetujui, lalu **admin** klik **Terima Barang**.
4. Aset baru tersedia. **Pegawai** mengajukan **Peminjaman** atas aset tersebut.
5. **Admin** menyetujui, **pimpinan** menyetujui, lalu **admin** melakukan **Serah Terima**.
6. Setelah dipakai, **admin** mencatat **Kembalikan**.
7. **Admin/pimpinan** memeriksa **Audit Log** dan **Laporan** sebagai bukti.

Setiap perpindahan status memiliki aktor berbeda. Tombol hanya muncul jika status dan permission cocok; tombol yang tidak terlihat berarti belum giliran atau bukan hak pengguna tersebut.

## 5. Langkah penggunaan per fitur

### 5.1 Login dan dashboard

1. Masukkan email dan kata sandi, lalu klik **Log in**.
2. Dashboard menampilkan sapaan `Welcome back, {nama}`, panel **Ringkasan Sarpras**, serta panel `Your access`, `Quick actions`, dan `Session`. Kartu statistik platform dan panel `Newest users` hanya muncul untuk superadmin.
3. Gunakan **View all** untuk membuka daftar terkait, atau **Refresh dashboard** untuk memuat ulang ringkasan.
4. Quick actions superadmin: **Manage users**, **Manage roles**, **Manage permissions**. Untuk peran lain (termasuk admin): **Profile settings**, **Security settings**.

### 5.2 Kategori dan unit

Keduanya mengikuti pola yang sama:

1. Buka menu **Kategori** atau **Unit**.
2. Klik **Kategori Baru** / **Unit Baru**.
3. Isi field yang wajib (`Nama Kategori` atau `Nama Unit`), lalu klik **Simpan Kategori** / **Simpan Unit**.
4. Untuk mengubah, buka dropdown **Aksi** → **Edit**, ubah data, lalu klik **Simpan Perubahan**.
5. Untuk menghapus, dropdown **Aksi** → **Hapus**, lalu konfirmasi **Ya** pada modal.

Unit dipakai sebagai pengganti Lokasi/Ruangan. Aset/ruangan yang bisa dipinjam dicatat sebagai **Data Aset** dan diberi Unit. Pencarian memakai placeholder `Cari kategori...` atau `Cari unit...`.

![Kategori](public/images/panduan/06-kategori.jpg)
![Unit](public/images/panduan/07-lokasi.jpg)

### 5.3 Data aset

**Menambah aset**

1. Buka **Data Aset**, klik **Aset Baru**.
2. Isi `Kode Inventaris` dan `Nama Aset` (wajib), serta `Kategori`, `Unit`, `Merek`, `Model`, `Nomor Seri`, `Tahun Perolehan`, `Tanggal Perolehan`, `Nilai Perolehan (Rp)`, `Kondisi Fisik`, `Status Operasional`, dan `Catatan`.
3. Klik **Simpan Aset**.

`Kondisi fisik` (keadaan barang) berbeda dari `status operasional` (posisi proses aset).

**Melihat dan memelihara aset**

1. Pada daftar, gunakan filter `Kategori`, `Unit`, `Kondisi`, `Status`, atau kolom pencarian `Cari kode, nama, merek, atau nomor seri...`.
2. Untuk input massal, klik **Impor Aset** -> unduh **Template Excel** -> isi file -> unggah kembali (`.xlsx`/`.csv`). Kolom wajib: `kode_inventaris`, `nama_aset`, `kondisi`, `status`. Kategori/Unit harus cocok dengan nama di sistem.
2. Dropdown **Aksi** berisi **Detail**, **Edit**, dan **Arsipkan** (konfirmasi **Ya**).
3. Di halaman detail tersedia tombol **Edit Aset**, **Unggah Foto**, **Cetak Label**, **Unduh PNG**, dan **Kembali ke Daftar Aset**.
4. Panel detail memuat `Identitas aset`, `Label QR`, `Spesifikasi dan perolehan`, `Foto aset`, `Catatan`, `Riwayat perawatan` (laporan kerusakan dan jadwal pemeliharaan), serta `Riwayat perubahan`. Untuk unggah foto, klik **Unggah Foto** lalu pilih file gambar (izin: `asset.edit`).

**Scan QR**

1. Di halaman **Data Aset**, klik **Scan Kode**.
2. Arahkan kamera ke QR pada label aset, atau pada modal `Cari aset berdasarkan kode` isi kode manual pada placeholder `Contoh: INV-00042` lalu klik **Buka Aset**.
3. Label QR berisi URL lengkap; scanner menormalisasi URL tersebut menjadi kode inventaris, jadi mengetik `INV-00042` langsung juga berhasil.

Kamera hanya bekerja di *secure context* (`https://` atau `http://localhost`). Jika memakai domain lokal seperti `http://si-sarpras.test`, gunakan input manual atau aktifkan HTTPS.

![Modal scan kode](public/images/panduan/36-scan-kode.jpg)
![Daftar aset](public/images/panduan/03-data-aset.jpg)
![Detail aset](public/images/panduan/04-detail-aset.jpg)
![Form tambah aset](public/images/panduan/05-tambah-aset.jpg)

### 5.4 Peminjaman

**Mengajukan (pegawai/admin)**

1. Buka **Peminjaman**, klik **Ajukan Peminjaman**.
2. Isi `Keperluan`, `Waktu Mulai`, dan `Batas Pengembalian` dengan format `YYYY-MM-DD HH:mm`.
3. Pilih minimal satu `Aset` lewat kolom pencarian aset yang tersedia (termasuk ruangan yang dicatat sebagai aset).
4. Klik **Kirim Pengajuan**. Jadwal yang bertabrakan akan ditolak otomatis.

**Memproses (admin/pimpinan)**

1. Buka detail pengajuan lewat tombol mata pada daftar.
2. Pada langkah Anda, klik **Setujui** atau **Tolak**, isi `Catatan keputusan (opsional)` bila perlu, lalu konfirmasi.
3. Setelah lengkap disetujui, admin melakukan **Serah Terima** (modal `Serah terima aset` -> isi **Kondisi Keluar** per barang -> **Ya**). Saat pengembalian, isi **Kondisi Masuk** per barang.
4. Saat dikembalikan, klik **Kembalikan**, isi `Kondisi saat kembali` pada modal `Catat pengembalian`, lalu **Simpan Pengembalian**.
5. Pemilik pengajuan bisa **Batalkan** saat status masih `Menunggu Persetujuan` (modal → **Ya**).

Filter daftar: `Status` dan pencarian `Cari keperluan...`.

**Diagram alur peminjaman**

```mermaid
flowchart TD
    subgraph PEL["Pegawai / Admin"]
        L1["Ajukan peminjaman"]
        L9["Batalkan pengajuan"]
    end
    subgraph ADM["Admin Sarpras"]
        L2["Verifikasi (langkah 1)"]
        L6["Serah Terima"]
        L7["Kembalikan + catat kondisi"]
    end
    subgraph PIM["Pimpinan"]
        L3["Persetujuan (langkah 2)"]
    end
    subgraph ST["Status peminjaman"]
        P1["Menunggu Persetujuan"]
        P2["Disetujui"]
        P3["Sedang Dipinjam"]
        P4["Dikembalikan"]
        P5["Ditolak"]
        P6["Dibatalkan"]
    end
    subgraph ASET["Status aset"]
        A1["Aktif"]
        A2["Dipinjam"]
    end
    L1 --> P1
    P1 --> L2
    L2 -- Setujui --> L3
    L2 -- Tolak --> P5
    L3 -- Setujui --> P2
    L3 -- Tolak --> P5
    P1 -- batal --> L9 --> P6
    P2 --> L6 --> P3
    P3 --> L7 --> P4
    A1 --> L6 --> A2
    A2 --> L7 --> A1
```

![Daftar peminjaman](public/images/panduan/09-peminjaman.jpg)
![Form pengajuan peminjaman](public/images/panduan/10-tambah-peminjaman.jpg)
![Peminjaman menunggu admin](public/images/panduan/11-peminjaman-pending-admin.jpg)
![Peminjaman menunggu pimpinan](public/images/panduan/12-peminjaman-pending-pimpinan.jpg)

### 5.5 Laporan kerusakan

1. Buka **Laporan Kerusakan**, klik **Buat Laporan**.
2. Pilih `Aset`, `Tingkat Urgensi`, isi `Deskripsi Kerusakan`, dan opsional `Foto Lampiran` lewat **Pilih Foto** (maks. 2 MB). Klik **Kirim Laporan**.
3. Admin menugaskan petugas lewat **Tugaskan Petugas** (modal `Tugaskan petugas teknis` → **Tugaskan**).
4. Petugas teknis klik **Mulai Proses** saat status `menunggu`, lalu **Selesaikan**. Isi `Tindakan Perbaikan` (wajib), `Biaya (Rp)`, dan `Suku Cadang`, lalu **Simpan Penyelesaian**.
5. **Batalkan** tersedia untuk pelapor (permission `maintenance-report.cancel`).
6. Filter daftar: `Status`, `Urgensi`, checkbox `Hanya tugas saya` (petugas), dan pencarian `Cari aset atau deskripsi...`.

**Diagram alur laporan kerusakan**

```mermaid
flowchart TD
    subgraph PEL["Pegawai / Admin / Teknisi (pelapor)"]
        R1["Buat laporan kerusakan"]
        R9["Batalkan (hanya saat Menunggu)"]
    end
    subgraph ADM["Admin Sarpras"]
        R2["Tugaskan petugas teknis"]
        R5["Selesaikan / Batalkan"]
    end
    subgraph TEK["Petugas Teknis"]
        R3["Mulai proses"]
        R4["Isi tindakan, biaya, suku cadang"]
    end
    subgraph ST["Status laporan"]
        M1["Menunggu"]
        M2["Dalam Proses"]
        M3["Selesai"]
        M4["Dibatalkan"]
    end
    subgraph ASET["Status aset"]
        A1["Aktif"]
        A2["Dalam Perbaikan"]
    end
    R1 --> M1 --> R2 --> R3 --> M2 --> R4 --> R5
    R5 --> M3
    R5 -.-> M4
    M1 -.-> R9 --> M4
    A1 -- laporan baru --> A2
    M3 -- tidak ada laporan terbuka --> A1
    M4 -- tidak ada laporan terbuka --> A1
```

![Daftar laporan kerusakan](public/images/panduan/19-laporan-kerusakan.jpg)
![Form laporan kerusakan](public/images/panduan/20-tambah-laporan-kerusakan.jpg)
![Detail laporan kerusakan](public/images/panduan/21-detail-laporan-kerusakan.jpg)

### 5.6 Jadwal pemeliharaan

1. Buka **Jadwal Pemeliharaan**, klik **Buat Jadwal**.
2. Isi `Aset`, `Nama Kegiatan`, `Frekuensi`, dan `Tanggal Jatuh Tempo Berikutnya`. Opsional: `Deskripsi`, `Petugas Penanggung Jawab`, dan sakelar `Aktif`. Klik **Simpan Jadwal**.
3. Gunakan ikon **Catat realisasi** untuk mencatat tanggal realisasi (petugas teknis/admin), **Edit** untuk mengubah, dan **Hapus** untuk menghapus.
4. Status jadwal: `Terjadwal`, `Jatuh Tempo`, `Terlambat`, `Nonaktif`.

![Daftar jadwal pemeliharaan](public/images/panduan/22-jadwal-pemeliharaan.jpg)
![Form jadwal pemeliharaan](public/images/panduan/23-tambah-jadwal-pemeliharaan.jpg)

### 5.7 Pengadaan

1. Buka **Pengadaan**, klik **Ajukan Pengadaan**.
2. Isi `Nama Usulan` dan `Alasan / Dasar Usulan`.
3. Isi minimal satu barang: `Nama Barang`, `Jumlah`, `Kategori Aset`, `Lokasi Aset`, `Estimasi Harga Satuan`, `Catatan`. Tambah barang dengan **Tambah Barang**.
4. Klik **Kirim Usulan**. Jumlah barang menentukan banyaknya aset yang dibuat saat penerimaan.
5. Admin → pimpinan menyetujui lewat tombol **Setujui** / **Tolak** dengan `Catatan keputusan (opsional)`.
6. Setelah disetujui, admin klik **Terima Barang** (modal konfirmasi → **Ya**).

Filter: `Status` dan `Cari usulan...`.

![Daftar pengadaan](public/images/panduan/13-pengadaan.jpg)
![Form pengadaan](public/images/panduan/14-tambah-pengadaan.jpg)
![Detail pengadaan](public/images/panduan/15-detail-pengadaan.jpg)

### 5.8 Penghapusan aset

1. Buka **Penghapusan Aset**, klik **Ajukan Penghapusan**.
2. Pilih `Aset`, isi `Alasan Penghapusan`, dan opsional `Bukti Pendukung` lewat **Pilih Berkas** (foto/PDF, maks. 4 MB). Klik **Kirim Usulan**.
3. Admin → pimpinan menyetujui lewat **Setujui** / **Tolak**.
4. Setelah disetujui, admin klik **Realisasikan**. Isi `Metode` (`Dijual` / `Dihibahkan` / `Dimusnahkan`), `Tanggal Realisasi`, dan opsional `Dokumen`, lalu **Simpan**.

Filter: `Status` dan `Cari alasan...`.

![Daftar penghapusan](public/images/panduan/16-penghapusan.jpg)
![Form penghapusan](public/images/panduan/17-tambah-penghapusan.jpg)
![Detail penghapusan](public/images/panduan/18-detail-penghapusan.jpg)

### 5.9 Laporan dan ekspor

Semua halaman laporan memiliki tombol **Terapkan** setelah mengubah filter.

| Menu | Filter | Ekspor |
|---|---|---|
| Riwayat Peminjaman | `Dari`, `Sampai`, `Status`, `Hanya terlambat` | **CSV / Excel / PDF** |
| Rekap Kerusakan | `Dari`, `Sampai`, `Unit`, `Status` | **CSV / Excel / PDF** |
| Pengadaan & Penghapusan | `Dari`, `Sampai` | **CSV / Excel / PDF** (per modul) |
| Laporan Aset | `Kategori`, `Unit`, `Kondisi`, `Status` | **CSV / Excel / PDF** |

Card ringkasan: `Total Peminjaman`, `Terlambat`, `Sedang Dipinjam`, `Total Item`; `Aset Rusak (Unik)`, `Total Laporan`, `Belum Selesai`, `Total Biaya`; `Total Pengadaan`, `Barang Diterima`, `Estimasi Biaya`, `Total Penghapusan`, `Penghapusan Selesai`. Laporan aset juga menyoroti `Aset Tanpa Kode` dan `Aset Tanpa Foto`. Rekap kerusakan menampilkan rekap per Unit dan per Kategori.

![Riwayat peminjaman](public/images/panduan/24-laporan-peminjaman.jpg)
![Rekap kerusakan](public/images/panduan/25-rekap-kerusakan.jpg)
![Pengadaan & penghapusan](public/images/panduan/26-pengadaan-penghapusan.jpg)
![Laporan aset](public/images/panduan/27-laporan-aset.jpg)

### 5.10 Audit Log

Halaman **Audit Log** bersifat read-only. Filter `Pengguna` (`Semua pengguna`), `Dari`, `Sampai`, dan pencarian `Cari ringkasan atau nama pengguna...`, lalu **Terapkan**. Aktivitas tanpa aktor ditampilkan sebagai `Sistem`.

![Audit log](public/images/panduan/28-audit-log.jpg)

### 5.11 Alur Persetujuan (admin/superadmin)

1. Buka **Alur Persetujuan**.
2. Ubah `Nama Alur` bila perlu.
3. Atur tiap langkah: pilih peran pada `Pilih peran pemeriksa` dan isi `Judul langkah, mis. Verifikasi Admin Sarpras`.
4. Tambah langkah dengan **Tambah Langkah**, hapus dengan ikon hapus (nonaktif jika hanya satu langkah).
5. Klik **Simpan Alur**. Langkah dievaluasi berurutan.

![Alur persetujuan](public/images/panduan/29-alur-persetujuan.jpg)

### 5.12 Manajemen platform (superadmin)

- **User Management**: **New User** → isi `Name`, `Email`, `Password`, `Confirm Password`, `Roles` → **Create User**. Edit lewat dropdown **Edit** → **Save Changes**; hapus lewat **Delete** → konfirmasi **Yes**.
- **Role Management**: **New Role** → isi `Role Name`, centang permission (tersedia **Select all**, **Clear**, `Select group`) → **Create Role**. Role `super-admin` tidak bisa dihapus/diubah namanya.
- **Permissions**: **New Permission** → isi `Permission Name` (contoh `posts.create`) → **Create Permission**. Tombol **Scan** membuka `Permission Scanner` untuk membandingkan permission di database dengan kode; tersedia **Add all missing (n)** dan **Add** per baris.

![User management](public/images/panduan/30-user-management.jpg)
![Role management](public/images/panduan/31-role-management.jpg)
![Permissions](public/images/panduan/32-permissions.jpg)

### 5.13 Pengaturan akun

- **Profile Information**: ubah Name dan Email Address, lalu **Save Changes**. Jika email belum terverifikasi, tersedia tautan Click here to resend the verification email.
- **Security settings**: ubah Current Password, New Password, Confirm Password -> **Update Password**. Bagian Two-Factor Authentication menyediakan **Enable 2FA** / **Continue Setup**, **Disable 2FA**, **View**/**Hide recovery codes**, dan **Regenerate codes**.
- **Appearance settings**: pilih Light, Dark, atau System, lalu warna Indigo sampai Gold. Perubahan langsung diterapkan.
- **Password pertama kali**: akun yang dibuat admin/import atau hasil registrasi mandiri memakai password awal default. Saat login pertama, pengguna diarahkan ke halaman ubah password sebelum bisa masuk ke dashboard.

Menu pengaturan dibuka dari dropdown nama pengguna -> **Settings**, berisi **Profile**, **Security**, dan **Appearance**.

![Profil](public/images/panduan/33-pengaturan-profil.jpg)
![Keamanan](public/images/panduan/34-pengaturan-keamanan.jpg)
![Tampilan](public/images/panduan/35-pengaturan-tampilan.jpg)

### 5.14 Siswa & Mahasiswa (kelola akun)

Menu ini dipakai admin untuk mengelola data siswa/mahasiswa sekaligus akun loginnya.

1. Buka **Siswa & Mahasiswa**.
2. Klik **Tambah Data** untuk membuat data siswa + akun login otomatis. Email wajib diisi.
3. Klik **Import CSV** untuk impor massal. Kolom wajib: student_number, 
ame, email, phone (template CSV tersedia di halaman import).
4. Pada tabel, kolom **Akun Login** menunjukkan status akun (Aktif, Menunggu aktivasi, atau Belum ada).
5. Dari menu aksi baris (ikon titik tiga):
   - **Edit**: ubah data siswa.
   - **Reset password**: kembalikan password ke default sarpras123$ dan paksa ganti password saat login berikutnya.
   - **Aktifkan akun / Nonaktifkan akun**: mengizinkan atau memblokir login.
   - **Hapus**: hapus data siswa dan akun login terkait.

Catatan:
- Password default tidak ditampilkan di sistem; admin menyampaikan ke mahasiswa secara langsung.
- Akun hasil registrasi mandiri masuk sebagai **Menunggu aktivasi** sampai admin mengaktifkannya.
- Pendaftaran mandiri mengirim notifikasi ke admin/super-admin (lonceng, dan email jika SMTP aktif).
- Nomor HP wajib diisi saat registrasi, tambah/edit siswa, dan import CSV.

![Data Siswa & Mahasiswa](public/images/panduan/42-siswa-mahasiswa.jpg)

## 6. Troubleshooting

| Masalah | Penanganan |
|---|---|
| Tombol **Scan Kode** tidak menyalakan kamera | Kamera hanya jalan di `https://` atau `http://localhost`. Pakai input kode manual di modal atau aktifkan HTTPS. |
| Scan QR menampilkan URL penuh bukan kode | Normal. Label QR memang berisi URL; scanner menormalisasi URL menjadi kode inventaris. Input manual `INV-00042` tetap diterima. |
| Menu berubah setelah mengubah role | Jalankan `php artisan permission:cache-reset`, lalu logout/login ulang. |
| Menu Platform/Role/Permission/Alur Persetujuan tidak muncul di akun Admin IT | Normal. Fitur sensitif ini hanya untuk Super Admin. Admin IT tetap bisa kelola User Management. |
| Alur tidak sesuai harapan | Cek menu **Alur Persetujuan** (super-admin): pastikan memilih kombinasi **Modul** + **Jenis Unit** yang benar. Jenis unit ditentukan oleh flag Unit Universitas pada master Unit. |
| Ikon tab masih Laravel | Periksa `public/favicon.ico` dan `public/apple-touch-icon.png` di server. Nilai `.env` hanya memengaruhi judul tab (`VITE_APP_NAME`), bukan ikon. |
| Filter laporan tidak berubah | Klik tombol **Terapkan** setelah mengubah filter. |
| Data tampilan kosong di dashboard | Panel hanya tampil bila pengguna memiliki permission dan datanya tersedia. |
| Email notifikasi tidak terkirim | Pastikan SARPRAS_NOTIFY_EMAIL=true dan MAIL_* benar. Untuk Gmail wajib pakai **App Password** (bukan password akun biasa), lalu jalankan php artisan config:clear. |
| Akun mahasiswa belum bisa login setelah daftar | Akun registrasi mandiri berstatus menunggu aktivasi. Admin harus mengaktifkan di menu **Siswa & Mahasiswa**. |
| Login pertama diminta ganti password | Normal. Akun baru memakai password awal default sarpras123$; setelah aktif, pengguna wajib mengganti password saat login pertama. |

## Catatan Teknis

- Zona waktu aplikasi diatur lewat APP_TIMEZONE di .env (contoh Palu/WITA: Asia/Makassar). Setelah mengubah timezone, jalankan php artisan config:clear jika perlu.
- Notifikasi in-app (lonceng) selalu aktif. Email opsional: set SARPRAS_NOTIFY_EMAIL=true dan isi konfigurasi MAIL_* di .env. Untuk Gmail gunakan App Password.
- Password awal default akun siswa/mahasiswa: sarpras123$ (tidak ditampilkan di UI; admin menyampaikan langsung). Akun baru wajib ganti password saat login pertama.
- Registrasi mandiri membuat akun berstatus menunggu aktivasi; admin mengaktifkan dari menu **Siswa & Mahasiswa**.

## 7. Revisi terbaru (perbaikan paket)

Bagian ini merangkum perbaikan yang baru diterapkan. Gambar *before* bisa diisi screenshot kondisi lama; gambar *after* diisi screenshot kondisi baru (placeholder sudah disediakan di public/images/panduan/revisi/).

### 7.1 Gating aksi UI sesuai hak akses
- Tombol aksi (tambah/edit/hapus/scan/ekspor/dll.) disembunyikan bila pengguna tidak punya permission; route backend tetap dilindungi middleware can:.

| Before | After |
|---|---|
| ![Before gating aksi](public/images/panduan/revisi/before-gating-aksi.svg) | ![After gating aksi](public/images/panduan/revisi/after-gating-aksi.png) |

### 7.2 Alur persetujuan 6 kombinasi (modul � jenis unit)
- Super Admin dapat mengatur alur per modul dan jenis unit (Unit Biasa / Unit Universitas).
- Unit punya flag **Unit Universitas** (beda alur saja, akses data tetap sama).

| Before | After |
|---|---|
| ![Before alur persetujuan](public/images/panduan/revisi/before-alur-persetujuan.svg) | ![After alur persetujuan](public/images/panduan/revisi/after-alur-persetujuan.png) |

### 7.3 Nilai aset hanya di ekspor laporan
- Kolom Nilai/Nilai Perolehan ditampilkan pada file ekspor laporan aset (CSV/XLSX/PDF), bukan di tabel web laporan.

| Before | After |
|---|---|
| ![Before nilai laporan](public/images/panduan/revisi/before-nilai-laporan.svg) | ![After nilai laporan](public/images/panduan/revisi/after-nilai-laporan.png) |

### 7.4 Nomor HP wajib (siswa/registrasi/import)
- No. HP wajib pada tambah/edit siswa, registrasi mandiri, dan import CSV siswa.

| Before | After |
|---|---|
| ![Before phone siswa](public/images/panduan/revisi/before-phone-siswa.svg) | ![After phone siswa](public/images/panduan/revisi/after-phone-siswa.png) |

### 7.5 Atribut tambahan per kategori aset
- Kategori Tanah/Lahan, Bangunan/Gedung, Ruangan punya field tambahan opsional (disimpan di atribut aset). Kategori dibuat/diatur lewat menu Kategori.

| Before | After |
|---|---|
| ![Before atribut aset](public/images/panduan/revisi/before-atribut-aset.svg) | ![After atribut aset](public/images/panduan/revisi/after-atribut-aset.png) |

### 7.6 Notifikasi & konfirmasi aktivasi akun
- Registrasi mandiri siswa mengirim notifikasi in-app ke admin/super-admin (lonceng). Email aktual hanya terkirim jika SMTP aktif (SARPRAS_NOTIFY_EMAIL=true dan MAIL_* benar).
- Screenshot notifikasi in-app (nyata) dan wadah untuk konfirmasi email/aktivasi (ganti dengan screenshot asli):

| Tampilan notifikasi in-app | Konfirmasi/aktivasi akun (email atau UI) |
|---|---|
| ![Notifikasi in-app](public/images/panduan/revisi/notifikasi-inapp.png) | ![Konfirmasi aktivasi akun](public/images/panduan/revisi/konfirmasi-aktivasi-akun.svg) |

