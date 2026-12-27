<?php

namespace Database\Seeders;

use App\Models\ApprovalFlow;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            'admin.access',
            'user.view', 'user.create', 'user.edit', 'user.delete',
            'role.view', 'role.create', 'role.edit', 'role.delete',
            'permission.view', 'permission.create', 'permission.edit', 'permission.delete',
            'permission.scan', 'permission.store-bulk',
            'category.view', 'category.create', 'category.edit', 'category.delete',
            'unit.view', 'unit.create', 'unit.edit', 'unit.delete',
            'asset.view', 'asset.create', 'asset.edit', 'asset.delete', 'asset.scan',
            'imag.create', 'imag.delete',
            'student.view', 'student.create', 'student.edit', 'student.delete',
            'loan.view', 'loan.create', 'loan.approve',
            'loan.handover', 'loan.reject', 'loan.return', 'loan.cancel',
            'notification.delete', 'notification.mark-read', 'notification.mark-all-read',
            'approval-flow.edit', 'approval_flow.edit',
            'maintenance-report.view', 'maintenance-report.create', 'maintenance-report.assign',
            'maintenance-report.process', 'maintenance-report.cancel',
            'maintenance-schedule.view', 'maintenance-schedule.create', 'maintenance-schedule.edit',
            'maintenance-schedule.delete', 'maintenance-schedule.execute',
            'procurement.view', 'procurement.create', 'procurement.approve', 'procurement.receive',
            'disposal.view', 'disposal.create', 'disposal.approve', 'disposal.complete',
            'audit-log.view', 'report.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles and assign permissions
        $role = Role::firstOrCreate(['name' => 'super-admin']);
        $role->givePermissionTo(Permission::all());

        // Admin IT: kelola operasional & user, tanpa ubah role/permission/alur sensitif.
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $adminRole->syncPermissions(
            collect($permissions)
                ->reject(fn (string $name) => str_starts_with($name, 'role.')
                    || str_starts_with($name, 'permission.')
                    || in_array($name, ['approval-flow.edit', 'approval_flow.edit'], true))
                ->all(),
        );

        $auditorRole = Role::firstOrCreate(['name' => 'auditor']);
        $auditorRole->givePermissionTo(
            collect($permissions)->filter(fn (string $name) => str_ends_with($name, '.view'))->all(),
        );

        $approverRole = Role::firstOrCreate(['name' => 'pimpinan']);
        $approverRole->givePermissionTo([
            'category.view', 'unit.view', 'asset.view',
            'loan.view', 'loan.approve',
            'maintenance-report.view', 'maintenance-schedule.view',
            'procurement.view', 'procurement.approve',
            'disposal.view', 'disposal.approve',
            'report.view',
        ]);

        $kaprodiRole = Role::firstOrCreate(['name' => 'kaprodi']);
        $kaprodiRole->givePermissionTo([
            'category.view', 'unit.view', 'asset.view', 'asset.create', 'asset.edit',
            'loan.view', 'loan.approve',
            'maintenance-report.view', 'maintenance-schedule.view',
            'procurement.view', 'procurement.approve',
            'disposal.view', 'disposal.approve',
            'report.view',
        ]);

        // Petugas sarpras (Wakil Ketua Bidang Sarpras): data sarpras, lihat usulan peminjaman, setujui/tolak pengadaan.
        $petugasSarprasRole = Role::firstOrCreate(['name' => 'petugas-sarpras']);
        $petugasSarprasRole->givePermissionTo([
            'category.view', 'unit.view', 'asset.view', 'student.view',
            'loan.view',
            'maintenance-report.view', 'maintenance-schedule.view',
            'procurement.view', 'procurement.approve',
            'disposal.view',
            'report.view',
        ]);

        $staffRole = Role::firstOrCreate(['name' => 'pegawai']);
        $staffRole->givePermissionTo([
            'category.view', 'unit.view', 'asset.view', 'asset.create', 'asset.edit',
            'loan.view', 'loan.create',
            'maintenance-report.view', 'maintenance-report.create', 'maintenance-report.cancel',
            'procurement.view', 'procurement.create', 'disposal.view',
        ]);

        // Staf: ajukan peminjaman/pengembalian sarpras, pengadaan barang baru, perbaikan.
        $stafRole = Role::firstOrCreate(['name' => 'staf']);
        $stafRole->givePermissionTo([
            'category.view', 'unit.view', 'asset.view', 'student.view',
            'loan.view', 'loan.create',
            'maintenance-report.view', 'maintenance-report.create', 'maintenance-report.cancel',
            'procurement.view', 'procurement.create', 'disposal.view',
        ]);

        // Dosen: akses pengajuan sarpras seperti staf.
        $dosenRole = Role::firstOrCreate(['name' => 'dosen']);
        $dosenRole->givePermissionTo([
            'category.view', 'unit.view', 'asset.view', 'student.view',
            'loan.view', 'loan.create',
            'maintenance-report.view', 'maintenance-report.create', 'maintenance-report.cancel',
            'procurement.view', 'procurement.create', 'disposal.view',
        ]);

        // Mahasiswa/i: lihat aset, ajukan peminjaman/pengembalian sarpras.
        $mahasiswaRole = Role::firstOrCreate(['name' => 'mahasiswa']);
        $mahasiswaRole->syncPermissions([
            'asset.view',
            'loan.view', 'loan.create',
        ]);

        $technicianRole = Role::firstOrCreate(['name' => 'petugas-teknis']);
        $technicianRole->givePermissionTo([
            'asset.view',
            'maintenance-report.view', 'maintenance-report.create', 'maintenance-report.process',
            'maintenance-schedule.view', 'maintenance-schedule.execute',
        ]);

        // Default approval flows: 3 modules x 2 unit scopes
        $flows = [
            ['module' => 'loan', 'unit_scope' => 'regular', 'name' => 'Alur Persetujuan Peminjaman - Unit Biasa', 'steps' => [
                ['role' => 'pegawai', 'title' => 'Verifikasi Petugas Unit'],
                ['role' => 'kaprodi', 'title' => 'Persetujuan Pimpinan Unit'],
                ['role' => 'pimpinan', 'title' => 'Persetujuan Pimpinan'],
            ]],
            ['module' => 'procurement', 'unit_scope' => 'regular', 'name' => 'Alur Persetujuan Pengadaan - Unit Biasa', 'steps' => [
                ['role' => 'kaprodi', 'title' => 'Persetujuan Pimpinan Unit'],
                ['role' => 'pimpinan', 'title' => 'Persetujuan Pimpinan'],
            ]],
            ['module' => 'disposal', 'unit_scope' => 'regular', 'name' => 'Alur Persetujuan Penghapusan - Unit Biasa', 'steps' => [
                ['role' => 'kaprodi', 'title' => 'Persetujuan Pimpinan Unit'],
                ['role' => 'pimpinan', 'title' => 'Persetujuan Pimpinan'],
            ]],
            ['module' => 'loan', 'unit_scope' => 'university', 'name' => 'Alur Persetujuan Peminjaman - Unit Universitas', 'steps' => [
                ['role' => 'admin', 'title' => 'Verifikasi Admin IT'],
                ['role' => 'pimpinan', 'title' => 'Persetujuan Pimpinan'],
            ]],
            ['module' => 'procurement', 'unit_scope' => 'university', 'name' => 'Alur Persetujuan Pengadaan - Unit Universitas', 'steps' => [
                ['role' => 'admin', 'title' => 'Verifikasi Admin IT'],
                ['role' => 'pimpinan', 'title' => 'Persetujuan Pimpinan'],
            ]],
            ['module' => 'disposal', 'unit_scope' => 'university', 'name' => 'Alur Persetujuan Penghapusan - Unit Universitas', 'steps' => [
                ['role' => 'admin', 'title' => 'Verifikasi Admin IT'],
                ['role' => 'pimpinan', 'title' => 'Persetujuan Pimpinan'],
            ]],
        ];

        foreach ($flows as $flow) {
            ApprovalFlow::updateOrCreate(
                ['module' => $flow['module'], 'unit_scope' => $flow['unit_scope']],
                [
                    'name' => $flow['name'],
                    'steps' => $flow['steps'],
                    'is_active' => true,
                ],
            );
        }

        // Hapus akun auditor (role disembunyikan; audit log tetap aman).
        User::role('auditor')->get()->each->delete();

        // Assign super-admin to the admin user
        $user = User::where('email', 'superadmin@localhost')->first();
        if ($user) {
            $user->assignRole($role);
        }
    }
}
