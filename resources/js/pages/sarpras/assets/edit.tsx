import { Head, useForm } from '@inertiajs/react';
import { App, Button, Form, Input, InputNumber, Select } from 'antd';
import {
    index,
    update,
} from '@/actions/App/Http/Controllers/Sarpras/AssetController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';

interface Option {
    value: number | string;
    label: string;
}

interface Props {
    asset: {
        id: number;
        inventory_code: string;
        name: string;
        category_id: number | null;
        unit_id: number | null;
        brand: string | null;
        model: string | null;
        serial_number: string | null;
        acquisition_year: number | null;
        acquisition_date: string | null;
        acquisition_cost: string | null;
        condition: string;
        status: string;
        notes: string | null;
        attributes?: Record<string, string | null>;
    };
    categories: { id: number; name: string }[];
    units: { id: number; name: string }[];
    unit_locked?: boolean;
    conditions: Option[];
    statuses: Option[];
    category_fields?: Record<string, Record<string, string>>;
    category_spec_type?: Record<string, string>;
}

export default function AssetEdit({
    asset,
    categories,
    units,
    unit_locked = false,
    conditions,
    statuses,
    category_fields = {},
    category_spec_type = {},
}: Props) {
    const { message } = App.useApp();
    const { data, setData, put, processing, errors } = useForm({
        inventory_code: asset.inventory_code,
        name: asset.name,
        category_id: asset.category_id,
        unit_id: asset.unit_id,
        brand: asset.brand,
        model: asset.model,
        serial_number: asset.serial_number,
        acquisition_year: asset.acquisition_year,
        acquisition_date: asset.acquisition_date,
        acquisition_cost:
            asset.acquisition_cost !== null
                ? Number(asset.acquisition_cost)
                : null,
        condition: asset.condition,
        status: asset.status,
        notes: asset.notes,
        attributes: (asset.attributes ?? {}) as Record<string, string>,
    });

    const extraFields = data.category_id ? category_fields[data.category_id] ?? {} : {};
    const hideGenericSpecs = ['tanah', 'bangunan'].includes(
        category_spec_type[data.category_id ?? ''] ?? '',
    );

    const onFinish = () => {
        put(update(asset.id).url, {
            onSuccess: () => message.success('Aset berhasil diperbarui'),
        });
    };

    return (
        <div className="mx-auto w-full max-w-5xl space-y-6">
            <Head title={`Edit ${asset.name}`} />
            <PageHeader
                eyebrow="Sarana Prasarana / Aset"
                title="Edit Aset"
                description="Perbarui data inventaris aset."
            />

            <Form layout="vertical" onFinish={onFinish}>
                <div className="space-y-6">
                    <Panel title="Identitas aset">
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <Form.Item
                                label="Kode Inventaris"
                                required
                                validateStatus={errors.inventory_code ? 'error' : ''}
                                help={errors.inventory_code}
                                className="!mb-0"
                            >
                                <Input
                                    placeholder="mis. INV-00001"
                                    value={data.inventory_code}
                                    onChange={(e) =>
                                        setData('inventory_code', e.target.value)
                                    }
                                    size="large"
                                />
                            </Form.Item>
                            <Form.Item
                                label="Nama Aset"
                                required
                                validateStatus={errors.name ? 'error' : ''}
                                help={errors.name}
                                className="!mb-0"
                            >
                                <Input
                                    placeholder="mis. Proyektor Epson EB-X06"
                                    value={data.name}
                                    onChange={(e) =>
                                        setData('name', e.target.value)
                                    }
                                    size="large"
                                />
                            </Form.Item>
                            <Form.Item
                                label="Kategori"
                                validateStatus={errors.category_id ? 'error' : ''}
                                help={errors.category_id}
                                className="!mb-0"
                            >
                                <Select
                                    placeholder="Pilih kategori"
                                    allowClear
                                    showSearch
                                    optionFilterProp="label"
                                    value={data.category_id ?? undefined}
                                    onChange={(value) => {
                                        const next = value ?? null;
                                        const allowed = next ? category_fields[next] ?? {} : {};
                                        const clearSpecs = ['tanah', 'bangunan'].includes(category_spec_type[next ?? ''] ?? '');
                                        setData((current) => ({
                                            ...current,
                                            category_id: next,
                                            brand: clearSpecs ? null : current.brand,
                                            model: clearSpecs ? null : current.model,
                                            serial_number: clearSpecs ? null : current.serial_number,
                                            attributes: Object.fromEntries(
                                                Object.keys(allowed).map((key) => [key, (current.attributes as Record<string, string>)?.[key] ?? '']),
                                            ),
                                        }));
                                    }}
                                    options={categories.map((c) => ({
                                        value: c.id,
                                        label: c.name,
                                    }))}
                                    size="large"
                                />
                            </Form.Item>
                            <Form.Item
                                label="Unit"
                                validateStatus={errors.unit_id ? 'error' : ''}
                                help={errors.unit_id}
                                className="!mb-0"
                            >
                                <Select
                                    placeholder="Pilih unit"
                                    allowClear
                                    showSearch
                                    optionFilterProp="label"
                                    value={data.unit_id ?? undefined}
                                    disabled={unit_locked}
                                    onChange={(value) =>
                                        setData('unit_id', value ?? null)
                                    }
                                    options={units.map((l) => ({
                                        value: l.id,
                                        label: l.name,
                                    }))}
                                    size="large"
                                />
                            </Form.Item>
                        </div>
                    </Panel>

                    {Object.keys(extraFields).length > 0 && (
                        <Panel title="Info Tambahan Kategori" description="Field opsional sesuai kategori aset.">
                            <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                                {Object.entries(extraFields).map(([key, label]) => (
                                    <Form.Item
                                        key={key}
                                        label={label}
                                        validateStatus={(errors as Record<string, string>)[`attributes.${key}`] ? 'error' : ''}
                                        help={(errors as Record<string, string>)[`attributes.${key}`]}
                                        className="!mb-0"
                                    >
                                        <Input
                                            value={(data.attributes as Record<string, string>)[key] ?? ''}
                                            onChange={(e) => setData('attributes', { ...(data.attributes as Record<string, string>), [key]: e.target.value })}
                                            size="large"
                                        />
                                    </Form.Item>
                                ))}
                            </div>
                        </Panel>
                    )}

                    {!hideGenericSpecs && <Panel title="Spesifikasi">
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                            <Form.Item
                                label="Merek"
                                validateStatus={errors.brand ? 'error' : ''}
                                help={errors.brand}
                                className="!mb-0"
                            >
                                <Input
                                    placeholder="mis. Epson"
                                    value={data.brand ?? ''}
                                    onChange={(e) =>
                                        setData('brand', e.target.value)
                                    }
                                    size="large"
                                />
                            </Form.Item>
                            <Form.Item
                                label="Model"
                                validateStatus={errors.model ? 'error' : ''}
                                help={errors.model}
                                className="!mb-0"
                            >
                                <Input
                                    placeholder="mis. EB-X06"
                                    value={data.model ?? ''}
                                    onChange={(e) =>
                                        setData('model', e.target.value)
                                    }
                                    size="large"
                                />
                            </Form.Item>
                            <Form.Item
                                label="Nomor Seri"
                                validateStatus={errors.serial_number ? 'error' : ''}
                                help={errors.serial_number}
                                className="!mb-0"
                            >
                                <Input
                                    placeholder="mis. SN-ABC123"
                                    value={data.serial_number ?? ''}
                                    onChange={(e) =>
                                        setData('serial_number', e.target.value)
                                    }
                                    size="large"
                                />
                            </Form.Item>
                        </div>
                    </Panel>}

                    <Panel title="Perolehan">
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                            <Form.Item
                                label="Tahun Perolehan"
                                validateStatus={errors.acquisition_year ? 'error' : ''}
                                help={errors.acquisition_year}
                                className="!mb-0"
                            >
                                <InputNumber
                                    placeholder="mis. 2024"
                                    min={1900}
                                    max={new Date().getFullYear() + 1}
                                    value={data.acquisition_year}
                                    onChange={(value) =>
                                        setData('acquisition_year', value ?? null)
                                    }
                                    className="!w-full"
                                    size="large"
                                />
                            </Form.Item>
                            <Form.Item
                                label="Tanggal Perolehan"
                                validateStatus={errors.acquisition_date ? 'error' : ''}
                                help={errors.acquisition_date}
                                className="!mb-0"
                            >
                                <Input
                                    type="date"
                                    value={data.acquisition_date ?? ''}
                                    onChange={(e) =>
                                        setData('acquisition_date', e.target.value)
                                    }
                                    size="large"
                                />
                            </Form.Item>
                            <Form.Item
                                label="Nilai Perolehan (Rp)"
                                validateStatus={errors.acquisition_cost ? 'error' : ''}
                                help={errors.acquisition_cost}
                                className="!mb-0"
                            >
                                <InputNumber
                                    placeholder="mis. 5500000"
                                    min={0}
                                    value={data.acquisition_cost}
                                    onChange={(value) =>
                                        setData('acquisition_cost', value ?? null)
                                    }
                                    className="!w-full"
                                    size="large"
                                />
                            </Form.Item>
                        </div>
                    </Panel>

                    <Panel
                        title="Kondisi dan status"
                        description="Kondisi fisik (keadaan barang) berbeda dari status operasional (posisi proses aset)."
                    >
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <Form.Item
                                label="Kondisi Fisik"
                                required
                                validateStatus={errors.condition ? 'error' : ''}
                                help={errors.condition}
                                className="!mb-0"
                            >
                                <Select
                                    value={data.condition}
                                    onChange={(value) =>
                                        setData('condition', value)
                                    }
                                    options={conditions}
                                    size="large"
                                />
                            </Form.Item>
                            <Form.Item
                                label="Status Operasional"
                                required
                                validateStatus={errors.status ? 'error' : ''}
                                help={errors.status}
                                className="!mb-0"
                            >
                                <Select
                                    value={data.status}
                                    onChange={(value) =>
                                        setData('status', value)
                                    }
                                    options={statuses}
                                    size="large"
                                />
                            </Form.Item>
                        </div>
                        <Form.Item
                            label="Catatan"
                            validateStatus={errors.notes ? 'error' : ''}
                            help={errors.notes}
                            className="!mt-6 !mb-0"
                        >
                            <Input.TextArea
                                placeholder="Catatan tambahan mengenai aset (opsional)"
                                value={data.notes ?? ''}
                                onChange={(e) =>
                                    setData('notes', e.target.value)
                                }
                                rows={3}
                            />
                        </Form.Item>
                    </Panel>
                </div>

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
                        Simpan Perubahan
                    </Button>
                </div>
            </Form>
        </div>
    );
}

AssetEdit.layout = (page: Props) => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Aset', href: index().url },
        { title: page.asset.name, href: '#' },
    ],
});

