import {
    DeleteOutlined,
    EditOutlined,
    MoreOutlined,
    SafetyCertificateOutlined,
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
} from '@/actions/App/Http/Controllers/Admin/RoleController';
import DataTable from '@/components/data-table';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';
import { permissionLabel } from '@/lib/permission-labels';
import { roleLabel } from '@/lib/roles';

interface Role {
    id: number;
    name: string;
    permissions: string[];
    created_at: string;
}

interface Props {
    roles: Role[];
    total: number;
    page: number;
    perPage: number;
    search: string;
}

export default function RoleIndex({
    roles,
    total,
    page,
    perPage,
    search,
}: Props) {
    const { auth } = usePage<{ auth: { user: { roles: string[] } } }>().props;
    const isSuperAdmin = (auth.user.roles ?? []).includes('super-admin');

    const columns: ColumnsType<Role> = [
        {
            title: 'Name',
            dataIndex: 'name',
            key: 'name',
            render: (text: string) => (
                <div>
                    <div className="font-bold">{roleLabel(text)}</div>
                    <div className="text-xs text-muted-foreground">{text}</div>
                </div>
            ),
        },
        {
            title: 'Permissions',
            dataIndex: 'permissions',
            key: 'permissions',
            render: (permissions: string[]) => (
                <div className="flex flex-wrap gap-1">
                    {permissions.map((perm) => (
                        <Tag color="green" key={perm}>
                            {permissionLabel(perm)}
                        </Tag>
                    ))}
                </div>
            ),
        },
        {
            title: 'Created At',
            dataIndex: 'created_at',
            key: 'created_at',
        },
        ...(isSuperAdmin
            ? [
                  {
                      title: 'Actions',
                      key: 'actions',
                      width: 60,
                      render: (_: unknown, record: Role) => {
                          const isProtected = record.name === 'super-admin';
                          const items: MenuProps['items'] = [
                              { key: 'edit', icon: <EditOutlined />, label: 'Ubah', onClick: () => router.get(edit(record.id).url) },
                              { type: 'divider' },
                              {
                                  key: 'delete',
                                  icon: <DeleteOutlined />,
                                  label: 'Hapus',
                                  danger: true,
                                  disabled: isProtected,
                                  onClick: () =>
                                      Modal.confirm({
                                          title: 'Hapus role',
                                          content: `Hapus role "${roleLabel(record.name)}"?`,
                                          okText: 'Hapus',
                                          cancelText: 'Batal',
                                          okType: 'danger',
                                          onOk: () => router.delete(destroy(record.id).url),
                                      }),
                              },
                          ];
                          return (
                              <Dropdown menu={{ items }} trigger={['click']} placement="bottomRight">
                                  <Button type="text" icon={<MoreOutlined />} size="small" />
                              </Dropdown>
                          );
                      },
                  } as ColumnsType<Role>[number],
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
            <Head title="Manajemen Role" />
            <PageHeader
                eyebrow="Admin"
                title="Manajemen Role"
                description="Definisikan role dan kumpulan permission yang melekat padanya."
                actions={
                    isSuperAdmin ? (
                        <Link href={create().url}>
                            <Button type="primary" icon={<SafetyCertificateOutlined />} size="large">
                                Buat Role
                            </Button>
                        </Link>
                    ) : undefined
                }
            />
            <Panel bodyClassName="p-4 sm:p-6">
                <DataTable
                    columns={columns}
                    data={roles}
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
                    searchPlaceholder="Search roles..."
                />
            </Panel>
        </div>
    );
}

RoleIndex.layout = () => ({
    breadcrumbs: [
        { title: 'Admin', href: '#' },
        { title: 'Roles', href: index().url },
    ],
});
