import { Page, Stat, taka } from '@/components/nk';
import { Banknote, Building2, CheckCircle2, Users } from 'lucide-react';

export default function SuperDashboard({ stats }: { stats: { companies: number; active: number; customers: number; fees: number } }) {
    return (
        <Page title="প্ল্যাটফর্ম ড্যাশবোর্ড">
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <Stat label="মোট কোম্পানি" value={stats.companies} icon={Building2} href="/super/companies" />
                <Stat label="সক্রিয় কোম্পানি" value={stats.active} icon={CheckCircle2} />
                <Stat label="মোট কাস্টমার" value={stats.customers} icon={Users} />
                <Stat label="এ মাসের ফি আদায়" value={taka(stats.fees)} icon={Banknote} />
            </div>
        </Page>
    );
}
