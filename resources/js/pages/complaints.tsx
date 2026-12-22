import { Page, Paginated, Pager, Panel, Status } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { type SharedData } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';

interface Complaint { id: number; customer: string; phone: string; type: string; package: string | null; message: string; status: string; reply: string | null; date: string }

function Item({ c, base }: { c: Complaint; base: string }) {
    const [reply, setReply] = useState('');
    const isAdmin = usePage<SharedData>().props.auth.user.role === 'isp_admin';
    const resolve = (apply: boolean) => router.put(`${base}/${c.id}`, { reply, apply }, { preserveScroll: true });

    return (
        <Panel>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <strong>
                    {c.customer} <span className="text-muted-foreground text-sm font-normal">{c.phone} · {c.date}</span>
                </strong>
                <Status value={c.status} />
            </div>
            {c.type === 'package_change' && <p className="text-primary text-sm font-medium">প্যাকেজ বদলের অনুরোধ: {c.package}</p>}
            <p className="mt-1 text-sm">{c.message}</p>
            {c.reply && <p className="text-muted-foreground mt-1 text-sm">উত্তর: {c.reply}</p>}
            {c.status === 'open' && (
                <div className="mt-3 flex flex-wrap gap-2">
                    <Input aria-label="উত্তর" className="min-w-48 flex-1" placeholder="উত্তর লিখুন (ঐচ্ছিক)" value={reply} onChange={(e) => setReply(e.target.value)} />
                    {c.type === 'package_change' && isAdmin && <Button onClick={() => resolve(true)}>প্যাকেজ বদলে দিন</Button>}
                    <Button variant="outline" onClick={() => resolve(false)}>সমাধান হয়েছে</Button>
                </div>
            )}
        </Panel>
    );
}

export default function Complaints({ complaints, base }: { complaints: Paginated<Complaint>; base: string }) {
    return (
        <Page title="অভিযোগ ও অনুরোধ">
            {complaints.data.length === 0 && <p className="text-muted-foreground text-sm">কোনো অভিযোগ নেই।</p>}
            {complaints.data.map((c) => (
                <Item key={c.id} c={c} base={base} />
            ))}
            <Pager page={complaints} />
        </Page>
    );
}
