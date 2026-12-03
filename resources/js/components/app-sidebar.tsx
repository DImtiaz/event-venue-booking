import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    CalendarDays,
    CalendarRange,
    HandCoins,
    Inbox,
    Users,
    ChartColumn,
    History,
    UserCog,
    MessageSquareText,
    LayoutGrid,
    Settings,
    Sparkles,
    UtensilsCrossed,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useTranslation } from '@/lib/i18n';
import { calendar, dashboard } from '@/routes';
import { index as bookingsIndex } from '@/routes/bookings';
import { index as customersIndex } from '@/routes/customers';
import { index as enquiriesIndex } from '@/routes/enquiries';
import { index as paymentsIndex } from '@/routes/payments';
import { index as activityIndex } from '@/routes/admin/activity';
import { index as addonsIndex } from '@/routes/admin/addons';
import { index as hallsIndex } from '@/routes/admin/halls';
import { index as packagesIndex } from '@/routes/admin/packages';
import { index as reportsIndex } from '@/routes/admin/reports';
import { index as smsLogsIndex } from '@/routes/admin/sms-logs';
import { index as usersIndex } from '@/routes/admin/users';
import { edit as venueSettings } from '@/routes/admin/venue-settings';
import type { NavItem } from '@/types';

// Items are added here as each phase ships its screens.
const operationsNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    { title: 'Calendar', href: calendar(), icon: CalendarRange },
    { title: 'Bookings', href: bookingsIndex(), icon: CalendarDays },
    { title: 'Payments', href: paymentsIndex(), icon: HandCoins },
    { title: 'Customers', href: customersIndex(), icon: Users },
    { title: 'Enquiries', href: enquiriesIndex(), icon: Inbox },
];

const adminNavItems: NavItem[] = [
    {
        title: 'Reports',
        href: reportsIndex(),
        icon: ChartColumn,
        adminOnly: true,
    },
    { title: 'Halls', href: hallsIndex(), icon: Building2, adminOnly: true },
    {
        title: 'Packages',
        href: packagesIndex(),
        icon: UtensilsCrossed,
        adminOnly: true,
    },
    { title: 'Add-ons', href: addonsIndex(), icon: Sparkles, adminOnly: true },
    {
        title: 'Settings',
        href: venueSettings(),
        icon: Settings,
        adminOnly: true,
    },
    { title: 'Users', href: usersIndex(), icon: UserCog, adminOnly: true },
    {
        title: 'SMS log',
        href: smsLogsIndex(),
        icon: MessageSquareText,
        adminOnly: true,
    },
    {
        title: 'Activity log',
        href: activityIndex(),
        icon: History,
        adminOnly: true,
    },
];

export function AppSidebar() {
    const { t } = useTranslation();
    const { auth } = usePage().props;

    const visible = (items: NavItem[]) =>
        items.filter((item) => !item.adminOnly || auth.can.admin);

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain
                    label={t('Operations')}
                    items={visible(operationsNavItems)}
                />
                {auth.can.admin && adminNavItems.length > 0 && (
                    <NavMain
                        label={t('Administration')}
                        items={visible(adminNavItems)}
                    />
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
