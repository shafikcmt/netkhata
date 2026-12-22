import { Field, Page, Paginated, Pager, Panel, selectClass, Status, Table, taka, takaInput } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

interface Company { id: number; name: string; subdomain: string; status: string; plan_id: number | null; plan: string | null; fee: number | null; customers: number; paid: number }
interface Props { companies: Paginated<Company>; plans: { id: number; name: string; monthly_fee: number }[] }

export default function Companies({ companies, plans }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm({ name: '', subdomain: '', plan_id: '', admin_name: '', admin_phone: '', admin_password: '' });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/super/companies', { onSuccess: () => reset() });
    };
    const update = (c: Company, change: Partial<Company>) =>
        router.put(`/super/companies/${c.id}`, { status: c.status, plan_id: c.plan_id, ...change }, { preserveScroll: true });
    const fee = (c: Company) => {
        const amount = prompt(`${c.name}: এ মাসের ফি কত টাকা পেলেন?`, takaInput(c.fee ?? 0));
        if (amount) router.post(`/super/companies/${c.id}/fees`, { amount, period: new Date().toISOString().slice(0, 7) }, { preserveScroll: true });
    };
    const password = (c: Company) => {
        const value = prompt(`${c.name}: অ্যাডমিনের নতুন পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর)`);
        if (value) router.put(`/super/companies/${c.id}/password`, { password: value }, { preserveScroll: true });
    };
    type Key = 'name' | 'subdomain' | 'admin_name' | 'admin_phone' | 'admin_password';
    const field = (name: Key, label: string, type = 'text') => (
        <Field id={name} label={label} type={type} required autoComplete={type === 'password' ? 'new-password' : 'off'} value={data[name]} error={errors[name]} onChange={(e) => setData(name, e.target.value)} />
    );

    return (
        <Page title="কোম্পানি">
            <Panel title="নতুন কোম্পানি">
                <form onSubmit={submit} className="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {field('name', 'কোম্পানির নাম')}
                    {field('subdomain', 'কোম্পানি কোড / সাবডোমেইন')}
                    <Field id="plan_id" label="প্ল্যান" error={errors.plan_id}>
                        <select id="plan_id" className={selectClass} value={data.plan_id} onChange={(e) => setData('plan_id', e.target.value)}>
                            <option value="">প্ল্যান ছাড়া</option>
                            {plans.map((p) => (
                                <option key={p.id} value={p.id}>{p.name} — {taka(p.monthly_fee)}</option>
                            ))}
                        </select>
                    </Field>
                    {field('admin_name', 'অ্যাডমিনের নাম')}
                    {field('admin_phone', 'অ্যাডমিনের মোবাইল', 'tel')}
                    {field('admin_password', 'অ্যাডমিনের পাসওয়ার্ড', 'password')}
                    <Button className="justify-self-start" disabled={processing}>তৈরি করুন</Button>
                </form>
            </Panel>
            <Panel>
                <Table
                    head={['কোম্পানি', 'কাস্টমার', 'প্ল্যান', 'এ মাসের ফি', 'অবস্থা', '']}
                    rows={companies.data.map((c) => [
                        <div>
                            {c.name}
                            <div className="text-muted-foreground text-xs">{c.subdomain}</div>
                        </div>,
                        c.customers,
                        <select aria-label="প্ল্যান" className={`${selectClass} w-36`} value={c.plan_id ?? ''} onChange={(e) => update(c, { plan_id: e.target.value ? Number(e.target.value) : null })}>
                            <option value="">—</option>
                            {plans.map((p) => (
                                <option key={p.id} value={p.id}>{p.name}</option>
                            ))}
                        </select>,
                        taka(c.paid),
                        <Status value={c.status} />,
                        <div className="flex justify-end gap-1">
                            <Button size="sm" variant="outline" onClick={() => fee(c)}>ফি জমা</Button>
                            <Button size="sm" variant="ghost" onClick={() => password(c)}>পাসওয়ার্ড</Button>
                            <Button size="sm" variant="ghost" onClick={() => confirm('নিশ্চিত?') && update(c, { status: c.status === 'active' ? 'suspended' : 'active' })}>
                                {c.status === 'active' ? 'বন্ধ করুন' : 'চালু করুন'}
                            </Button>
                        </div>,
                    ])}
                />
                <Pager page={companies} />
            </Panel>
        </Page>
    );
}
