import { Head, useForm } from '@inertiajs/react';
import { App, Button, Form, Input, Switch } from 'antd';
import {
    index,
    update,
} from '@/actions/App/Http/Controllers/Sarpras/StudentController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';

interface Props {
    student: {
        id: number;
        student_number: string;
        name: string;
        class_name: string | null;
        email: string | null;
        phone: string | null;
        is_active: boolean;
    };
}

export default function StudentEdit({ student }: Props) {
    const { message } = App.useApp();
    const { data, setData, put, processing, errors } = useForm({
        student_number: student.student_number,
        name: student.name,
        class_name: student.class_name ?? '',
        email: student.email ?? '',
        phone: student.phone ?? '',
        is_active: student.is_active,
    });

    const onFinish = () => {
        put(update(student.id).url, {
            onSuccess: () => message.success('Data berhasil diperbarui'),
        });
    };

    return (
        <div className="mx-auto w-full max-w-5xl space-y-6">
            <Head title={`Edit ${student.name}`} />
            <PageHeader
                eyebrow="Sarana Prasarana / Siswa & Mahasiswa"
                title="Edit Data"
                description="Perbarui data siswa/mahasiswa."
            />

            <Form layout="vertical" onFinish={onFinish}>
                <Panel title="Data siswa/mahasiswa">
                    <div className="grid gap-6 sm:grid-cols-2">
                        <Form.Item label="NIS / Nomor Induk" required validateStatus={errors.student_number ? 'error' : ''} help={errors.student_number} className="!mb-0">
                            <Input value={data.student_number} onChange={(e) => setData('student_number', e.target.value)} size="large" />
                        </Form.Item>
                        <Form.Item label="Nama" required validateStatus={errors.name ? 'error' : ''} help={errors.name} className="!mb-0">
                            <Input value={data.name} onChange={(e) => setData('name', e.target.value)} size="large" />
                        </Form.Item>
                        <Form.Item label="Kelas" validateStatus={errors.class_name ? 'error' : ''} help={errors.class_name} className="!mb-0">
                            <Input value={data.class_name} onChange={(e) => setData('class_name', e.target.value)} size="large" />
                        </Form.Item>
                        <Form.Item label="Email" required validateStatus={errors.email ? 'error' : ''} help={errors.email} className="!mb-0">
                            <Input type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} size="large" />
                        </Form.Item>
                        <Form.Item label="No. HP" required validateStatus={errors.phone ? 'error' : ''} help={errors.phone} className="!mb-0">
                            <Input placeholder="mis. 08123456789" value={data.phone} onChange={(e) => setData('phone', e.target.value)} size="large" />
                        </Form.Item>
                        <Form.Item label="Aktif" className="!mb-0">
                            <Switch checked={data.is_active} onChange={(v) => setData('is_active', v)} />
                        </Form.Item>
                    </div>
                </Panel>

                <div className="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button size="large" href={index().url}>Batal</Button>
                    <Button type="primary" htmlType="submit" loading={processing} size="large">Simpan Perubahan</Button>
                </div>
            </Form>
        </div>
    );
}

StudentEdit.layout = (page: Props) => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Siswa & Mahasiswa', href: index().url },
        { title: page.student.name, href: '#' },
    ],
});
