import { Page, Paginated, Pager, Panel, selectClass, Status, Table, taka } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

interface Customer { id: number; name: string; phone: string; zone: string | null; package: string; due: number; line_status: string; active: boolean }
interface Props { customers: Paginated<Customer>; zones: { id: number; name: string }[]; filters: { search?: string; zone?: string; status?: string } }

export default function Customers({ customers, zones, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const apply = (next: Partial<Props['filters']>) =>
        router.get('/admin/customers', { ...filters, search, ...next }, { preserveState: true, replace: true });

    return (
        <Page
            title="কাস্টমার"
            actions={
                <>
                    <Button asChild variant="outline">
                        <Link href="/admin/customers/import">CSV থেকে তুলুন</Link>
                    </Button>
                    <Button asChild variant="outline">
                        <a href="/admin/customers/export.csv">CSV ডাউনলোড</a>
                    </Button>
                    <Button asChild>
                        <Link href="/admin/customers/create">নতুন কাস্টমার</Link>
                    </Button>
                </>
            }
        >
            <Panel>
                <form onSubmit={(e: FormEvent) => { e.preventDefault(); apply({}); }} className="mb-3 grid gap-2 sm:grid-cols-[1fr_12rem_12rem_auto]">
                    <Input aria-label="খুঁজুন" placeholder="নাম, ফোন বা PPPoE ইউজার" value={search} onChange={(e) => setSearch(e.target.value)} />
                    <select aria-label="জোন" className={selectClass} value={filters.zone ?? ''} onChange={(e) => apply({ zone: e.target.value })}>
                        <option value="">সব জোন</option>
                        {zones.map((z) => (
                            <option key={z.id} value={z.id}>{z.name}</option>
                        ))}
                    </select>
                    <select aria-label="অবস্থা" className={selectClass} value={filters.status ?? ''} onChange={(e) => apply({ status: e.target.value })}>
                        <option value="">সবাই</option>
                        <option value="due">বকেয়া আছে</option>
                        <option value="suspended">লাইন বন্ধ</option>
                    </select>
                    <Button variant="outline">খুঁজুন</Button>
                </form>
                <Table
                    head={['নাম', 'ফোন', 'জোন', 'প্যাকেজ', 'বকেয়া', 'লাইন']}
                    rows={customers.data.map((c) => [
                        <Link className="font-medium underline" href={`/admin/customers/${c.id}`}>
                            {c.name}
                            {!c.active && ' (নিষ্ক্রিয়)'}
                        </Link>,
                        c.phone,
                        c.zone ?? '—',
                        c.package,
                        <span className={c.due > 0 ? 'text-destructive font-semibold' : ''}>{taka(c.due)}</span>,
                        <Status value={c.line_status} />,
                    ])}
                />
                <Pager page={customers} />
            </Panel>
        </Page>
    );
}
