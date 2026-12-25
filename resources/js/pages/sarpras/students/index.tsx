import {
    DeleteOutlined,
    EditOutlined,
    ImportOutlined,
    KeyOutlined,
    MoreOutlined,
    SafetyCertificateOutlined,
    StopOutlined,
    UserAddOutlined,
} from '@ant-design/icons';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Button, Dropdown, Modal, Space, Tag } from 'antd';
import type { MenuProps } from 'antd';
import type { ColumnsType } from 'antd/es/table';
import {
    create,
    destroy,
    edit,
    importForm,
    index,
    resetAccountPassword,
    toggleAccount,
} from '@/actions/App/Http/Controllers/Sarpras/StudentController';
import DataTable from '@/components/data-table';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';

interface Student {
    id: number;
    student_number: string;
    name: string;
    class_name: string | null;
    email: string | null;
    phone: string | null;
    is_active: boolean;
    account_active: boolean | null;
    created_at: string;
}

interface Props {
    students: Student[];
    total: number;
    page: number;
    perPage: number;
    search: string;
}

export default function StudentIndex({
    students,
    total,
    page,
    perPage,
    search,
}: Props) {
    const { auth } = usePage<{ auth: { user: { permissions: string[] } } }>().props;
    const permissions = auth.user.permissions;
    const canEdit = permissions.includes('student.edit');
    const canDelete = permissions.includes('student.delete');
    const canCreate = permissions.includes('student.create');

    const columns: ColumnsType<Student> = [
        {
            title: 'NIS / Nomor Induk',
            dataIndex: 'student_number',
            key: 'student_number',
            width: 160,
            render: (text) => <span className="font-medium">{text}</span>,
        },
        {
            title: 'Nama',
            dataIndex: 'name',
            key: 'name',
            render: (text) => <span className="font-bold">{text}</span>,
        },
        {
            title: 'Kelas',
            dataIndex: 'class_name',
            key: 'class_name',
            width: 120,
            render: (v: string | null) => v || '-',
        },
        {
            title: 'Email',
            dataIndex: 'email',
            key: 'email',
            render: (v: string | null) => v || '-',
        },
        {
            title: 'Akun Login',
            dataIndex: 'account_active',
            key: 'account_active',
            width: 130,
            render: (accountActive: boolean | null) =>
                accountActive === null ? (
                    <Tag color="default">Belum ada</Tag>
                ) : accountActive ? (
                    <Tag color="green">Aktif</Tag>
                ) : (
                    <Tag color="orange">Menunggu aktivasi</Tag>
                ),
        },
        {
            title: 'Aksi',
            key: 'actions',
            width: 60,
            render: (_, record) => {
                const items: MenuProps['items'] = [
                    ...(canEdit
                        ? [
                            {
                                key: 'edit',
                                icon: <EditOutlined />,
                                label: 'Edit',
                                onClick: () => router.get(edit(record.id).url),
                            },
                            { type: 'divider' as const },
                            {
                                key: 'reset-password',
                                icon: <KeyOutlined />,
                                label: 'Reset password',
                                onClick: () =>
                                    Modal.confirm({
                                        title: 'Reset password akun',
                                        content: `Reset password "${record.name}" ke password awal default? Sampaikan password baru ke mahasiswa secara langsung.`,
                                        okText: 'Ya, reset',
                                        cancelText: 'Batal',
                                        onOk: () =>
                                            router.post(resetAccountPassword(record.id).url),
                                    }),
                            },
                            {
                                key: 'toggle-account',
                                icon: record.account_active ? <StopOutlined /> : <SafetyCertificateOutlined />,
                                label: record.account_active ? 'Nonaktifkan akun' : 'Aktifkan akun',
                                onClick: () =>
                                    router.post(toggleAccount(record.id).url),
                            },
                        ]
                        : []),
                    ...(canDelete
                        ? [
                            { type: 'divider' as const },
                            {
                                key: 'delete',
                                icon: <DeleteOutlined />,
                                label: 'Hapus',
                                danger: true,
                                onClick: () =>
                                    Modal.confirm({
                                        title: 'Hapus data',
                                        content: `Yakin ingin menghapus "${record.name}"? Aksi ini juga menghapus akun login terkait.`,
                                        okText: 'Ya',
                                        cancelText: 'Batal',
                                        okType: 'danger',
                                        onOk: () =>
                                            router.delete(destroy(record.id).url),
                                    }),
                            },
                        ]
                        : []),
                ].filter(Boolean) as MenuProps['items'];

                if (items.length === 0) {
                    return null;
                }

                return (
                    <Dropdown
                        menu={{ items }}
                        trigger={['click']}
                        placement="bottomRight"
                    >
                        <Button
                            type="text"
                            icon={<MoreOutlined />}
                            size="small"
                        />
                    </Dropdown>
                );
            },
        },
    ];

    const navigate = (params: Record<string, any>) => {
        router.get(
            index().url,
            { ...params },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="mx-auto w-full max-w-7xl space-y-6">
            <Head title="Data Siswa & Mahasiswa" />
            <PageHeader
                eyebrow="Sarana Prasarana"
                title="Data Siswa & Mahasiswa"
                description="Kelola data siswa/mahasiswa dan import massal dari CSV."
                actions={canCreate ? (
                    <Space>
                        <Link href={importForm().url}>
                            <Button icon={<ImportOutlined />} size="large">
                                Import CSV
                            </Button>
                        </Link>
                        <Link href={create().url}>
                            <Button
                                type="primary"
                                icon={<UserAddOutlined />}
                                size="large"
                            >
                                Tambah Data
                            </Button>
                        </Link>
                    </Space>
                ) : undefined}
            />
            <Panel bodyClassName="p-4 sm:p-6">
                <DataTable
                    columns={columns}
                    data={students}
                    rowKey="id"
                    total={total}
                    page={page}
                    perPage={perPage}
                    search={search}
                    onPageChange={(p) => navigate({ page: p, perPage, search })}
                    onPerPageChange={(pp) =>
                        navigate({ page: 1, perPage: pp, search })
                    }
                    onSearchChange={(s) =>
                        navigate({ page: 1, perPage, search: s })
                    }
                    searchPlaceholder="Cari nama / NIS / kelas..."
                />
            </Panel>
        </div>
    );
}

StudentIndex.layout = () => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Siswa & Mahasiswa', href: index().url },
    ],
});
