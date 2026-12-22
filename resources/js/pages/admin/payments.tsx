import { methodNames, Page, Paginated, Pager, Panel, Status, Table, taka } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { Link, router } from '@inertiajs/react';

interface Payment { id: number; customer_id: number; customer: string; amount: number; method: string; status: string; trx_id: string | null; collector: string | null; received_at: string }

export default function Payments({ payments, status }: { payments: Paginated<Payment>; status?: string }) {
    const review = (id: number, approve: boolean) =>
        confirm(approve ? 'টাকা পেয়েছেন, নিশ্চিত?' : 'বাতিল করবেন?') && router.put(`/admin/payments/${id}`, { approve }, { preserveScroll: true });

    return (
        <Page
            title="পেমেন্ট"
            actions={
                <Button asChild variant="outline">
                    <Link href={status === 'pending' ? '/admin/payments' : '/admin/payments?status=pending'}>
                        {status === 'pending' ? 'সব দেখুন' : 'শুধু যাচাই বাকি'}
                    </Link>
                </Button>
            }
        >
            <Panel>
                <Table
                    head={['সময়', 'কাস্টমার', 'টাকা', 'মাধ্যম', 'TrxID', 'কে নিল', 'অবস্থা', '']}
                    rows={payments.data.map((p) => [
                        p.received_at,
                        <Link className="underline" href={`/admin/customers/${p.customer_id}`}>{p.customer}</Link>,
                        taka(p.amount),
                        methodNames[p.method] ?? p.method,
                        p.trx_id ?? '—',
                        p.collector ?? '—',
                        <Status value={p.status} />,
                        p.status === 'pending' ? (
                            <div className="flex gap-1">
                                <Button size="sm" onClick={() => review(p.id, true)}>অনুমোদন</Button>
                                <Button size="sm" variant="outline" onClick={() => review(p.id, false)}>বাতিল</Button>
                            </div>
                        ) : (
                            <Link className="underline" href={`/receipt/${p.id}`}>রসিদ</Link>
                        ),
                    ])}
                />
                <Pager page={payments} />
            </Panel>
        </Page>
    );
}
