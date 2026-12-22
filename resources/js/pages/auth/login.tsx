import { Head, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import { Field } from '@/components/nk';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/auth-layout';
import { type SharedData } from '@/types';

export default function Login({ status, fixedCompany }: { status?: string; fixedCompany?: string }) {
    const { company, flash } = usePage<SharedData>().props;
    const { data, setData, post, processing, errors, reset } = useForm<{ company: string; login: string; password: string; remember: boolean }>({
        company: localStorageGet(),
        login: '',
        password: '',
        remember: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        try {
            localStorage.setItem('company', data.company);
        } catch {
            // Remembering the code is only a convenience.
        }
        post(route('login'), { onFinish: () => reset('password') });
    };

    return (
        <AuthLayout title={fixedCompany ? (company?.name ?? 'NetKhata') : 'NetKhata-তে লগইন'} description="আপনার তথ্য দিয়ে প্রবেশ করুন">
            <Head title="লগইন" />
            <form className="flex flex-col gap-4" onSubmit={submit}>
                {!fixedCompany && (
                    <Field id="company" label="কোম্পানি কোড" placeholder="যেমন gita" autoComplete="organization" value={data.company} onChange={(e) => setData('company', e.target.value)} />
                )}
                <Field id="login" label="মোবাইল নম্বর বা ইমেইল" required autoFocus autoComplete="username" value={data.login} error={errors.login} onChange={(e) => setData('login', e.target.value)} />
                <Field id="password" label="পাসওয়ার্ড" type="password" required autoComplete="current-password" value={data.password} error={errors.password} onChange={(e) => setData('password', e.target.value)} />
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={data.remember} onChange={(e) => setData('remember', e.target.checked)} /> মনে রাখুন
                </label>
                <Button type="submit" className="w-full" disabled={processing}>
                    {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                    লগইন
                </Button>
                <p className="text-muted-foreground text-center text-xs">পাসওয়ার্ড ভুলে গেলে আপনার ইন্টারনেট কোম্পানিকে জানান।</p>
            </form>
            {(status || flash?.error) && <p className="text-destructive text-center text-sm">{status ?? flash.error}</p>}
        </AuthLayout>
    );
}

function localStorageGet() {
    try {
        return localStorage.getItem('company') ?? '';
    } catch {
        return '';
    }
}
