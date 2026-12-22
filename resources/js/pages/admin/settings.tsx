import { Field, Page, Panel, Status, Table } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

interface Props {
    settings: { name: string; phone: string | null; address: string | null; grace_days: number; auto_suspend: boolean; send_money_number: string; sandbox: boolean };
    bkashReady: boolean;
    smsReady: boolean;
    smsLogs: { id: number; phone: string; status: string; error: string | null; created_at: string }[];
}

export default function Settings({ settings, bkashReady, smsReady, smsLogs }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        ...settings,
        phone: settings.phone ?? '',
        address: settings.address ?? '',
        grace_days: String(settings.grace_days),
        app_key: '',
        app_secret: '',
        username: '',
        password: '',
        sms_url: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put('/admin/settings', { preserveScroll: true });
    };

    type Key = 'name' | 'phone' | 'address' | 'grace_days' | 'send_money_number' | 'app_key' | 'app_secret' | 'username' | 'password' | 'sms_url';
    const field = (name: Key, label: string, type = 'text', placeholder = '') => (
        <Field id={name} label={label} type={type} placeholder={placeholder} autoComplete={type === 'password' ? 'new-password' : 'off'} value={data[name]} error={errors[name]} onChange={(e) => setData(name, e.target.value)} />
    );
    const saved = (ready: boolean) => (ready ? 'সংরক্ষিত আছে, বদলাতে নতুন দিন' : '');

    return (
        <Page title="সেটিংস">
            <form onSubmit={submit} className="grid max-w-3xl gap-4">
                <Panel title="কোম্পানি ও বিল">
                    <div className="grid gap-3 sm:grid-cols-2">
                        {field('name', 'কোম্পানির নাম')}
                        {field('phone', 'ফোন')}
                        {field('address', 'ঠিকানা')}
                        {field('grace_days', 'শেষ তারিখের পর কত দিন সময়', 'number')}
                        <label className="flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={data.auto_suspend} onChange={(e) => setData('auto_suspend', e.target.checked)} />
                            বকেয়া হলে লাইন অটো বন্ধ হবে
                        </label>
                    </div>
                </Panel>
                <Panel title="bKash">
                    <div className="grid gap-3 sm:grid-cols-2">
                        {field('send_money_number', 'Send Money নম্বর (ঐচ্ছিক)')}
                        <label className="flex items-center gap-2 pt-6 text-sm">
                            <input type="checkbox" checked={data.sandbox} onChange={(e) => setData('sandbox', e.target.checked)} />
                            টেস্ট (sandbox) মোড
                        </label>
                        {field('app_key', 'App Key', 'password', saved(bkashReady))}
                        {field('app_secret', 'App Secret', 'password', saved(bkashReady))}
                        {field('username', 'API Username', 'password', saved(bkashReady))}
                        {field('password', 'API Password', 'password', saved(bkashReady))}
                    </div>
                </Panel>
                <Panel title="SMS">
                    {field('sms_url', 'SMS API-এর URL ({to} ও {message} সহ)', 'password', saved(smsReady) || 'https://sms.example.com/send?key=...&to={to}&msg={message}')}
                </Panel>
                <div>
                    <Button disabled={processing}>সংরক্ষণ করুন</Button>
                </div>
            </form>
            <Panel title="সাম্প্রতিক SMS" className="max-w-3xl">
                <Table head={['নম্বর', 'অবস্থা', 'সমস্যা']} rows={smsLogs.map((l) => [l.phone, <Status value={l.status} />, l.error ?? '—'])} />
            </Panel>
        </Page>
    );
}
