export const ROLE_LABELS: Record<string, string> = {
    'super-admin': 'Super Admin',
    admin: 'Admin IT',
    pimpinan: 'Pimpinan',
    kaprodi: 'Pimpinan Unit',
    'petugas-sarpras': 'Petugas Sarpras',
    pegawai: 'Petugas Unit',
    staf: 'Staf',
    dosen: 'Dosen',
    mahasiswa: 'Mahasiswa',
    'petugas-teknis': 'Petugas Teknis',
    auditor: 'Auditor',
};

export const HIDDEN_ROLE_NAMES = ['staf', 'dosen', 'auditor'];

export function roleLabel(name: string): string {
    return ROLE_LABELS[name] ?? name.replace(/[-_]+/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

export function visibleRoles(
    roles: string[],
    canSeeSuperAdmin: boolean,
): string[] {
    return roles.filter(
        (role) =>
            !HIDDEN_ROLE_NAMES.includes(role) &&
            (canSeeSuperAdmin || role !== 'super-admin'),
    );
}
