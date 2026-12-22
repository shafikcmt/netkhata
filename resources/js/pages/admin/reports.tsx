import { Page, Panel, selectClass, Stat, Table, taka } from '@/components/nk';
import { router } from '@inertiajs/react';
import { Scale, TrendingDown, TrendingUp } from 'lucide-react';

interface Props {
    year: number;
    months: { month: string; income: number; expense: number; profit: number }[];
    zones: { zone: string; due: number; customers: number }[];
}

const names = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

export default function Reports({ year, months, zones }: Props) {
    const sum = (key: 'income' | 'expense' | 'profit') => months.reduce((t, m) => t + m[key], 0);
    const max = Math.max(1, ...months.flatMap((m) => [m.income, m.expense]));
    const thisYear = new Date().getFullYear();

    return (
        <Page
            title="আয়-ব্যয় রিপোর্ট"
            actions={
                <select aria-label="বছর" className={`${selectClass} w-28`} value={year} onChange={(e) => router.get('/admin/reports', { year: e.target.value })}>
                    {[0, 1, 2, 3, 4].map((n) => (
                        <option key={n} value={thisYear - n}>{thisYear - n}</option>
                    ))}
                </select>
            }
        >
            <div className="grid gap-3 sm:grid-cols-3">
                <Stat label="মোট আয়" value={taka(sum('income'))} icon={TrendingUp} />
                <Stat label="মোট ব্যয়" value={taka(sum('expense'))} icon={TrendingDown} />
                <Stat label="লাভ / ক্ষতি" value={taka(sum('profit'))} icon={Scale} alert={sum('profit') < 0} />
            </div>
            <Panel title="মাস অনুযায়ী">
                <Table
                    head={['মাস', 'আয়', 'ব্যয়', 'লাভ', 'তুলনা']}
                    rows={months.map((m) => [
                        names[Number(m.month.slice(5)) - 1],
                        taka(m.income),
                        taka(m.expense),
                        <span className={m.profit < 0 ? 'text-destructive' : ''}>{taka(m.profit)}</span>,
                        <div className="w-40 space-y-1" aria-hidden>
                            <div className="bg-primary h-2 rounded" style={{ width: `${(m.income / max) * 100}%` }} />
                            <div className="h-2 rounded bg-amber-500" style={{ width: `${(m.expense / max) * 100}%` }} />
                        </div>,
                    ])}
                    empty="এই বছরে কোনো লেনদেন নেই।"
                />
            </Panel>
            <Panel title="জোন অনুযায়ী বকেয়া">
                <Table head={['জোন', 'কাস্টমার', 'বকেয়া']} rows={zones.map((z) => [z.zone, z.customers, taka(z.due)])} empty="কোনো বকেয়া নেই।" />
            </Panel>
        </Page>
    );
}
