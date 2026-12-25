<?php

namespace Database\Seeders;

use App\Enums\MaintenanceFrequency;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceUrgency;
use App\Models\Asset;
use App\Models\Category;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceSchedule;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed contoh data master dan pengguna peran untuk lingkungan pengembangan.
     */
    public function run(): void
    {
        // shortcut: data contoh tidak boleh ikut terpasang di produksi
        if (app()->isProduction()) {
            return;
        }

        $categories = [];
        foreach ([
            ['Elektronik', 'Proyektor, TV, komputer, dan perangkat elektronik lainnya'],
            ['Furniture', 'Meja, kursi, lemari, dan perlengkapan ruangan'],
            ['Kendaraan', 'Kendaraan operasional organisasi'],
        ] as [$name, $description]) {
            $categories[$name] = Category::firstOrCreate(['name' => $name], ['description' => $description]);
        }

        $unitNames = [
            'RG Ketua STIFA',
            'LPM',
            'RG ARSIP LPM',
            'RG WK 1',
            'RG WK 2',
            'RG WK 3',
            'RG BAUK',
            'RG PRODI S1',
            'RG PRODI D3',
            'RG PUSAT KARIR',
            'RG BENDAHARA',
            'RG BAAK',
            'RG BAPSI',
            'RG LP2M',
            'LAB. KIMIA',
            'LAB. FARMAKOGNOSI & FITOKIMIA',
            'LAB. PENELITIAN',
            'LAB. INSTRUMEN',
            'LAB. MIKROBIOLOGI',
            'LAB. FARMASETIKA & TEKNOLOGI FARMASI',
            'LAB. STERIL',
            'LAB. FARMAKOLOGI',
            'LAB. BIOFARMASETIKA',
            'RG SATPAM',
            'KOPERASI',
            'PERPUSTAKAAN',
            'STAFF KETUA STIFA',
            'RG PRODI APOTEKER',
        ];

        $units = [];
        foreach ($unitNames as $name) {
            $units[$name] = Unit::firstOrCreate(['name' => $name]);
        }

        // [kode, nama, kategori, unit, merek, tahun, nilai perolehan, kondisi, status]
        foreach ([
            ['INV-00001', 'Proyektor Epson EB-X06', 'Elektronik', 'RG PRODI S1', 'Epson', 2023, 6500000, 'baik', 'aktif'],
            ['INV-00002', 'Proyektor Epson EB-X49', 'Elektronik', 'RG PRODI D3', 'Epson', 2024, 7500000, 'baik', 'aktif'],
            ['INV-00003', 'TV Samsung 50 Inch', 'Elektronik', 'RG BAUK', 'Samsung', 2022, 5500000, 'baik', 'aktif'],
            ['INV-00004', 'Laptop Lenovo ThinkPad T14', 'Elektronik', 'RG BAAK', 'Lenovo', 2024, 15000000, 'baik', 'aktif'],
            ['INV-00005', 'Printer HP LaserJet Pro', 'Elektronik', 'RG BENDAHARA', 'HP', 2021, 3200000, 'kurang-baik', 'aktif'],
            ['INV-00006', 'Speaker Aktif Portable', 'Elektronik', 'RG BAUK', 'Yamaha', 2020, 2800000, 'rusak', 'dalam-perbaikan'],
            ['INV-00007', 'Meja Kerja Staf', 'Furniture', 'RG BAAK', null, 2022, 1200000, 'baik', 'aktif'],
            ['INV-00008', 'Kursi Ergonomis', 'Furniture', 'RG BAAK', null, 2022, 800000, 'baik', 'aktif'],
            ['INV-00009', 'Lemari Arsip Besi', 'Furniture', 'RG ARSIP LPM', null, 2019, 1500000, 'kurang-baik', 'aktif'],
            ['INV-00010', 'Papan Tulis Whiteboard', 'Furniture', 'RG PRODI S1', null, 2018, 500000, 'rusak', 'aktif'],
            ['INV-00011', 'Motor Operasional Honda BeAT', 'Kendaraan', 'RG SATPAM', 'Honda', 2021, 18000000, 'baik', 'aktif'],
            ['INV-00012', 'Mobil Operasional Toyota Avanza', 'Kendaraan', 'RG SATPAM', 'Toyota', 2019, 210000000, 'kurang-baik', 'aktif'],
            ['INV-00013', 'Ruang Kelas A101', null, 'RG PRODI S1', null, null, null, 'baik', 'aktif'],
            ['INV-00014', 'Aula Serbaguna', null, 'RG BAUK', null, null, null, 'baik', 'aktif'],
        ] as [$code, $name, $categoryName, $unitName, $brand, $year, $cost, $condition, $status]) {
            Asset::firstOrCreate(
                ['inventory_code' => $code],
                [
                    'name' => $name,
                    'category_id' => $categoryName ? $categories[$categoryName]->id : null,
                    'unit_id' => $units[$unitName]->id,
                    'brand' => $brand,
                    'acquisition_year' => $year,
                    'acquisition_cost' => $cost,
                    'condition' => $condition,
                    'status' => $status,
                ],
            );
        }

        $users = [];

        foreach ([
            ['admin', 'Admin Sarpras'],
            ['pimpinan', 'Pimpinan'],
            ['petugas-sarpras', 'Petugas Sarpras (Waka Bid. Sarpras)'],
            ['staf', 'Staf Contoh'],
            ['dosen', 'Dosen Contoh'],
            ['mahasiswa', 'Mahasiswa Contoh'],
            ['pegawai', 'Pegawai Contoh'],
            ['petugas-teknis', 'Petugas Teknis'],
            ['auditor', 'Auditor'],
        ] as [$local, $name]) {
            $users[$local] = User::firstOrCreate(
                ['email' => "{$local}@localhost"],
                ['name' => $name, 'password' => bcrypt('password'), 'email_verified_at' => now()],
            );

            $users[$local]->assignRole($local);
        }

        $speaker = Asset::where('inventory_code', 'INV-00006')->first();
        $projector = Asset::where('inventory_code', 'INV-00002')->first();

        if ($speaker) {
            MaintenanceReport::firstOrCreate(
                [
                    'asset_id' => $speaker->id,
                    'description' => 'Speaker mengeluarkan suara pecah saat volume dinaikkan.',
                ],
                [
                    'reported_by' => $users['pegawai']->id,
                    'assigned_to' => $users['petugas-teknis']->id,
                    'urgency' => MaintenanceUrgency::High,
                    'status' => MaintenanceStatus::InProgress,
                    'started_at' => now(),
                ],
            );
        }

        if ($projector) {
            MaintenanceSchedule::firstOrCreate(
                [
                    'asset_id' => $projector->id,
                    'title' => 'Pembersihan filter proyektor',
                ],
                [
                    'assigned_to' => $users['petugas-teknis']->id,
                    'frequency' => MaintenanceFrequency::Monthly,
                    'next_due_at' => now()->addDays(5)->toDateString(),
                    'is_active' => true,
                ],
            );
        }
    }
}
