import { methodNames, Page, Panel, Status, taka } from '@/components/nk';
import { Button } from '@/components/ui/button';

interface Props {
    receipt: { id: number; company: string; company_phone: string | null; customer: string; phone: string; amount: number; method: string; status: string; trx_id: string | null; date: string; due: number };
}

export default function Receipt({ receipt: r }: Props) {
    const lines: [string, React.ReactNode][] = [
        ['রসিদ নম্বর', `#${r.id}`],
        ['তারিখ', r.date],
        ['কাস্টমার', r.customer],
        ['ফোন', r.phone],
        ['মাধ্যম', methodNames[r.method] ?? r.method],
        ['TrxID', r.trx_id ?? '—'],
        ['অবস্থা', <Status value={r.status} />],
        ['বর্তমান বকেয়া', taka(r.due)],
    ];

    return (
        <Page title="রসিদ" actions={<Button onClick={() => window.print()}>প্রিন্ট করুন</Button>}>
            <Panel className="max-w-sm">
                <p className="text-center text-lg font-bold">{r.company}</p>
                <p className="text-muted-foreground text-center text-sm">{r.company_phone}</p>
                <p className="my-4 text-center text-3xl font-bold">{taka(r.amount)}</p>
                <dl className="grid grid-cols-[8rem_1fr] gap-y-1 text-sm">
                    {lines.map(([k, v]) => (
                        <div key={k} className="contents">
                            <dt className="text-muted-foreground">{k}</dt>
                            <dd className="text-right">{v}</dd>
                        </div>
                    ))}
                </dl>
            </Panel>
        </Page>
    );
}
