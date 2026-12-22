import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { Banknote, Building2, FileText, Gauge, LineChart, MapPin, MessageSquare, Package, Receipt, Router, Settings, Tags, UserCog, Users, Wrench } from 'lucide-react';
import AppLogo from './app-logo';

const menus: Record<string, NavItem[]> = {
    super_admin: [
        { title: 'ড্যাশবোর্ড', url: '/super', icon: Gauge },
        { title: 'কোম্পানি', url: '/super/companies', icon: Building2 },
        { title: 'প্ল্যান', url: '/super/plans', icon: Tags },
    ],
    isp_admin: [
        { title: 'ড্যাশবোর্ড', url: '/admin', icon: Gauge },
        { title: 'কাস্টমার', url: '/admin/customers', icon: Users },
        { title: 'বিল', url: '/admin/invoices', icon: FileText },
        { title: 'পেমেন্ট', url: '/admin/payments', icon: Banknote },
        { title: 'লাইনের কাজ', url: '/admin/tasks', icon: Wrench },
        { title: 'অভিযোগ', url: '/admin/complaints', icon: MessageSquare },
        { title: 'খরচ', url: '/admin/expenses', icon: Receipt },
        { title: 'রিপোর্ট', url: '/admin/reports', icon: LineChart },
        { title: 'প্যাকেজ', url: '/admin/packages', icon: Package },
        { title: 'জোন', url: '/admin/zones', icon: MapPin },
        { title: 'রাউটার', url: '/admin/routers', icon: Router },
        { title: 'স্টাফ', url: '/admin/staff', icon: UserCog },
        { title: 'সেটিংস', url: '/admin/settings', icon: Settings },
    ],
    collector: [
        { title: 'বকেয়া আদায়', url: '/collect', icon: Banknote },
        { title: 'লাইনের কাজ', url: '/collect/tasks', icon: Wrench },
        { title: 'অভিযোগ', url: '/collect/complaints', icon: MessageSquare },
    ],
    customer: [{ title: 'আমার বিল', url: '/me', icon: FileText }],
};

export function AppSidebar() {
    const { auth } = usePage<SharedData>().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent>
                <NavMain items={menus[auth.user.role] ?? []} />
            </SidebarContent>
            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
