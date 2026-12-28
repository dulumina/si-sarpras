import { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { App, Button, DatePicker, Form, Input, Select } from 'antd';
import dayjs from 'dayjs';
import {
    index,
    store,
} from '@/actions/App/Http/Controllers/Sarpras/LoanRequestController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';

interface AssetOption {
    value: number;
    label: string;
    unit_id: number | null;
    unit: string | null;
}

interface Props {
    assets: AssetOption[];
    units: { id: number; name: string }[];
}

const DATETIME_FORMAT = 'YYYY-MM-DD HH:mm';

export default function LoanCreate({ assets, units }: Props) {
    const { message } = App.useApp();
    const [unitId, setUnitId] = useState<number | null>(null);
    const { data, setData, post, processing, errors } = useForm({
        purpose: '',
        borrowed_at: '',
        due_at: '',
        asset_ids: [] as number[],
    });

    const assetOptions =
        unitId === null
            ? assets
            : assets.filter(
                  (asset) =>
                      asset.unit_id === unitId ||
                      data.asset_ids.includes(asset.value),
              );

    const onFinish = () => {
        post(store().url, {
            onSuccess: () => message.success('Pengajuan berhasil dikirim'),
        });
    };

    return (
        <div className="mx-auto w-full max-w-5xl space-y-6">
            <Head title="Ajukan Peminjaman" />
            <PageHeader
                eyebrow="Sarana Prasarana / Peminjaman"
                title="Ajukan Peminjaman"
                description="Ajukan peminjaman satu atau beberapa aset (termasuk ruangan/gedung yang terdaftar sebagai aset)."
            />

            <Form layout="vertical" onFinish={onFinish}>
                <Panel title="Detail pengajuan">
                    <div className="space-y-6">
                        <Form.Item
                            label="Keperluan"
                            required
                            validateStatus={errors.purpose ? 'error' : ''}
                            help={errors.purpose}
                            className="!mb-0"
                        >
                            <Input.TextArea
                                placeholder="mis. Rapat koordinasi unit"
                                value={data.purpose}
                                onChange={(e) =>
                                    setData('purpose', e.target.value)
                                }
                                rows={3}
                            />
                        </Form.Item>
                        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <Form.Item
                                label="Waktu Mulai"
                                required
                                validateStatus={errors.borrowed_at ? 'error' : ''}
                                help={errors.borrowed_at}
                                className="!mb-0"
                            >
                                <DatePicker
                                    showTime
                                    format={DATETIME_FORMAT}
                                    value={
                                        data.borrowed_at
                                            ? dayjs(data.borrowed_at)
                                            : undefined
                                    }
                                    onChange={(value) =>
                                        setData(
                                            'borrowed_at',
                                            value
                                                ? value.format(DATETIME_FORMAT)
                                                : '',
                                        )
                                    }
                                    className="w-full"
                                />
                            </Form.Item>
                            <Form.Item
                                label="Batas Pengembalian"
                                required
                                validateStatus={errors.due_at ? 'error' : ''}
                                help={errors.due_at}
                                className="!mb-0"
                            >
                                <DatePicker
                                    showTime
                                    format={DATETIME_FORMAT}
                                    value={
                                        data.due_at
                                            ? dayjs(data.due_at)
                                            : undefined
                                    }
                                    onChange={(value) =>
                                        setData(
                                            'due_at',
                                            value
                                                ? value.format(DATETIME_FORMAT)
                                                : '',
                                        )
                                    }
                                    className="w-full"
                                />
                            </Form.Item>
                        </div>
                    </div>
                </Panel>

                <Panel
                    title="Aset yang Dipinjam"
                    description="Pilih minimal satu aset. Jadwal yang bertabrakan akan ditolak."
                    className="mt-6"
                >
                    <Form.Item label="Unit (opsional)" className="!mb-0">
                        <Select
                            allowClear
                            placeholder="Semua unit"
                            className="w-full"
                            value={unitId ?? undefined}
                            onChange={(value) => setUnitId(value ?? null)}
                            options={units.map((unit) => ({
                                value: unit.id,
                                label: unit.name,
                            }))}
                            showSearch
                            optionFilterProp="label"
                        />
                    </Form.Item>
                    <Form.Item
                        label="Aset"
                        required
                        validateStatus={errors.asset_ids ? 'error' : ''}
                        help={errors.asset_ids}
                        className="!mb-0"
                    >
                        <Select
                            mode="multiple"
                            placeholder="Cari nama barang atau unit"
                            showSearch
                            filterOption={(input, option) => {
                                const asset = option as unknown as AssetOption;
                                const query = input.toLowerCase();

                                return (
                                    (asset.label ?? '')
                                        .toLowerCase()
                                        .includes(query) ||
                                    (asset.unit ?? '')
                                        .toLowerCase()
                                        .includes(query)
                                );
                            }}
                            optionRender={(option) => {
                                const asset = option.data as AssetOption;

                                return (
                                    <div className="flex flex-col">
                                        <span>{asset.label}</span>
                                        <span className="text-xs opacity-60">
                                            Unit: {asset.unit ?? 'Tanpa unit'}
                                        </span>
                                    </div>
                                );
                            }}
                            value={data.asset_ids}
                            onChange={(value) =>
                                setData('asset_ids', value)
                            }
                            options={assetOptions}
                        />
                    </Form.Item>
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
                        Kirim Pengajuan
                    </Button>
                </div>
            </Form>
        </div>
    );
}

LoanCreate.layout = () => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Peminjaman', href: index().url },
        { title: 'Baru', href: '#' },
    ],
});
