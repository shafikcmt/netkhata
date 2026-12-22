import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { Wifi } from 'lucide-react';

export default function AppLogo() {
    const { company } = usePage<SharedData>().props;

    return (
        <>
            <div className="bg-sidebar-primary text-sidebar-primary-foreground flex aspect-square size-8 items-center justify-center rounded-md">
                <Wifi className="size-5" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="truncate font-semibold">NetKhata</span>
                {company && <span className="text-muted-foreground truncate text-xs">{company.name}</span>}
            </div>
        </>
    );
}
