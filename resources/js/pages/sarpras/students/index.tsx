import {
    DeleteOutlined,
    EditOutlined,
    ImportOutlined,
    MoreOutlined,
    UserAddOutlined,
} from '@ant-design/icons';
import { Head, Link, router } from '@inertiajs/react';
import { Button, Dropdown, Modal, Space, Tag } from 'antd';
import type { MenuProps } from 'antd';
import type { ColumnsType } from 'antd/es/table';
import {
    create,
    destroy,
    edit,
    importForm,
    index,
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
            title: 'Status',
            dataIndex: 'is_active',
            key: 'is_active',
            width: 100,
            render: (isActive: boolean) =>
                isActive ? (
                    <Tag color="green">Aktif</Tag>
                ) : (
                    <Tag color="default">Nonaktif</Tag>
                ),
        },
        {
            title: 'Aksi',
            key: 'actions',
            width: 60,
            render: (_, record) => {
                const items: MenuProps['items'] = [
                    {
                        key: 'edit',
                        icon: <EditOutlined />,
                        label: 'Edit',
                        onClick: () => router.get(edit(record.id).url),
                    },
                    { type: 'divider' },
                    {
                        key: 'delete',
                        icon: <DeleteOutlined />,
                        label: 'Hapus',
                        danger: true,
                        onClick: () =>
                            Modal.confirm({
                                title: 'Hapus data',
                                content: `Yakin ingin menghapus "${record.name}"?`,
                                okText: 'Ya',
                                cancelText: 'Batal',
                                okType: 'danger',
                                onOk: () =>
                                    router.delete(destroy(record.id).url),
                            }),
                    },
                ];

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
                actions={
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
                }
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
