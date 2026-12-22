import { Field, methodNames, Page, Panel, selectClass, Status, Table, taka, takaInput } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

interface Props {
    account: { name: string; package: string; price: number; speed: number; line_status: string; due: number; credit: number; due_date: string | null };
    bkashReady: boolean;
    sendMoneyNumber: string | null;
    invoices: { id: number; period: string; amount: number; paid: number; due_date: string }[];
    payments: { id: number; amount: number; method: string; status: string; trx_id: string | null; received_at: string }[];
    packages: { id: number; name: string; price: number }[];
    complaints: { id: number; type: string; message: string; status: string; reply: string | null }[];
}

export default function PortalHome({ account, bkashReady, sendMoneyNumber, invoices, payments, packages, complaints }: Props) {
    const online = useForm({ amount: takaInput(account.due) });
    const sent = useForm({ amount: takaInput(account.due), trx_id: '' });
    const ask = useForm({ type: 'complaint', package_id: '', message: '' });
    const submit = (form: typeof online | typeof sent | typeof ask, url: string) => (e: FormEvent) => {
        e.preventDefault();
        form.post(url, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <Page title={`স্বাগতম, ${account.name}`}>
            <Panel>
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-muted-foreground text-sm">বকেয়া বিল</p>
                        <p className={`text-4xl font-bold ${account.due > 0 ? 'text-destructive' : ''}`}>{taka(account.due)}</p>
                        {account.due > 0 && <p className="text-sm">শেষ তারিখ: {account.due_date}</p>}
                        {account.credit > 0 && <p className="text-sm">অগ্রিম জমা: {taka(account.credit)}</p>}
                    </div>
                    <div className="text-sm">
                        <p>{account.package} · {account.speed} Mbps · {taka(account.price)}/মাস</p>
                        <p className="mt-1">লাইন: <Status value={account.line_status} /></p>
                    </div>
                </div>
            </Panel>
            {(bkashReady || sendMoneyNumber) && (
                <div className="grid gap-4 md:grid-cols-2">
                    {bkashReady && (
                        <Panel title="bKash দিয়ে বিল দিন">
                            <form onSubmit={submit(online, '/me/bkash')} className="grid gap-3">
                                <Field id="online_amount" label="টাকা" inputMode="decimal" required value={online.data.amount} error={online.errors.amount} onChange={(e) => online.setData('amount', e.target.value)} />
                                <Button disabled={online.processing}>বিল পরিশোধ করুন</Button>
                            </form>
                        </Panel>
                    )}
                    {sendMoneyNumber && (
                        <Panel title={`Send Money: ${sendMoneyNumber}`}>
                            <form onSubmit={submit(sent, '/me/payments')} className="grid gap-3">
                                <Field id="amount" label="কত টাকা পাঠিয়েছেন" inputMode="decimal" required value={sent.data.amount} error={sent.errors.amount} onChange={(e) => sent.setData('amount', e.target.value)} />
                                <Field id="trx_id" label="TrxID" required value={sent.data.trx_id} error={sent.errors.trx_id} onChange={(e) => sent.setData('trx_id', e.target.value)} />
                                <Button variant="outline" disabled={sent.processing}>জানিয়ে দিন</Button>
                            </form>
                        </Panel>
                    )}
                </div>
            )}
            <Panel title="বিল">
                <Table head={['মাস', 'বিল', 'পরিশোধ', 'অবস্থা']} rows={invoices.map((i) => [i.period, taka(i.amount), taka(i.paid), <Status value={i.paid >= i.amount ? 'paid' : 'due'} />])} />
            </Panel>
            <Panel title="পেমেন্ট">
                <Table
                    head={['তারিখ', 'টাকা', 'মাধ্যম', 'অবস্থা', '']}
                    rows={payments.map((p) => [p.received_at.slice(0, 10), taka(p.amount), methodNames[p.method] ?? p.method, <Status value={p.status} />, <Link className="underline" href={`/receipt/${p.id}`}>রসিদ</Link>])}
                />
            </Panel>
            <Panel title="অভিযোগ বা প্যাকেজ বদল">
                <form onSubmit={submit(ask, '/me/complaints')} className="grid gap-3">
                    <Field id="type" label="ধরন">
                        <select id="type" className={selectClass} value={ask.data.type} onChange={(e) => ask.setData('type', e.target.value)}>
                            <option value="complaint">লাইনের অভিযোগ</option>
                            <option value="package_change">প্যাকেজ বদল</option>
                        </select>
                    </Field>
                    {ask.data.type === 'package_change' && (
                        <Field id="package_id" label="নতুন প্যাকেজ" error={ask.errors.package_id}>
                            <select id="package_id" className={selectClass} value={ask.data.package_id} onChange={(e) => ask.setData('package_id', e.target.value)}>
                                <option value="">বেছে নিন</option>
                                {packages.map((p) => (
                                    <option key={p.id} value={p.id}>{p.name} — {taka(p.price)}</option>
                                ))}
                            </select>
                        </Field>
                    )}
                    <Field id="message" label="বিস্তারিত" required value={ask.data.message} error={ask.errors.message} onChange={(e) => ask.setData('message', e.target.value)} />
                    <Button className="justify-self-start" disabled={ask.processing}>পাঠান</Button>
                </form>
                {complaints.map((c) => (
                    <div key={c.id} className="mt-3 border-t pt-3 text-sm">
                        <Status value={c.status} /> {c.message}
                        {c.reply && <p className="text-muted-foreground">উত্তর: {c.reply}</p>}
                    </div>
                ))}
            </Panel>
        </Page>
    );
}
