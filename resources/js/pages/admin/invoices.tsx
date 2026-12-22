import { Page, Paginated, Pager, Panel, Status, Table, taka } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Link, router } from '@inertiajs/react';

interface Props {
    period: string;
    totals: { billed: number; paid: number };
    invoices: Paginated<{ id: number; customer_id: number; customer: string; phone: string; amount: number; paid: number; due_date: string }>;
}

export default function Invoices({ period, totals, invoices }: Props) {
    return (
        <Page title="বিল" actions={<Button onClick={() => router.post('/admin/invoices')}>চলতি মাসের বিল তৈরি করুন</Button>}>
            <Panel>
                <div className="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                    <Input aria-label="মাস" type="month" className="w-44" value={period} onChange={(e) => router.get('/admin/invoices', { period: e.target.value })} />
                    <span>
                        মোট বিল <strong>{taka(totals.billed)}</strong> · আদায় <strong>{taka(totals.paid)}</strong> · বাকি{' '}
                        <strong className="text-destructive">{taka(totals.billed - totals.paid)}</strong>
                    </span>
                </div>
                <Table
                    head={['কাস্টমার', 'ফোন', 'বিল', 'পরিশোধ', 'শেষ তারিখ', 'অবস্থা']}
                    rows={invoices.data.map((i) => [
                        <Link className="underline" href={`/admin/customers/${i.customer_id}`}>{i.customer}</Link>,
                        i.phone,
                        taka(i.amount),
                        taka(i.paid),
                        i.due_date,
                        <Status value={i.paid >= i.amount ? 'paid' : 'due'} />,
                    ])}
                />
                <Pager page={invoices} />
            </Panel>
        </Page>
    );
}
