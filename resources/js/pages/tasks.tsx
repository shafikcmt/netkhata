import { Page, Paginated, Pager, Panel, Status, Table } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { router } from '@inertiajs/react';

interface Task { id: number; customer: string; phone: string; router: string | null; username: string | null; target: string; state: string; attempts: number; error: string | null }

export default function Tasks({ tasks, base }: { tasks: Paginated<Task>; base: string }) {
    return (
        <Page title="লাইনের কাজ">
            <Panel>
                <Table
                    head={['কাস্টমার', 'PPPoE / রাউটার', 'করতে হবে', 'অবস্থা', '']}
                    empty="কোনো কাজ বাকি নেই।"
                    rows={tasks.data.map((t) => [
                        <div>
                            {t.customer}
                            <div className="text-muted-foreground text-xs">{t.phone}</div>
                        </div>,
                        <div>
                            {t.username ?? '—'}
                            <div className="text-muted-foreground text-xs">{t.router}</div>
                        </div>,
                        <strong>{t.target === 'suspended' ? 'লাইন বন্ধ' : 'লাইন চালু'}</strong>,
                        <div>
                            <Status value={t.state} />
                            {t.error && <div className="text-muted-foreground text-xs">{t.error}</div>}
                        </div>,
                        <div className="flex justify-end gap-1">
                            {t.state !== 'needs_staff' && (
                                <Button size="sm" variant="outline" onClick={() => router.post(`${base}/${t.id}`, {}, { preserveScroll: true })}>
                                    আবার চেষ্টা
                                </Button>
                            )}
                            <Button size="sm" onClick={() => confirm('হাতে করা হয়ে গেছে?') && router.put(`${base}/${t.id}`, {}, { preserveScroll: true })}>
                                সম্পন্ন
                            </Button>
                        </div>,
                    ])}
                />
                <Pager page={tasks} />
            </Panel>
        </Page>
    );
}
