import { Field } from '@/components/nk';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function Profile() {
    const { auth } = usePage<SharedData>().props;
    const { data, setData, patch, errors, processing, recentlySuccessful } = useForm({
        name: auth.user.name,
        email: auth.user.email ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch(route('profile.update'));
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'প্রোফাইল', href: '/settings/profile' }]}>
            <Head title="প্রোফাইল" />
            <SettingsLayout>
                <form onSubmit={submit} className="space-y-4">
                    <Field id="name" label="নাম" required value={data.name} error={errors.name} onChange={(e) => setData('name', e.target.value)} />
                    <Field id="email" label="ইমেইল (ঐচ্ছিক)" type="email" value={data.email} error={errors.email} onChange={(e) => setData('email', e.target.value)} />
                    <div className="flex items-center gap-3">
                        <Button disabled={processing}>সংরক্ষণ</Button>
                        {recentlySuccessful && <span className="text-muted-foreground text-sm">সংরক্ষিত</span>}
                    </div>
                </form>
            </SettingsLayout>
        </AppLayout>
    );
}
