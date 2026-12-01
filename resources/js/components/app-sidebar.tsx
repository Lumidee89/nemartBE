import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { BarChart3, Bell, ClipboardList, CreditCard, Factory, FileText, FolderTree, GalleryHorizontal, LayoutGrid, LifeBuoy, Package, Percent, ScrollText, ShieldCheck, ShoppingCart, Star, Store, Tag, Truck, UserCog, Users } from 'lucide-react';
import AppLogo from './app-logo';

const adminNav: { label: string; items: NavItem[] }[] = [
    {
        label: 'Operations',
        items: [
            { title: 'Overview', url: '/admin', icon: LayoutGrid },
            { title: 'Orders', url: '/admin/orders', icon: ShoppingCart, permission: 'orders.view' },
            { title: 'Payments', url: '/admin/payments', icon: CreditCard, permission: 'payments.view' },
            { title: 'Procurement', url: '/admin/procurement', icon: Truck, permission: 'procurement.manage' },
            { title: 'RFQs & Quotes', url: '/admin/rfqs', icon: FileText, permission: 'rfqs.manage' },
            { title: 'Support', url: '/admin/support', icon: LifeBuoy, permission: 'support.manage' },
        ],
    },
    {
        label: 'Catalogue',
        items: [
            { title: 'Products', url: '/admin/products', icon: Package, permission: 'products.view' },
            { title: 'Categories', url: '/admin/categories', icon: FolderTree, permission: 'categories.manage' },
            { title: 'Brands', url: '/admin/brands', icon: Tag, permission: 'brands.manage' },
            { title: 'Suppliers', url: '/admin/suppliers', icon: Factory, permission: 'suppliers.view' },
            { title: 'Compliance', url: '/admin/compliance', icon: ShieldCheck, permission: 'compliance.view' },
            { title: 'Reviews', url: '/admin/reviews', icon: Star, permission: 'reviews.moderate' },
            { title: 'Promotions', url: '/admin/promotions', icon: Percent, permission: 'promotions.manage' },
            { title: 'Home slides', url: '/admin/banners', icon: GalleryHorizontal, permission: 'banners.manage' },
        ],
    },
    {
        label: 'Administration',
        items: [
            { title: 'Reports', url: '/admin/reports', icon: BarChart3, permission: 'reports.view' },
            { title: 'Customers', url: '/admin/customers', icon: Users, permission: 'customers.view' },
            { title: 'Staff & Roles', url: '/admin/staff', icon: UserCog, permission: 'users.manage' },
            { title: 'Audit Log', url: '/admin/audit-logs', icon: ScrollText, permission: 'audit.view' },
        ],
    },
];

const customerNav: NavItem[] = [
    { title: 'My Account', url: '/dashboard', icon: ClipboardList },
    { title: 'My Orders', url: '/orders', icon: ShoppingCart },
    { title: 'Quotations', url: '/quotations', icon: FileText },
    { title: 'Support', url: '/support', icon: LifeBuoy },
    { title: 'Storefront', url: '/', icon: Store },
];

export function AppSidebar() {
    const { auth, unreadNotifications } = usePage<SharedData>().props;
    const isStaff = !!auth.user?.is_staff;
    const can = (i: NavItem) => !i.permission || auth.permissions.includes(i.permission);
    const groups = isStaff ? adminNav.map((g) => ({ ...g, items: g.items.filter(can) })).filter((g) => g.items.length) : [{ label: 'Account', items: customerNav }];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={isStaff ? '/admin' : '/dashboard'} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {groups.map((g) => (
                    <NavMain key={g.label} items={g.items} label={g.label} />
                ))}
                <NavMain items={[{ title: `Notifications${unreadNotifications ? ` (${unreadNotifications})` : ''}`, url: '/notifications', icon: Bell }, ...(isStaff ? [{ title: 'View Storefront', url: '/', icon: Store }] : [])]} label="You" />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
