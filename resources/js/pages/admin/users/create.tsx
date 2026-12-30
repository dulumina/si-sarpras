import { Head, useForm } from '@inertiajs/react';
import { App, Button, Form, Input, Select } from 'antd';
import {
    index,
    store,
} from '@/actions/App/Http/Controllers/Admin/UserController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';
import { roleLabel } from '@/lib/roles';

interface Props {
    availableRoles: string[];
    units: { id: number; name: string }[];
}

const UNIT_REQUIRED_ROLES = ['kaprodi', 'pegawai'];

export default function UserCreate({ availableRoles, units }: Props) {
    const { message } = App.useApp();
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        roles: [] as string[],
        unit_ids: [] as number[],
    });

    const unitRequired = data.roles.some((role) => UNIT_REQUIRED_ROLES.includes(role));

    const onFinish = () => {
        post(store().url, {
            onSuccess: () => message.success('User berhasil dibuat.'),
        });
    };

    return (
        <div className="mx-auto w-full max-w-3xl space-y-6">
            <Head title="Simpan User" />
            <PageHeader
                eyebrow="Admin / Users"
                title="Create New User"
                description="Tambahkan akun baru dan tentukan role awalnya."
            />
            <Panel>
                <Form
                    layout="vertical"
                    onFinish={onFinish}
                    initialValues={data}
                >
                    <Form.Item
                        label="Name"
                        validateStatus={errors.name ? 'error' : ''}
                        help={errors.name}
                        required
                    >
                        <Input
                            placeholder="Full Name"
                            size="large"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                        />
                    </Form.Item>
                    <Form.Item
                        label="Email"
                        validateStatus={errors.email ? 'error' : ''}
                        help={errors.email}
                        required
                    >
                        <Input
                            placeholder="Email Address"
                            size="large"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                        />
                    </Form.Item>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Form.Item
                            label="Password"
                            validateStatus={errors.password ? 'error' : ''}
                            help={errors.password}
                            required
                        >
                            <Input.Password
                                placeholder="Password"
                                size="large"
                                value={data.password}
                                onChange={(e) =>
                                    setData('password', e.target.value)
                                }
                            />
                        </Form.Item>
                        <Form.Item
                            label="Confirm Password"
                            validateStatus={
                                errors.password_confirmation ? 'error' : ''
                            }
                            help={errors.password_confirmation}
                            required
                        >
                            <Input.Password
                                placeholder="Konfirmasi password"
                                size="large"
                                value={data.password_confirmation}
                                onChange={(e) =>
                                    setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                            />
                        </Form.Item>
                    </div>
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
                            Simpan User
                        </Button>
                    </div>
                </Form>
            </Panel>
        </div>
    );
}

UserCreate.layout = () => ({
    breadcrumbs: [
        { title: 'Admin', href: '#' },
        { title: 'Users', href: index().url },
        { title: 'Simpan User', href: '#' },
    ],
});
