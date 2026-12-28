import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

export default function Register() {
    return (
        <>
            <Head title="Register" />
            <Form
                {...store.form()}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="student_number">NIM <span className="text-destructive">*</span></Label>
                                <Input
                                    id="student_number"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    name="student_number"
                                    placeholder="Masukkan NIM"
                                />
                                <InputError message={errors.student_number} className="mt-2" />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Nama lengkap <span className="text-destructive">*</span></Label>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    tabIndex={2}
                                    name="name"
                                    placeholder="Nama lengkap"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="class_name">Kelas / Program Studi <span className="text-muted-foreground">(opsional)</span></Label>
                                <Input
                                    id="class_name"
                                    type="text"
                                    tabIndex={3}
                                    name="class_name"
                                    placeholder="Opsional"
                                />
                                <InputError message={errors.class_name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email <span className="text-destructive">*</span></Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={4}
                                    autoComplete="email"
                                    name="email"
                                    placeholder="email@example.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="phone">No. HP <span className="text-destructive">*</span></Label>
                                <Input
                                    id="phone"
                                    type="text"
                                    required
                                    tabIndex={5}
                                    name="phone"
                                    placeholder="08123456789"
                                />
                                <InputError message={errors.phone} />
                            </div>

                            <p className="text-sm text-muted-foreground">
                                Akun menunggu aktivasi admin di menu Mahasiswa. Setelah aktif, hubungi admin untuk mendapatkan password awal, lalu ganti password saat login pertama.
                            </p>

                            <Button type="submit" className="mt-2 w-full" tabIndex={6} data-test="register-user-button">
                                {processing && <Spinner />}
                                Buat akun
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Sudah punya akun?{' '}
                            <TextLink href={login()} tabIndex={7}>
                                Log in
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Daftar Mahasiswa',
    description: 'Isi data untuk membuat akun peminjaman sarpras. Email wajib sebagai username login.',
};
