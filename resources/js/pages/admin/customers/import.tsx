import InputError from '@/components/input-error';
import { Page, Panel } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

export default function Import({ maxRows }: { maxRows: number }) {
    const { data, setData, post, processing, errors } = useForm<{ file: File | null; bill_now: boolean }>({ file: null, bill_now: false });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/admin/customers/import');
    };

    return (
        <Page
            title="CSV থেকে কাস্টমার তুলুন"
            actions={
                <Button asChild variant="outline">
                    <a href="/admin/customers/sample.csv">নমুনা ফাইল</a>
                </Button>
            }
        >
            <Panel className="max-w-2xl">
                <ul className="text-muted-foreground mb-4 list-disc space-y-1 pl-5 text-sm">
                    <li>অবশ্যই লাগবে: name, phone, package। প্যাকেজ আগে থেকে তৈরি থাকতে হবে, নাম হুবহু এক হতে হবে।</li>
                    <li>ঐচ্ছিক: zone (না থাকলে তৈরি হবে), router, pppoe_username, billing_day, address, password (পোর্টাল লগইন)।</li>
                    <li>previous_due: আগের বকেয়া টাকা। এটা গত মাসের বিল হিসেবে যোগ হবে, আর আজ থেকে গ্রেস দিন পার হলে লাইন বন্ধ হতে পারে।</li>
                    <li>Excel থেকে "CSV UTF-8" হিসেবে সেভ করুন। একবারে সর্বোচ্চ {maxRows} জন। কোনো লাইনে ভুল থাকলে কিছুই যোগ হবে না।</li>
                </ul>
                <form onSubmit={submit} className="grid gap-3">
                    <Input aria-label="CSV ফাইল" type="file" accept=".csv,text/csv" required onChange={(e) => setData('file', e.target.files?.[0] ?? null)} />
                    <label className="flex items-center gap-2 text-sm">
                        <input type="checkbox" checked={data.bill_now} onChange={(e) => setData('bill_now', e.target.checked)} /> চলতি মাসের বিলও তৈরি করুন
                    </label>
                    <InputError className="whitespace-pre-line" message={errors.file} />
                    <Button className="justify-self-start" disabled={processing}>তুলুন</Button>
                </form>
            </Panel>
        </Page>
    );
}
