import {
    AppstoreOutlined,
    EyeOutlined,
    PlusOutlined,
    ScanOutlined,
} from '@ant-design/icons';
import { Head, Link, router } from '@inertiajs/react';
import { Button, Input, Modal, Select, Table, Tag } from 'antd';
import type { ColumnsType } from 'antd/es/table';
import jsQR from 'jsqr';
import { useEffect, useRef, useState } from 'react';
import {
    create,
    index,
    scan,
    show,
} from '@/actions/App/Http/Controllers/Sarpras/AssetController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';

interface AssetGroup {
    key: string;
    location_id: number | null;
    location: string;
    category_id: number | null;
    category: string | null;
    name: string;
    brand: string | null;
    model: string | null;
    jumlah: number;
    total_nilai_perolehan: string;
    jumlah_aktif: number;
    jumlah_dipinjam: number;
    jumlah_dalam_perbaikan: number;
    jumlah_dihapus: number;
}

interface AssetItem {
    id: number;
    inventory_code: string;
    name: string;
    category: string | null;
    location: string | null;
    brand: string | null;
    model: string | null;
    serial_number: string | null;
    condition: string;
    status: string;
    acquisition_year: number | null;
    acquisition_cost: string | null;
}

interface Props {
    groups: AssetGroup[];
    search: string;
    filters: { location: string | null };
    locations: { id: number; name: string }[];
}

const STATUS_COLORS: Record<string, string> = {
    Aktif: 'green',
    Dipinjam: 'blue',
    'Dalam Perbaikan': 'orange',
    Dihapus: 'default',
};

const CONDITION_COLORS: Record<string, string> = {
    Baik: 'green',
    'Kurang Baik': 'orange',
    Rusak: 'red',
};

