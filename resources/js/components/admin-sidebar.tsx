import { Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    BadgePercent,
    BarChart3,
    Boxes,
    Calculator,
    CircleAlert,
    ClipboardList,
    CreditCard,
    FileClock,
    FileText,
    FolderTree,
    HandCoins,
    History,
    Layers,
    Megaphone,
    Package,
    PlugZap,
    PackageSearch,
    RotateCcw,
    ScrollText,
    Settings2,
    ShieldCheck,
    ShoppingBag,
    Store,
    Tag,
    Truck,
    UserCog,
    UserRoundCheck,
    Users,
    Wallet,
} from 'lucide-react';
import { BrandMark } from '@/components/brand-mark';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { Auth } from '@/types';

type Item = { title: string; href: string; icon: LucideIcon };
type Group = { label: string; items: Item[] };

/**
 * Navigasi admin per modul. Menu hanya menyaring tampilan; akses tetap
 * diperiksa server di route dan service (AD-5, AC-15.2).
 */
function adminGroups(auth: Auth): Group[] {
    const can = (permission: string) =>
        auth.can.permissions.includes(permission);
    const owner = auth.can.owner;
    const pick = (items: (Item | false)[]) =>
        items.filter((item): item is Item => item !== false);

    return [
        {
            label: 'Ringkasan',
            items: pick([
                can('analytics.view') && {
                    title: 'Dashboard',
                    href: '/admin/analytics',
                    icon: BarChart3,
                },
                can('analytics.view') && {
                    title: 'Sumber campaign',
                    href: '/admin/analytics/campaign-sources',
                    icon: Megaphone,
                },
                can('analytics.view') && {
                    title: 'Ekspor laporan',
                    href: '/admin/analytics/exports',
                    icon: FileClock,
                },
            ]),
        },
        {
            label: 'Penjualan',
            items: pick([
                can('order.manage') && {
                    title: 'Order',
                    href: '/admin/orders',
                    icon: ShoppingBag,
                },
                can('order.manage') && {
                    title: 'Retur',
                    href: '/admin/returns',
                    icon: RotateCcw,
                },
                can('fulfillment.manage') && {
                    title: 'Pengiriman',
                    href: '/admin/fulfillment',
                    icon: Truck,
                },
                can('payment.manage') && {
                    title: 'Pembayaran',
                    href: '/admin/payments',
                    icon: CreditCard,
                },
                can('payment.manage') && {
                    title: 'Setoran COD',
                    href: '/admin/payments/cod-settlements',
                    icon: HandCoins,
                },
                can('payment.manage') && {
                    title: 'Refund',
                    href: '/admin/payments/refunds',
                    icon: Wallet,
                },
            ]),
        },
        {
            label: 'Katalog & stok',
            items: pick([
                can('catalog.manage') && {
                    title: 'Produk',
                    href: '/admin/products',
                    icon: Package,
                },
                can('catalog.manage') && {
                    title: 'Kategori',
                    href: '/admin/categories',
                    icon: FolderTree,
                },
                can('inventory.manage') && {
                    title: 'Stok',
                    href: '/admin/inventory',
                    icon: Boxes,
                },
                can('inventory.manage') && {
                    title: 'Stok menipis',
                    href: '/admin/inventory/low-stock',
                    icon: PackageSearch,
                },
                can('inventory.manage') && {
                    title: 'Mutasi stok',
                    href: '/admin/inventory/movements',
                    icon: History,
                },
                can('inventory.manage') && {
                    title: 'Stock opname',
                    href: '/admin/inventory/opnames',
                    icon: ClipboardList,
                },
            ]),
        },
        {
            label: 'Pelanggan & promosi',
            items: pick([
                can('customer.manage') && {
                    title: 'Pelanggan',
                    href: '/admin/customers',
                    icon: Users,
                },
                can('customer.manage') && {
                    title: 'Agen',
                    href: '/admin/agents',
                    icon: UserRoundCheck,
                },
                can('customer.manage') &&
                    owner && {
                        title: 'Level agen',
                        href: '/admin/agent-levels',
                        icon: Layers,
                    },
                can('promotion.manage') && {
                    title: 'Campaign',
                    href: '/admin/campaigns',
                    icon: Megaphone,
                },
                can('promotion.manage') && {
                    title: 'Voucher',
                    href: '/admin/vouchers',
                    icon: BadgePercent,
                },
            ]),
        },
        {
            label: 'Owner',
            items: pick([
                owner && {
                    title: 'Harga',
                    href: '/admin/pricing/prices',
                    icon: Tag,
                },
                owner && {
                    title: 'Simulator margin',
                    href: '/admin/pricing/simulator',
                    icon: Calculator,
                },
                owner && { title: 'HPP', href: '/admin/hpp', icon: Wallet },
                owner && {
                    title: 'Pengaturan',
                    href: '/admin/settings',
                    icon: Settings2,
                },
                owner && {
                    title: 'Integrasi',
                    href: '/admin/integrations',
                    icon: PlugZap,
                },
                owner && {
                    title: 'Konten toko',
                    href: '/admin/content',
                    icon: FileText,
                },
                owner && {
                    title: 'Pengguna internal',
                    href: '/admin/users',
                    icon: UserCog,
                },
                owner && {
                    title: 'Permission admin',
                    href: '/admin/permissions',
                    icon: ShieldCheck,
                },
                owner && {
                    title: 'Log aktivitas',
                    href: '/admin/activity-log',
                    icon: ScrollText,
                },
                owner && {
                    title: 'Kegagalan job',
                    href: '/admin/job-failures',
                    icon: CircleAlert,
                },
            ]),
        },
    ].filter((group) => group.items.length > 0);
}

export function AdminSidebar() {
    const {
        props: { auth },
        url,
    } = usePage();
    const path = new URL(url, 'http://localhost').pathname;
    const groups = adminGroups(auth);

    // Item aktif = href terpanjang yang menjadi awalan path, agar
    // /admin/inventory/low-stock tidak ikut menyalakan /admin/inventory.
    const active = groups
        .flatMap((group) => group.items)
        .filter(
            (item) => path === item.href || path.startsWith(`${item.href}/`),
        )
        .sort((a, b) => b.href.length - a.href.length)[0]?.href;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="hover:bg-transparent"
                        >
                            <Link href="/admin/analytics" prefetch>
                                <BrandMark tagline="Admin" />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-0">
                {groups.map((group) => (
                    <SidebarGroup key={group.label} className="py-1.5">
                        <SidebarGroupLabel className="text-xs">
                            {group.label}
                        </SidebarGroupLabel>
                        <SidebarMenu className="gap-0.5">
                            {group.items.map((item) => (
                                <SidebarMenuItem key={item.href}>
                                    <SidebarMenuButton
                                        asChild
                                        isActive={item.href === active}
                                        tooltip={{ children: item.title }}
                                    >
                                        <Link href={item.href} prefetch>
                                            <item.icon />
                                            <span>{item.title}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            ))}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}
            </SidebarContent>

            <SidebarFooter>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            asChild
                            tooltip={{ children: 'Lihat toko' }}
                        >
                            <Link href="/catalog">
                                <Store />
                                <span>Lihat toko</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
