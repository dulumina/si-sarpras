import { Head, useForm } from '@inertiajs/react';
import { App, Button, Checkbox, Form, Input } from 'antd';
import {
    index,
    store,
} from '@/actions/App/Http/Controllers/Sarpras/UnitController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';

export default function UnitCreate() {
    const { message } = App.useApp();
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        description: '' as string | null,
        is_university_unit: false,
    });

    const onFinish = () => {
        post(store().url, {
            onSuccess: () => message.success('Unit berhasil dibuat'),
        });
    };

    return (
        <div className="mx-auto w-full max-w-5xl space-y-6">
            <Head title="Unit Baru" />
            <PageHeader
                eyebrow="Sarana Prasarana / Unit"
                title="Unit Baru"
                description="Buat unit baru untuk pengelompokan kepemilikan aset."
            />

            <Form layout="vertical" onFinish={onFinish}>
                <Panel title="Detail unit">
                    <div className="space-y-6">
                        <Form.Item
                            label="Nama Unit"
                            required
                            validateStatus={errors.name ? 'error' : ''}
                            help={errors.name}
                            className="!mb-0"
                        >
                            <Input
                                placeholder="mis. RG PRODI S1, LAB. KIMIA"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                                size="large"
                            />
                        </Form.Item>
                        <Form.Item
                            label="Deskripsi"
                            validateStatus={errors.description ? 'error' : ''}
                            help={errors.description}
                            className="!mb-0"
                        >
                            <Input.TextArea
                                placeholder="Deskripsi singkat unit (opsional)"
                                value={data.description ?? ''}
                                onChange={(e) =>
                                    setData('description', e.target.value)
                                }
                                rows={3}
                            />
                        </Form.Item>
                        <Form.Item className="!mb-0">
                            <Checkbox
                                checked={data.is_university_unit}
                                onChange={(e) => setData('is_university_unit', e.target.checked)}
                            >
                                Unit Universitas (alur persetujuan tanpa verifikasi Petugas/Pimpinan Unit)
                            </Checkbox>
                        </Form.Item>
                    </div>
                </Panel>

                <div className="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button size="large" href={index().url}>
                        Batal
                    </Button>
                    <Button
                        type="primary"
                        htmlType="submit"
                        loading={processing}
                        size="large"
                    >
                        Simpan Unit
                    </Button>
                </div>
            </Form>
        </div>
    );
}

UnitCreate.layout = () => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Unit', href: index().url },
        { title: 'Baru', href: '#' },
    ],
});
