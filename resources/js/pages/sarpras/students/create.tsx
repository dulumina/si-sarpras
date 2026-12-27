import { Head, useForm } from '@inertiajs/react';
import { Alert, App, Button, Form, Input } from 'antd';
import {
    index,
    store,
} from '@/actions/App/Http/Controllers/Sarpras/StudentController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';

export default function StudentCreate() {
    const { message } = App.useApp();
    const { data, setData, post, processing, errors } = useForm({
        student_number: '',
        name: '',
        class_name: '',
        email: '',
        phone: '',
    });

    const onFinish = () => {
        post(store().url, {
            onSuccess: () => message.success('Data siswa dan akun login berhasil dibuat.'),
        });
    };

    return (
        <div className="mx-auto w-full max-w-5xl space-y-6">
            <Head title="Tambah Siswa/Mahasiswa" />
            <PageHeader
                eyebrow="Sarana Prasarana / Siswa & Mahasiswa"
                title="Tambah Data"
                description="Tambahkan data siswa/mahasiswa. Akun login dibuat otomatis."
            />

            <Form layout="vertical" onFinish={onFinish}>
                <Panel title="Data siswa/mahasiswa">
                    <div className="mb-6">
                        <Alert
                            type="info"
                            showIcon
                            message="Akun login otomatis dibuat"
                            description="Email wajib diisi sebagai username login. Akun langsung aktif dengan password awal default; sampaikan password ke mahasiswa secara langsung dan minta ganti saat login pertama."
                        />
                    </div>
                    <div className="grid gap-6 sm:grid-cols-2">
                        <Form.Item
                            label="NIS / Nomor Induk"
                            required
                            validateStatus={errors.student_number ? 'error' : ''}
                            help={errors.student_number}
                            className="!mb-0"
                        >
                            <Input
                                placeholder="mis. STD-00001"
                                value={data.student_number}
                                onChange={(e) => setData('student_number', e.target.value)}
                                size="large"
                            />
                        </Form.Item>
                        <Form.Item
                            label="Nama"
                            required
                            validateStatus={errors.name ? 'error' : ''}
                            help={errors.name}
                            className="!mb-0"
                        >
                            <Input
                                placeholder="Nama lengkap"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                size="large"
                            />
                        </Form.Item>
                        <Form.Item
                            label="Kelas"
                            validateStatus={errors.class_name ? 'error' : ''}
                            help={errors.class_name}
                            className="!mb-0"
                        >
                            <Input
                                placeholder="mis. XII-A"
                                value={data.class_name}
                                onChange={(e) => setData('class_name', e.target.value)}
                                size="large"
                            />
                        </Form.Item>
                        <Form.Item
                            label="Email"
                            required
                            validateStatus={errors.email ? 'error' : ''}
                            help={errors.email}
                            className="!mb-0"
                        >
                            <Input
                                type="email"
                                placeholder="email@contoh.com"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                size="large"
                            />
                        </Form.Item>
                        <Form.Item
                            label="No. HP"
                            required
                            validateStatus={errors.phone ? 'error' : ''}
                            help={errors.phone}
                            className="!mb-0"
                        >
                            <Input
                                placeholder="mis. 08123456789"
                                value={data.phone}
                                onChange={(e) => setData('phone', e.target.value)}
                                size="large"
                            />
                        </Form.Item>
                    </div>
                </Panel>

                <div className="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button size="large" href={index().url}>
                        Batal
                    </Button>
                    <Button type="primary" htmlType="submit" loading={processing} size="large">
                        Simpan
                    </Button>
                </div>
            </Form>
        </div>
    );
}

StudentCreate.layout = () => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Siswa & Mahasiswa', href: index().url },
        { title: 'Baru', href: '#' },
    ],
});
