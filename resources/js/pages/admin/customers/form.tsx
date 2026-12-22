import { Field, Page, Panel, selectClass, taka } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

interface Option { id: number; name: string; price?: number }
interface Props {
    customer: null | { id: number; name: string; phone: string; address: string | null; zone_id: number | null; package_id: number; router_id: number | null; pppoe_username: string | null; billing_day: number; active: boolean };
    zones: Option[];
    packages: Option[];
    routers: Option[];
}

export default function CustomerForm({ customer, zones, packages, routers }: Props) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: customer?.name ?? '',
        phone: customer?.phone ?? '',
        address: customer?.address ?? '',
        zone_id: String(customer?.zone_id ?? ''),
        package_id: String(customer?.package_id ?? ''),
        router_id: String(customer?.router_id ?? ''),
        pppoe_username: customer?.pppoe_username ?? '',
        billing_day: String(customer?.billing_day ?? 10),
        active: customer?.active ?? true,
        password: '',
        bill_now: !customer,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (customer) put(`/admin/customers/${customer.id}`);
        else post('/admin/customers');
    };

    const select = (name: 'zone_id' | 'package_id' | 'router_id', label: string, options: Option[]) => (
        <Field id={name} label={label} error={errors[name]}>
            <select id={name} className={selectClass} value={data[name]} onChange={(e) => setData(name, e.target.value)}>
                <option value="">বেছে নিন</option>
                {options.map((o) => (
                    <option key={o.id} value={o.id}>
                        {o.name}
                        {o.price !== undefined && ` — ${taka(o.price)}`}
                    </option>
                ))}
            </select>
        </Field>
    );

    const text = (name: 'name' | 'phone' | 'address' | 'pppoe_username' | 'billing_day' | 'password', label: string, type = 'text') => (
        <Field id={name} label={label} type={type} autoComplete="off" error={errors[name]} value={data[name]} onChange={(e) => setData(name, e.target.value)} />
    );

    return (
        <Page title={customer ? 'কাস্টমার সম্পাদনা' : 'নতুন কাস্টমার'}>
            <Panel className="max-w-3xl">
                <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                    {text('name', 'নাম')}
                    {text('phone', 'মোবাইল নম্বর (01XXXXXXXXX)', 'tel')}
                    {text('address', 'ঠিকানা')}
                    {select('zone_id', 'জোন', zones)}
                    {select('package_id', 'প্যাকেজ', packages)}
                    {text('billing_day', 'বিলের শেষ তারিখ (মাসের কত তারিখ)', 'number')}
                    {select('router_id', 'রাউটার', routers)}
                    {text('pppoe_username', 'PPPoE ইউজারনেম')}
                    {text('password', customer ? 'পোর্টাল পাসওয়ার্ড (খালি = আগেরটা)' : 'পোর্টাল পাসওয়ার্ড (ঐচ্ছিক)', 'password')}
                    <div className="flex flex-col justify-end gap-2 text-sm">
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={data.active} onChange={(e) => setData('active', e.target.checked)} /> সক্রিয় কাস্টমার
                        </label>
                        {!customer && (
                            <label className="flex items-center gap-2">
                                <input type="checkbox" checked={data.bill_now} onChange={(e) => setData('bill_now', e.target.checked)} /> এ মাসের বিল এখনই তৈরি করুন
                            </label>
                        )}
                    </div>
                    <div className="sm:col-span-2">
                        <Button disabled={processing}>সংরক্ষণ করুন</Button>
                    </div>
                </form>
            </Panel>
        </Page>
    );
}
