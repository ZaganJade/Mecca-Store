import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CircleAlert,
    FolderGit2,
    FolderTree,
    LayoutGrid,
    MapPin,
    Package,
    ShieldCheck,
    Ticket,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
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
import { dashboard } from '@/routes';
import { index as categoryIndex } from '@/routes/admin/categories';
import { index as productIndex } from '@/routes/admin/products';
import type { Auth, NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;

    // Menu dibatasi per peran dan permission; server tetap memeriksa akses di route (AC-1.6, AC-15.2).
    const can = (permission: string) =>
        auth.can.permissions.includes(permission);
    const navItems: NavItem[] = [
        ...mainNavItems,
        ...(can('catalog.manage')
            ? [
                  {
                      title: 'Kategori',
                      href: categoryIndex(),
                      icon: FolderTree,
                  },
                  { title: 'Produk', href: productIndex(), icon: Package },
              ]
            : []),
        ...(can('promotion.manage')
            ? [
                  {
                      title: 'Campaign manual',
                      href: '/admin/campaigns',
                      icon: FolderTree,
                  },
                  {
                      title: 'Voucher',
                      href: '/admin/vouchers',
                      icon: Ticket,
                  },
              ]
            : []),
        ...(auth.can.owner
            ? [
                  {
                      title: 'Kegagalan job',
                      href: '/admin/job-failures',
                      icon: CircleAlert,
                  },
                  {
                      title: 'Permission admin',
                      href: '/admin/permissions',
                      icon: ShieldCheck,
                  },
              ]
            : []),
        ...(auth.can.shop
            ? [
                  {
                      title: 'Alamat saya',
                      href: '/account/addresses',
                      icon: MapPin,
                  },
              ]
            : []),
    ];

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
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
