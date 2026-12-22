import { Page, Paginated, Pager, Panel, Stat, Status, taka, takaInput } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { router } from '@inertiajs/react';
import { Banknote } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface Customer { id: number; name: string; phone: string; address: string | null; due: number; line_status: string }

function Card({ c }: { c: Customer }) {
    const [amount, setAmount] = useState(takaInput(c.due));
    const [busy, setBusy] = useState(false);
    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (confirm(`${c.name}-এর কাছ থেকে ৳${amount} নিলেন?`)) {
            router.post(`/collect/customers/${c.id}`, { amount }, { onStart: () => setBusy(true), onFinish: () => setBusy(false) });
        }
    };

    return (
        <Panel>
            <div className="flex items-start justify-between gap-2">
                <div>
                    <p className="font-semibold">{c.name}</p>
                    <a className="text-primary text-sm underline" href={`tel:${c.phone}`}>{c.phone}</a>
                    <p className="text-muted-foreground text-sm">{c.address}</p>
                </div>
                <div className="text-right">
                    <p className={c.due > 0 ? 'text-destructive font-bold' : 'font-bold'}>{taka(c.due)}</p>
                    <Status value={c.line_status} />
                </div>
            </div>
            <form onSubmit={submit} className="mt-3 flex gap-2">
                <Input aria-label="টাকা" inputMode="decimal" required placeholder="টাকা" value={amount} onChange={(e) => setAmount(e.target.value)} />
                <Button disabled={busy}>পেমেন্ট নিলাম</Button>
            </form>
        </Panel>
    );
}

export default function CollectHome({ customers, search, today }: { customers: Paginated<Customer>; search: string | null; today: number }) {
    const [term, setTerm] = useState(search ?? '');

    return (
        <Page title="আমার জোনের বকেয়া">
            <Stat label="আজ আমি আদায় করেছি" value={taka(today)} icon={Banknote} />
            <form className="flex gap-2" onSubmit={(e) => { e.preventDefault(); router.get('/collect', { search: term }); }}>
                <Input aria-label="খুঁজুন" placeholder="নাম বা ফোন" value={term} onChange={(e) => setTerm(e.target.value)} />
                <Button variant="outline">খুঁজুন</Button>
            </form>
            {customers.data.length === 0 && <p className="text-muted-foreground text-sm">কেউ নেই।</p>}
            <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                {customers.data.map((c) => (
                    <Card key={`${c.id}-${c.due}`} c={c} />
                ))}
            </div>
            <Pager page={customers} />
        </Page>
    );
}
