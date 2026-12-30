import { Head, useForm } from '@inertiajs/react';
import { App, Button, Form, Input, Select } from 'antd';
import {
    index,
    update,
} from '@/actions/App/Http/Controllers/Admin/UserController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';
import { roleLabel } from '@/lib/roles';

interface Props {
    user: {
        id: number;
        name: string;
        email: string;
        roles: string[];
        unit_ids: number[];
    };
    availableRoles: string[];
    units: { id: number; name: string }[];
}

const UNIT_REQUIRED_ROLES = ['kaprodi', 'pegawai'];

export default function UserEdit({ user, availableRoles, units }: Props) {
    const { message } = App.useApp();
    const { data, setData, put, processing, errors } = useForm({
        roles: user.roles,
        unit_ids: user.unit_ids,
    });

    const unitRequired = data.roles.some((role) => UNIT_REQUIRED_ROLES.includes(role));

    const onFinish = () => {
        put(update(user.id).url, {
            onSuccess: () => message.success('User berhasil disimpan.'),
        });
    };

    return (
        <div className="mx-auto w-full max-w-3xl space-y-6">
            <Head title={`Edit User: ${user.name}`} />
            <PageHeader
                eyebrow="Admin / Users"
                title={user.name}
                description={user.email}
            />
            <Panel
                title="Roles"
                description="Perubahan role berlaku langsung setelah disimpan."
            >
                <Form
                    layout="vertical"
                    onFinish={onFinish}
                    initialValues={data}
                >
                    <Form.Item label="Name">
                        <Input value={user.name} disabled size="large" />
                    </Form.Item>
                    <Form.Item label="Email">
                        <Input value={user.email} disabled size="large" />
                    </Form.Item>
                    <Form.Item
                        label="Roles"
                        validateStatus={errors.roles ? 'error' : ''}
                        help={errors.roles}
                    >
                        <Select
                            mode="multiple"
                            placeholder="Pilih role"
                            value={data.roles}
                            onChange={(value) => setData('roles', value)}
                            options={availableRoles.map((role) => ({
                                label: roleLabel(role),
                                value: role,
                            }))}
                            size="large"
                        />
                    </Form.Item>
                    <Form.Item
                        label="Unit"
                        validateStatus={errors.unit_ids ? 'error' : ''}
                        help={errors.unit_ids ?? (unitRequired
                            ? 'Pilih satu atau beberapa unit; wajib untuk role Pimpinan Unit / Petugas Unit.'
                            : 'Opsional; wajib untuk role Pimpinan Unit / Petugas Unit.')}
                        required={unitRequired}
                    >
                        <Select
                            mode="multiple"
                            allowClear
                            placeholder="Pilih satu atau beberapa unit"
                            value={data.unit_ids}
                            onChange={(value) => setData('unit_ids', value)}
                            options={units.map((unit) => ({
                                label: unit.name,
                                value: unit.id,
                            }))}
                            size="large"
                            showSearch
                            optionFilterProp="label"
                        />
                    </Form.Item>
                    <div className="mt-8 flex flex-col-reverse gap-2 border-t border-border pt-6 sm:flex-row sm:justify-end">
                        <Button size="large" href={index().url}>
                            Batal
                        </Button>
                        <Button
                            type="primary"
                            htmlType="submit"
                            loading={processing}
                            size="large"
                        >
                            Simpan
                        </Button>
                    </div>
                </Form>
            </Panel>
        </div>
    );
}

UserEdit.layout = () => ({
    breadcrumbs: [
        { title: 'Admin', href: '#' },
        { title: 'Users', href: index().url },
        { title: 'Edit User', href: '#' },
    ],
});
