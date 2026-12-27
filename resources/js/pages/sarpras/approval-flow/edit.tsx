import { DeleteOutlined, PlusOutlined } from '@ant-design/icons';
import { Head, useForm } from '@inertiajs/react';
import { App, Button, Form, Input, Select } from 'antd';
import { useMemo, useState } from 'react';
import {
    edit,
    update,
} from '@/actions/App/Http/Controllers/Sarpras/ApprovalFlowController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';
import { roleLabel } from '@/lib/roles';

interface Step {
    role: string;
    title: string;
}

interface Flow {
    name: string;
    steps: Step[];
}

interface Props {
    flows: Record<string, Record<string, Flow>>;
    modules: Record<string, string>;
    scopes: Record<string, string>;
    roles: string[];
}

export default function ApprovalFlowEdit({ flows, modules, scopes, roles }: Props) {
    const { message } = App.useApp();
    const [module, setModule] = useState<string>(Object.keys(modules)[0] ?? 'loan');
    const [scope, setScope] = useState<string>(Object.keys(scopes)[0] ?? 'regular');

    const selected = useMemo<Flow>(
        () => flows[module]?.[scope] ?? { name: '', steps: [{ role: '', title: '' }] },
        [flows, module, scope],
    );

    const { data, setData, put, processing, errors, clearErrors } = useForm({
        module,
        unit_scope: scope,
        name: selected.name,
        steps: selected.steps.length ? selected.steps : [{ role: '', title: '' }],
    });

    const switchFlow = (nextModule: string, nextScope: string) => {
        const flow = flows[nextModule]?.[nextScope] ?? { name: '', steps: [{ role: '', title: '' }] };
        setModule(nextModule);
        setScope(nextScope);
        clearErrors();
        setData({
            module: nextModule,
            unit_scope: nextScope,
            name: flow.name,
            steps: flow.steps.length ? flow.steps : [{ role: '', title: '' }],
        });
    };

    const stepErrors = Object.entries(errors)
        .filter(([key]) => key.startsWith('steps'))
        .map(([, value]) => value);

    const setStep = (index: number, patch: Partial<Step>) => {
        setData(
            'steps',
            data.steps.map((step, i) => (i === index ? { ...step, ...patch } : step)),
        );
    };

    const addStep = () => {
        setData('steps', [...data.steps, { role: '', title: '' }]);
    };

    const removeStep = (index: number) => {
        setData(
            'steps',
            data.steps.filter((_, i) => i !== index),
        );
    };

    const onFinish = () => {
        put(update().url, {
            onSuccess: () => message.success('Alur persetujuan disimpan'),
        });
    };

    return (
        <div className="mx-auto w-full max-w-5xl space-y-6">
            <Head title="Alur Persetujuan" />
            <PageHeader
                eyebrow="Sarana Prasarana"
                title="Alur Persetujuan"
                description="Atur urutan persetujuan per modul dan jenis unit (Unit Biasa / Unit Universitas)."
            />

            <Form layout="vertical" onFinish={onFinish}>
                <Panel title="Pilih Alur">
                    <div className="grid gap-6 sm:grid-cols-2">
                        <Form.Item label="Modul" className="!mb-0">
                            <Select
                                value={data.module}
                                onChange={(value) => switchFlow(value, data.unit_scope)}
                                options={Object.entries(modules).map(([value, label]) => ({ value, label }))}
                                size="large"
                            />
                        </Form.Item>
                        <Form.Item label="Jenis Unit" className="!mb-0">
                            <Select
                                value={data.unit_scope}
                                onChange={(value) => switchFlow(data.module, value)}
                                options={Object.entries(scopes).map(([value, label]) => ({ value, label }))}
                                size="large"
                            />
                        </Form.Item>
                    </div>
                </Panel>

                <Panel title="Pengaturan alur" className="mt-6">
                    <Form.Item
                        label="Nama Alur"
                        required
                        validateStatus={errors.name ? 'error' : ''}
                        help={errors.name}
                        className="!mb-0"
                    >
                        <Input
                            placeholder="mis. Alur Persetujuan Peminjaman"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            size="large"
                        />
                    </Form.Item>
                </Panel>

                <Panel
                    title="Langkah Persetujuan"
                    description="Langkah dievaluasi berurutan dari atas. Pengajuan diteruskan ke langkah berikutnya setelah disetujui."
                    className="mt-6"
                >
                    <div className="space-y-4">
                        {data.steps.map((step, index) => (
                            <div key={index} className="flex flex-col gap-3 sm:flex-row sm:items-start">
                                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border text-sm font-semibold">
                                    {index + 1}
                                </div>
                                <Select
                                    placeholder="Pilih peran pemeriksa"
                                    showSearch
                                    optionFilterProp="label"
                                    value={step.role || undefined}
                                    onChange={(value) => setStep(index, { role: value })}
                                    options={roles.map((role) => ({ value: role, label: roleLabel(role) }))}
                                    className="w-full sm:w-56"
                                />
                                <Input
                                    placeholder="Judul langkah, mis. Verifikasi Admin IT"
                                    value={step.title}
                                    onChange={(e) => setStep(index, { title: e.target.value })}
                                />
                                <Button
                                    icon={<DeleteOutlined />}
                                    danger
                                    onClick={() => removeStep(index)}
                                    disabled={data.steps.length === 1}
                                />
                            </div>
                        ))}
                        {stepErrors.length > 0 && (
                            <div className="text-sm text-red-500">
                                {stepErrors.map((error) => (
                                    <div key={error}>{error}</div>
                                ))}
                            </div>
                        )}
                        <Button type="dashed" icon={<PlusOutlined />} onClick={addStep} className="w-full">
                            Tambah Langkah
                        </Button>
                    </div>
                </Panel>

                <div className="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button size="large" href={edit().url}>
                        Batal
                    </Button>
                    <Button type="primary" htmlType="submit" loading={processing} size="large">
                        Simpan Alur
                    </Button>
                </div>
            </Form>
        </div>
    );
}

ApprovalFlowEdit.layout = () => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Alur Persetujuan', href: edit().url },
    ],
});
