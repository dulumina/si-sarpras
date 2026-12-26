const RESOURCE_LABELS: Record<string, string> = {
  admin: 'Admin',
  'approval-flow': 'Alur Persetujuan',
  approval_flow: 'Alur Persetujuan',
  asset: 'Aset',
  'audit-log': 'Audit Log',
  category: 'Kategori',
  disposal: 'Penghapusan',
  imag: 'Gambar Aset',
  loan: 'Peminjaman',
  location: 'Lokasi',
  'maintenance-report': 'Laporan Kerusakan',
  'maintenance-schedule': 'Jadwal Pemeliharaan',
  notification: 'Notifikasi',
  permission: 'Permission',
  procurement: 'Pengadaan',
  report: 'Laporan',
  role: 'Role',
  room: 'Ruangan',
  student: 'Siswa & Mahasiswa',
  unit: 'Unit',
  user: 'User',
};

const ACTION_LABELS: Record<string, string> = {
  access: 'Akses',
  view: 'Lihat',
  create: 'Tambah',
  edit: 'Ubah',
  delete: 'Hapus',
  scan: 'Pindai',
  'store-bulk': 'Simpan Massal',
  approve: 'Setujui/Tolak',
  handover: 'Serah Terima',
  reject: 'Tolak',
  return: 'Kembalikan',
  cancel: 'Batalkan',
  assign: 'Tugaskan',
  process: 'Proses',
  execute: 'Catat Realisasi',
  receive: 'Terima Barang',
  complete: 'Selesaikan',
  'mark-read': 'Tandai Dibaca',
  'mark-all-read': 'Tandai Semua Dibaca',
};

function titleize(s: string): string {
  return s.replace(/[-_.]+/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

export function permissionGroup(permission: string): string {
  const [resource] = permission.split('.');
  return RESOURCE_LABELS[resource] ?? titleize(resource || permission);
}

export function permissionLabel(permission: string): string {
  const [resource, ...rest] = permission.split('.');
  const action = rest.join('.');
  const resourceLabel = RESOURCE_LABELS[resource] ?? titleize(resource || permission);
  const actionLabel = ACTION_LABELS[action] ?? (action ? titleize(action) : 'Akses');
  return `${resourceLabel} · ${actionLabel}`;
}
