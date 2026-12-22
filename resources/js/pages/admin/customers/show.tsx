import { Field, methodNames, Page, Panel, selectClass, Status, Table, taka, takaInput } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { Link, router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

interface Props {
    customer: { id: number; name: string; phone: string; address: string | null; zone: string | null; package: string; router: string | null; pppoe_username: string | null; billing_day: number; line_status: string; active: boolean; due: number; credit: number };
    invoices: { id: number; period: string; amount: number; paid: number; due_date: string }[];
    payments: { id: number; amount: number; method: string; status: string; trx_id: string | null; received_at: string }[];
}

export default function CustomerShow({ customer: c, invoices, payments }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm({ amount: takaInput(c.due), method: 'cash', trx_id: '' });
    const base = `/admin/customers/${c.id}`;
    const turn = c.line_status === 'active' ? 'suspended' : 'active';

    const pay = (e: FormEvent) => {
        e.preventDefault();
        post(`${base}/payments`, { onSuccess: () => reset() });
    };

    const changeBill = (i: Props['invoices'][number]) => {
        const amount = prompt(`${i.period} মাসের বিল কত টাকা হবে? (ছাড় দিলে কম লিখুন, মাফ করলে 0)`, String(i.amount / 100));
        if (amount !== null && amount.trim() !== '') router.put(`/admin/invoices/${i.id}`, { amount: amount.trim() }, { preserveScroll: true, onError: (e) => alert(e.amount) });
    };
    const cancel = (p: Props['payments'][number]) =>
        confirm(`${taka(p.amount)} পেমেন্টটি ভুল ছিল? বাতিল করলে বকেয়া আবার ফিরে আসবে।`) && router.post(`/admin/payments/${p.id}/void`, {}, { preserveScroll: true });

    const info: [string, React.ReactNode][] = [
        ['ফোন', c.phone],
        ['ঠিকানা', c.address ?? '—'],
        ['জোন', c.zone ?? '—'],
        ['প্যাকেজ', c.package],
        ['বিলের তারিখ', `প্রতি মাসের ${c.billing_day}`],
        ['রাউটার', c.router ?? '—'],
        ['PPPoE', c.pppoe_username ?? '—'],
        ['লাইন', <Status value={c.line_status} />],
        ['বকেয়া', <strong className={c.due > 0 ? 'text-destructive' : ''}>{taka(c.due)}</strong>],
        ['অগ্রিম জমা', taka(c.credit)],
    ];

    return (
        <Page
            title={c.name}
            actions={
                <>
                    <Button asChild variant="outline">
                        <Link href={`${base}/edit`}>সম্পাদনা</Link>
                    </Button>
                    <Button variant="outline" onClick={() => router.post(`${base}/bill`, {}, { preserveScroll: true })}>
                        এ মাসের বিল
                    </Button>
                    <Button
                        variant={turn === 'suspended' ? 'destructive' : 'default'}
                        onClick={() => confirm(turn === 'suspended' ? 'লাইন বন্ধ করবেন?' : 'লাইন চালু করবেন?') && router.post(`${base}/line`, { status: turn }, { preserveScroll: true })}
                    >
                        {turn === 'suspended' ? 'লাইন বন্ধ করুন' : 'লাইন চালু করুন'}
                    </Button>
                </>
            }
        >
            <div className="grid gap-4 lg:grid-cols-2">
                <Panel title="তথ্য">
                    <dl className="grid grid-cols-[8rem_1fr] gap-y-2 text-sm">
                        {info.map(([k, v]) => (
                            <div key={k} className="contents">
                                <dt className="text-muted-foreground">{k}</dt>
                                <dd>{v}</dd>
                            </div>
                        ))}
                    </dl>
                </Panel>
                <Panel title="পেমেন্ট নিন">
                    <form onSubmit={pay} className="grid gap-3">
                        <Field id="amount" label="টাকা" inputMode="decimal" required value={data.amount} error={errors.amount} onChange={(e) => setData('amount', e.target.value)} />
                        <Field id="method" label="মাধ্যম" error={errors.method}>
                            <select id="method" className={selectClass} value={data.method} onChange={(e) => setData('method', e.target.value)}>
                                {['cash', 'bkash', 'nagad', 'bank'].map((m) => (
                                    <option key={m} value={m}>{methodNames[m]}</option>
                                ))}
                            </select>
                        </Field>
                        {data.method !== 'cash' && (
                            <Field id="trx_id" label="TrxID" value={data.trx_id} error={errors.trx_id} onChange={(e) => setData('trx_id', e.target.value)} />
                        )}
                        <Button disabled={processing}>পেমেন্ট নিলাম</Button>
                    </form>
                </Panel>
            </div>
            <Panel title="বিল">
                <Table
                    head={['মাস', 'বিল', 'পরিশোধ', 'শেষ তারিখ', 'অবস্থা', '']}
                    rows={invoices.map((i) => [
                        i.period,
                        taka(i.amount),
                        taka(i.paid),
                        i.due_date,
                        <Status value={i.paid >= i.amount ? 'paid' : 'due'} />,
                        <Button size="sm" variant="ghost" onClick={() => changeBill(i)}>বিল বদলান</Button>,
                    ])}
                />
            </Panel>
            <Panel title="পেমেন্ট">
                <Table
                    head={['তারিখ', 'টাকা', 'মাধ্যম', 'TrxID', 'অবস্থা', '']}
                    rows={payments.map((p) => [
                        p.received_at.slice(0, 10),
                        taka(p.amount),
                        methodNames[p.method] ?? p.method,
                        p.trx_id ?? '—',
                        <Status value={p.status} />,
                        <div className="flex items-center justify-end gap-2">
                            <Link className="underline" href={`/receipt/${p.id}`}>রসিদ</Link>
                            {p.status === 'verified' && p.method !== 'bkash_online' && (
                                <Button size="sm" variant="ghost" className="text-destructive" onClick={() => cancel(p)}>বাতিল</Button>
                            )}
                        </div>,
                    ])}
                />
            </Panel>
        </Page>
    );
}
