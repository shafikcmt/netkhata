import { methodNames, Page, Panel, Stat, Table, taka } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';
import { AlertCircle, Banknote, MessageSquare, TrendingDown, TrendingUp, Users, WifiOff, Wrench } from 'lucide-react';

interface Props {
    stats: { customers: number; suspended: number; due: number; income: number; expense: number; pendingPayments: number; lineTasks: number; complaints: number };
    recent: { id: number; customer: string; amount: number; method: string; received_at: string }[];
}

export default function Dashboard({ stats, recent }: Props) {
    return (
        <Page
            title="ড্যাশবোর্ড"
            actions={
                <Button asChild>
                    <Link href="/admin/customers/create">নতুন কাস্টমার</Link>
                </Button>
            }
        >
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <Stat label="সক্রিয় কাস্টমার" value={stats.customers} icon={Users} href="/admin/customers" />
                <Stat label="মোট বকেয়া" value={taka(stats.due)} icon={AlertCircle} href="/admin/customers?status=due" alert={stats.due > 0} />
                <Stat label="এ মাসে আদায়" value={taka(stats.income)} icon={TrendingUp} href="/admin/reports" />
                <Stat label="এ মাসে খরচ" value={taka(stats.expense)} icon={TrendingDown} href="/admin/expenses" />
                <Stat label="লাইন বন্ধ" value={stats.suspended} icon={WifiOff} href="/admin/customers?status=suspended" />
                <Stat label="যাচাই বাকি পেমেন্ট" value={stats.pendingPayments} icon={Banknote} href="/admin/payments?status=pending" />
                <Stat label="লাইনের কাজ বাকি" value={stats.lineTasks} icon={Wrench} href="/admin/tasks" />
                <Stat label="খোলা অভিযোগ" value={stats.complaints} icon={MessageSquare} href="/admin/complaints" />
            </div>
            <Panel title="সাম্প্রতিক পেমেন্ট">
                <Table
                    head={['কাস্টমার', 'টাকা', 'মাধ্যম', 'সময়']}
                    rows={recent.map((p) => [
                        <Link className="underline" href={`/receipt/${p.id}`}>{p.customer}</Link>,
                        taka(p.amount),
                        methodNames[p.method] ?? p.method,
                        p.received_at,
                    ])}
                />
            </Panel>
        </Page>
    );
}
