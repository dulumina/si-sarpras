import { DownloadOutlined, InboxOutlined } from '@ant-design/icons';
import { Head, useForm } from '@inertiajs/react';
import { Alert, App, Button, Form, Upload } from 'antd';
import type { UploadFile } from 'antd';
import {
    importCsv,
    index,
    template,
} from '@/actions/App/Http/Controllers/Sarpras/StudentController';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';

export default function StudentImport() {
    const { message } = App.useApp();
    const { data, setData, post, processing, errors } = useForm<{ file: File | null }>({
        file: null,
    });

    const onFinish = () => {
        if (!data.file) {
            message.error('Pilih file CSV terlebih dulu.');
            return;
        }
        post(importCsv().url, {
            forceFormData: true,
            onSuccess: () => message.success('Import diproses'),
        });
    };

    const fileList: UploadFile[] = data.file
        ? [{ uid: '-1', name: data.file.name, status: 'done' }]
        : [];

    return (
        <div className="mx-auto w-full max-w-4xl space-y-6">
            <Head title="Import Siswa/Mahasiswa" />
            <PageHeader
                eyebrow="Sarana Prasarana / Siswa & Mahasiswa"
                title="Import Data (CSV)"
                description="Unggah file CSV untuk menambah atau memperbarui data siswa/mahasiswa berdasarkan NIS/NIM."
                actions={
                    <Button icon={<DownloadOutlined />} href={template().url}>
                        Unduh Template
                    </Button>
                }
            />

            <Panel title="Unggah CSV">
                <div className="space-y-4">
                    <Alert
                        type="info"
                        showIcon
                        message="Format kolom"
                        description="Header wajib: student_number, name, email. Opsional: class_name, phone. Baris dengan NIS yang sama akan diperbarui. Akun login otomatis dibuat/aktif dengan password awal default (admin sampaikan ke mahasiswa secara langsung)."
                    />
                    <Form layout="vertical" onFinish={onFinish}>
                        <Form.Item
                            label="File CSV"
                            required
                            validateStatus={errors.file ? 'error' : ''}
                            help={errors.file}
                        >
                            <Upload.Dragger
                                accept=".csv,text/csv"
                                maxCount={1}
                                fileList={fileList}
                                beforeUpload={(file) => {
                                    setData('file', file);
                                    return false;
                                }}
                                onRemove={() => setData('file', null)}
                            >
                                <p className="ant-upload-drag-icon">
                                    <InboxOutlined />
                                </p>
                                <p className="ant-upload-text">Klik atau seret file CSV ke sini</p>
                                <p className="ant-upload-hint">Maks 2 MB. Gunakan template agar format sesuai.</p>
                            </Upload.Dragger>
                        </Form.Item>
                        <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <Button size="large" href={index().url}>Batal</Button>
                            <Button type="primary" htmlType="submit" loading={processing} size="large">
                                Import
                            </Button>
                        </div>
                    </Form>
                </div>
            </Panel>
        </div>
    );
}

StudentImport.layout = () => ({
    breadcrumbs: [
        { title: 'Sarana Prasarana', href: '#' },
        { title: 'Siswa & Mahasiswa', href: index().url },
        { title: 'Import', href: '#' },
    ],
});
