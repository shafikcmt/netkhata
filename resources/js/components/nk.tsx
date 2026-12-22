import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { LucideIcon } from 'lucide-react';
import { ReactNode } from 'react';

/** Paisa to "৳1,250". */
export function taka(paisa: number | null | undefined) {
    if (paisa === null || paisa === undefined) return '—';
    return `${paisa < 0 ? '-' : ''}৳${(Math.abs(paisa) / 100).toLocaleString('en-IN', { maximumFractionDigits: 2 })}`;
}

/** Paisa to a plain value for a taka input. */
export const takaInput = (paisa: number) => (paisa > 0 ? String(paisa / 100) : '');

export const methodNames: Record<string, string> = {
    cash: 'ক্যাশ',
    bkash: 'bKash',
    bkash_online: 'bKash অনলাইন',
    send_money: 'Send Money',
    nagad: 'Nagad',
    bank: 'ব্যাংক',
};

export function Page({ title, actions, children }: { title: string; actions?: ReactNode; children: ReactNode }) {
    const { flash } = usePage<SharedData>().props;

    return (
        <AppLayout breadcrumbs={[{ title, href: '#' }]}>
            <Head title={title} />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h1 className="text-xl font-semibold">{title}</h1>
                    <div className="no-print flex flex-wrap gap-2">{actions}</div>
                </div>
                {flash.success && (
                    <p role="status" className="rounded-md border border-emerald-600/30 bg-emerald-600/10 px-3 py-2 text-sm">
                        {flash.success}
                    </p>
                )}
                {flash.error && (
                    <p role="alert" className="border-destructive/40 bg-destructive/10 rounded-md border px-3 py-2 text-sm">
                        {flash.error}
                    </p>
                )}
                {children}
            </div>
        </AppLayout>
    );
}

export function Stat({ label, value, icon: Icon, href, alert }: { label: string; value: ReactNode; icon: LucideIcon; href?: string; alert?: boolean }) {
    const card = (
        <Card className={cn('h-full', href && 'hover:border-primary/50 transition-colors')}>
            <CardContent className="flex items-center justify-between gap-3 p-4">
                <div>
                    <p className="text-muted-foreground text-sm">{label}</p>
                    <p className={cn('text-2xl font-bold tabular-nums', alert && 'text-destructive')}>{value}</p>
                </div>
                <Icon className="text-primary size-6 shrink-0" />
            </CardContent>
        </Card>
    );

    return href ? <Link href={href}>{card}</Link> : card;
}

export function Panel({ title, children, className }: { title?: string; children: ReactNode; className?: string }) {
    return (
        <Card className={className}>
            <CardContent className="p-4">
                {title && <h2 className="mb-3 font-semibold">{title}</h2>}
                {children}
            </CardContent>
        </Card>
    );
}

export function Table({ head, rows, empty = 'কিছু পাওয়া যায়নি।' }: { head: string[]; rows: ReactNode[][]; empty?: string }) {
    if (rows.length === 0) return <p className="text-muted-foreground py-8 text-center text-sm">{empty}</p>;

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <thead>
                    <tr className="text-muted-foreground border-b text-left">
                        {head.map((h, i) => (
                            <th key={i} className="px-2 py-2 font-medium whitespace-nowrap">
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row, i) => (
                        <tr key={i} className="border-b last:border-0">
                            {row.map((cell, j) => (
                                <td key={j} className="px-2 py-2 align-middle">
                                    {cell}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export function Pager({ page }: { page: Paginated<unknown> }) {
    if (page.last_page <= 1) return null;

    return (
        <div className="mt-3 flex items-center justify-between text-sm">
            <span className="text-muted-foreground">
                পাতা {page.current_page} / {page.last_page} (মোট {page.total})
            </span>
            <div className="flex gap-2">
                {page.prev_page_url && (
                    <Button asChild variant="outline" size="sm">
                        <Link href={page.prev_page_url}>আগের</Link>
                    </Button>
                )}
                {page.next_page_url && (
                    <Button asChild variant="outline" size="sm">
                        <Link href={page.next_page_url}>পরের</Link>
                    </Button>
                )}
            </div>
        </div>
    );
}

const tones = {
    good: 'bg-emerald-600/15 text-emerald-700 dark:text-emerald-300',
    bad: 'bg-red-600/15 text-red-700 dark:text-red-300',
    wait: 'bg-amber-500/20 text-amber-800 dark:text-amber-300',
};

const statuses: Record<string, [string, keyof typeof tones]> = {
    active: ['চালু', 'good'],
    suspended: ['বন্ধ', 'bad'],
    verified: ['যাচাইকৃত', 'good'],
    pending: ['অপেক্ষমাণ', 'wait'],
    rejected: ['বাতিল', 'bad'],
    voided: ['বাতিল', 'bad'],
    needs_staff: ['হাতে করতে হবে', 'wait'],
    failed: ['ব্যর্থ', 'bad'],
    open: ['খোলা', 'wait'],
    resolved: ['সমাধান', 'good'],
    paid: ['পরিশোধিত', 'good'],
    due: ['বকেয়া', 'bad'],
};

export function Status({ value }: { value: string }) {
    const [label, tone] = statuses[value] ?? [value, 'wait'];

    return <span className={cn('inline-block rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap', tones[tone])}>{label}</span>;
}

export const selectClass = 'border-input bg-background h-9 w-full rounded-md border px-3 text-sm';

export function Field({
    label,
    error,
    children,
    ...input
}: { label: string; error?: string; children?: ReactNode } & React.InputHTMLAttributes<HTMLInputElement>) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor={input.id}>{label}</Label>
            {children ?? <Input {...input} />}
            <InputError message={error} />
        </div>
    );
}