function inventoryCodeFromQr(value: string): string {
    const raw = value.trim();
    if (!/^https?:\/\//i.test(raw)) return raw;
    try {
        const segments = new URL(raw).pathname.split('/').filter(Boolean);
        return decodeURIComponent(segments.at(-1) ?? '');
    } catch {
        return raw;
    }
}

function formatRupiah(value: string | number | null): string {
    const n = Number(value ?? 0);
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(n);
}

export default function AssetIndex({ groups, search, filters, locations }: Props) {
    const [scanOpen, setScanOpen] = useState(false);
    const [scanCode, setScanCode] = useState('');
    const [cameraActive, setCameraActive] = useState(false);
    const [cameraError, setCameraError] = useState<string | null>(null);
    const videoRef = useRef<HTMLVideoElement>(null);
    const streamRef = useRef<MediaStream | null>(null);

    const [groupOpen, setGroupOpen] = useState(false);
    const [activeGroup, setActiveGroup] = useState<AssetGroup | null>(null);
    const [items, setItems] = useState<AssetItem[]>([]);
    const [itemsLoading, setItemsLoading] = useState(false);

    const supportsCamera =
        typeof window !== 'undefined' && !!navigator.mediaDevices?.getUserMedia;

    useEffect(() => {
        if (!scanOpen || !supportsCamera) return;
        let cancelled = false;
        let timer: number | undefined;
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', { willReadFrequently: true });

        const start = async () => {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'environment' },
                });
                if (cancelled) {
                    stream.getTracks().forEach((track) => track.stop());
                    return;
                }
                streamRef.current = stream;
                if (videoRef.current) {
                    videoRef.current.srcObject = stream;
                    await videoRef.current.play();
                }
                setCameraActive(true);
                const tick = () => {
                    const video = videoRef.current;
                    if (cancelled || !video) return;
                    if (context && video.videoWidth > 0) {
                        canvas.width = video.videoWidth;
                        canvas.height = video.videoHeight;
                        context.drawImage(video, 0, 0, canvas.width, canvas.height);
                        const frame = context.getImageData(0, 0, canvas.width, canvas.height);
                        const result = jsQR(frame.data, frame.width, frame.height);
                        const value = inventoryCodeFromQr(result?.data ?? '');
                        if (value) {
                            setScanOpen(false);
                            router.get(scan(value).url);
                            return;
                        }
                    }
                    timer = window.setTimeout(tick, 250);
                };
                tick();
            } catch {
                setCameraError('Kamera tidak dapat diakses. Gunakan input kode manual.');
            }
        };
        void start();
        return () => {
            cancelled = true;
            if (timer) window.clearTimeout(timer);
            streamRef.current?.getTracks().forEach((track) => track.stop());
            streamRef.current = null;
            setCameraActive(false);
        };
    }, [scanOpen, supportsCamera]);

    const navigate = (params: Record<string, unknown>) => {
        router.get(index().url, params, { preserveState: true, preserveScroll: true });
    };

    const openGroup = async (group: AssetGroup) => {
        setActiveGroup(group);
        setGroupOpen(true);
        setItemsLoading(true);
        try {
            const params = new URLSearchParams({
                name: group.name,
                location_id: group.location_id?.toString() ?? '',
                category_id: group.category_id?.toString() ?? '',
                brand: group.brand ?? '',
                model: group.model ?? '',
            });
            const url = `/assets/group-items?${params.toString()}`;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = (await res.json()) as { items: AssetItem[] };
            setItems(data.items ?? []);
        } finally {
            setItemsLoading(false);
        }
    };

    const columns: ColumnsType<AssetGroup> = [
        {
            title: 'Lokasi',
            dataIndex: 'location',
            key: 'location',
            ellipsis: true,
            render: (text: string) => text || 'Tanpa Lokasi',
        },
        {
            title: 'Aset',
            dataIndex: 'name',
            key: 'name',
            render: (text: string, record) => {
                const spec = [record.brand, record.model].filter(Boolean).join(' ');
                const meta = [spec, record.category].filter(Boolean).join(' · ');
                return (
                    <button
                        type="button"
                        className="block w-full text-left hover:underline"
                        onClick={() => void openGroup(record)}
                    >
                        <div className="truncate font-medium text-primary" title={text}>{text}</div>
                        <div className="truncate text-xs text-muted-foreground" title={meta || undefined}>{meta || '-'}</div>
                    </button>
                );
            },
        },
        { title: 'Jumlah', dataIndex: 'jumlah', key: 'jumlah', align: 'right' },
        {
            title: 'Total Nilai',
            dataIndex: 'total_nilai_perolehan',
            key: 'total_nilai_perolehan',
            align: 'right',
            render: (v: string) => formatRupiah(v),
        },
        {
            title: 'Tersedia',
            dataIndex: 'jumlah_aktif',
            key: 'jumlah_aktif',
            align: 'right',
            render: (v: number) => <span className="font-medium text-green-600">{v}</span>,
        },
        {
            title: 'Dipinjam',
            dataIndex: 'jumlah_dipinjam',
            key: 'jumlah_dipinjam',
            align: 'right',
            render: (v: number) => <span className={v > 0 ? 'font-medium text-blue-600' : 'text-muted-foreground'}>{v}</span>,
        },
        {
            title: 'Perbaikan',
            dataIndex: 'jumlah_dalam_perbaikan',
            key: 'jumlah_dalam_perbaikan',
            align: 'right',
            render: (v: number) => <span className={v > 0 ? 'font-medium text-orange-600' : 'text-muted-foreground'}>{v}</span>,
        },
        {
            title: 'Aksi',
            key: 'actions',
            render: (_, record) => (
                <Button size="small" onClick={() => void openGroup(record)}>
                    Item
                </Button>
            ),
        },
    ];

    const itemColumns: ColumnsType<AssetItem> = [
        { title: 'Kode', dataIndex: 'inventory_code', key: 'inventory_code', render: (t) => <span className="font-bold">{t}</span> },
        { title: 'Nama', dataIndex: 'name', key: 'name' },
        { title: 'No. Seri', dataIndex: 'serial_number', key: 'serial_number', render: (t) => t ?? '-' },
        { title: 'Kondisi', dataIndex: 'condition', key: 'condition', render: (t: string) => <Tag color={CONDITION_COLORS[t] ?? 'default'}>{t}</Tag> },
        { title: 'Status', dataIndex: 'status', key: 'status', render: (t: string) => <Tag color={STATUS_COLORS[t] ?? 'default'}>{t}</Tag> },
        { title: 'Tahun', dataIndex: 'acquisition_year', key: 'acquisition_year', render: (t) => t ?? '-' },
        {
            title: 'Aksi',
            key: 'actions',
            width: 90,
            render: (_, record) => (
                <Link href={show(record.id).url}>
                    <Button size="small" icon={<EyeOutlined />}>Detail</Button>
                </Link>
            ),
        },
    ];

    const addAssetUrl = activeGroup
        ? create.url({
              query: {
                  name: activeGroup.name,
                  location_id: activeGroup.location_id ?? '',
                  category_id: activeGroup.category_id ?? '',
                  brand: activeGroup.brand ?? '',
                  model: activeGroup.model ?? '',
              },
          })
        : create().url;

    return (
        <div className="mx-auto w-full max-w-7xl space-y-6">
            <Head title="Data Aset" />
            <PageHeader
                eyebrow="Sarana Prasarana"
                title="Data Aset"
                description="Agregasi aset per lokasi dan jenis barang. Klik grup untuk melihat item."
                actions={
                    <div className="flex gap-2">
                        <Button
                            icon={<ScanOutlined />}
                            size="large"
                            onClick={() => {
                                setScanCode('');
                                setCameraError(null);
                                setScanOpen(true);
                            }}
                        >
                            Scan Kode
                        </Button>
                        <Link href={create().url}>
                            <Button type="primary" icon={<AppstoreOutlined />} size="large">
                                Aset Baru
                            </Button>
                        </Link>
                    </div>
                }
            />

            <Modal
                title="Cari aset berdasarkan kode"
                open={scanOpen}
                okText="Buka Aset"
                cancelText="Batal"
                okButtonProps={{ disabled: !scanCode.trim() }}
                onOk={() => {
                    setScanOpen(false);
                    router.get(scan(scanCode.trim()).url);
                }}
                onCancel={() => setScanOpen(false)}
            >
                {supportsCamera ? (
                    <>
                        <div className="relative mb-2 overflow-hidden rounded-xl border border-border bg-black">
                            <video ref={videoRef} className="h-56 w-full object-cover" muted playsInline />
                            {!cameraActive && !cameraError && (
                                <p className="absolute inset-0 flex items-center justify-center text-sm text-white">
                                    Menyiapkan kamera…
                                </p>
                            )}
                        </div>
                        <p className="mb-3 text-sm text-muted-foreground">
                            {cameraError ?? 'Arahkan kamera ke QR pada label aset.'}
                        </p>
                    </>
                ) : (
                    <p className="mb-3 text-sm text-muted-foreground">
                        Kamera tidak tersedia (butuh HTTPS atau localhost). Gunakan input kode manual.
                    </p>
                )}
                <p className="mb-2 text-sm text-muted-foreground">Atau masukkan kode manual:</p>
                <Input
                    placeholder="Contoh: INV-00042"
                    value={scanCode}
                    onChange={(e) => setScanCode(e.target.value)}
                    onPressEnter={() => {
                        if (scanCode.trim()) {
                            setScanOpen(false);
                            router.get(scan(scanCode.trim()).url);
                        }
                    }}
                />
            </Modal>

            <Modal
                title={
                    activeGroup
                        ? `Item: ${activeGroup.name} — ${activeGroup.location}`
                        : 'Item Aset'
                }
                open={groupOpen}
                onCancel={() => setGroupOpen(false)}
                footer={null}
                width={1100}
            >
                <div className="mb-4 flex items-center justify-between gap-2">
                    <p className="text-sm text-muted-foreground">
                        {activeGroup
                            ? `${activeGroup.brand ?? '-'} ${activeGroup.model ?? ''} · ${activeGroup.category ?? 'Tanpa kategori'}`
                            : ''}
                    </p>
                    <Link href={addAssetUrl}>
                        <Button type="primary" icon={<PlusOutlined />}>
                            Tambah Aset
                        </Button>
                    </Link>
                </div>
                <Table
                    columns={itemColumns}
                    dataSource={items}
                    rowKey="id"
                    loading={itemsLoading}
                    size="small"
                    pagination={{ pageSize: 10 }}
                    scroll={{ x: 900 }}
                />
            </Modal>

            <Panel bodyClassName="p-4 sm:p-6">
                <div className="mb-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <Input.Search
                        placeholder="Cari nama, merek, atau model..."
                        allowClear
                        defaultValue={search}
                        onSearch={(value) => navigate({ search: value, location: filters.location })}
                    />
                    <Select
                        placeholder="Lokasi"
                        allowClear
                        className="w-full"
                        value={filters.location ?? undefined}
                        onChange={(value) => navigate({ search, location: value })}
                        options={locations.map((l) => ({ value: String(l.id), label: l.name }))}
                    />
                </div>
                <Table
                    columns={columns}
                    dataSource={groups}
                    rowKey="key"
                    size="middle"
                    pagination={{ pageSize: 20, showSizeChanger: true }}
                    scroll={undefined}
                    summary={(data) => {
                        const sum = (key: keyof AssetGroup) =>
                            data.reduce((acc, row) => acc + Number(row[key] ?? 0), 0);
                        const totalNilai = data.reduce(
                            (acc, row) => acc + Number(row.total_nilai_perolehan ?? 0),
                            0,
                        );
                        return (
                            <Table.Summary.Row>
                                <Table.Summary.Cell index={0} colSpan={2}>
                                    <strong>Total ({data.length} grup)</strong>
                                </Table.Summary.Cell>
                                <Table.Summary.Cell index={1} align="right"><strong>{sum('jumlah')}</strong></Table.Summary.Cell>
                                <Table.Summary.Cell index={2} align="right"><strong>{formatRupiah(totalNilai)}</strong></Table.Summary.Cell>
                                <Table.Summary.Cell index={3} align="right"><strong>{sum('jumlah_aktif')}</strong></Table.Summary.Cell>
                                <Table.Summary.Cell index={4} align="right"><strong>{sum('jumlah_dipinjam')}</strong></Table.Summary.Cell>
                                <Table.Summary.Cell index={5} align="right"><strong>{sum('jumlah_dalam_perbaikan')}</strong></Table.Summary.Cell>
                                <Table.Summary.Cell index={6} />
                            </Table.Summary.Row>
                        );
                    }}
                />
            </Panel>
        </div>
    );
}

AssetIndex.layout = () => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Aset', href: index().url },
    ],
});
