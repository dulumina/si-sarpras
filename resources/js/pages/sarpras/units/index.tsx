import {
    DeleteOutlined,
    EditOutlined,
    MoreOutlined,
} from '@ant-design/icons';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Button, Dropdown, Modal, Tag } from 'antd';
import type { MenuProps } from 'antd';
import type { ColumnsType } from 'antd/es/table';
import {
    create,
    destroy,
    edit,
    index,
} from '@/actions/App/Http/Controllers/Sarpras/UnitController';
import DataTable from '@/components/data-table';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';

interface Unit {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
    is_university_unit: boolean;
    assets_count: number;
    created_at: string;
}

interface Props {
    units: Unit[];
    total: number;
    page: number;
    perPage: number;
    search: string;
}

export default function UnitIndex({
    units,
    total,
    page,
    perPage,
    search,
}: Props) {
    const { auth } = usePage<{ auth: { user: { permissions: string[] } } }>().props;
    const permissions = auth.user.permissions ?? [];
    const canCreate = permissions.includes('unit.create');
    const canEdit = permissions.includes('unit.edit');
    const canDelete = permissions.includes('unit.delete');

    const columns: ColumnsType<Unit> = [
        {
            title: 'Nama Unit',
            dataIndex: 'name',
            key: 'name',
            render: (text) => <span className="font-bold">{text}</span>,
        },
        {
            title: 'Deskripsi',
            dataIndex: 'description',
            key: 'description',
            ellipsis: true,
        },
        {
            title: 'Jumlah Aset',
            dataIndex: 'assets_count',
            key: 'assets_count',
            width: 120,
        },
        {
            title: 'Jenis',
            dataIndex: 'is_university_unit',
            key: 'is_university_unit',
            width: 140,
            render: (isUniversity: boolean) =>
                isUniversity ? <Tag color="blue">Unit Universitas</Tag> : <Tag>Unit Biasa</Tag>,
        },
        {
            title: 'Status',
            dataIndex: 'is_active',
            key: 'is_active',
            width: 100,
            render: (isActive: boolean) =>
                isActive ? <Tag color="green">Aktif</Tag> : <Tag color="default">Nonaktif</Tag>,
        },
        {
            title: 'Dibuat',
            dataIndex: 'created_at',
            key: 'created_at',
            width: 160,
        },
        ...(canEdit || canDelete
            ? [
                  {
                      title: 'Aksi',
                      key: 'actions',
                      width: 60,
                      render: (_: unknown, record: Unit) => {
                          const items: MenuProps['items'] = [
                              ...(canEdit
                                  ? [{ key: 'edit', icon: <EditOutlined />, label: 'Edit', onClick: () => router.get(edit(record.id).url) }]
                                  : []),
                              ...(canEdit && canDelete ? [{ type: 'divider' as const }] : []),
                              ...(canDelete
                                  ? [
                                        {
                                            key: 'delete',
                                            icon: <DeleteOutlined />,
                                            label: 'Hapus',
                                            danger: true,
                                            onClick: () =>
                                                Modal.confirm({
                                                    title: 'Hapus unit',
                                                    content: `Yakin ingin menghapus "${record.name}"? Unit yang masih dipakai aset akan dinonaktifkan.`,
                                                    okText: 'Ya',
                                                    cancelText: 'Batal',
                                                    okType: 'danger',
                                                    onOk: () => router.delete(destroy(record.id).url),
                                                }),
                                        },
                                    ]
                                  : []),
                          ];
                          if (items.length === 0) {
                              return null;
                          }
                          return (
                              <Dropdown menu={{ items }} trigger={['click']} placement="bottomRight">
                                  <Button type="text" icon={<MoreOutlined />} size="small" />
                              </Dropdown>
                          );
                      },
                  } as ColumnsType<Unit>[number],
              ]
            : []),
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
            <Head title="Unit" />
            <PageHeader
                eyebrow="Sarana Prasarana / Master Data"
                title="Unit"
                description="Kelola unit pemilik aset (prodi, laboratorium, bagian, dan unit lain)."
                actions={
                    canCreate ? (
                        <Link href={create().url}>
                            <Button type="primary">Tambah Unit</Button>
                        </Link>
                    ) : undefined
                }
            />

            <Panel>
                <DataTable<Unit>
                    rowKey="id"
                    columns={columns}
                    data={units}
                    total={total}
                    page={page}
                    perPage={perPage}
                    search={search}
                    searchPlaceholder="Cari nama unit..."
                    onSearch={(v) => navigate({ search: v, page: 1 })}
                    onPageChange={(p, ps) =>
                        navigate({ search, page: p, perPage: ps })
                    }
                />
            </Panel>
        </div>
    );
}

UnitIndex.layout = () => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Unit', href: index().url },
    ],
});
