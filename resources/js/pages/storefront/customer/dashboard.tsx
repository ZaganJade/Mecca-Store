import { Head, Link, router } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    ChevronRight,
    LogOut,
    MapPin,
    Receipt,
    RotateCcw,
    ShieldCheck,
    Store,
    UserRound,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { formatRupiah } from '@/components/order/format';
import { OrderStatusBadge } from '@/components/order/order-status-badge';
import { Button } from '@/components/ui/button';
import StorefrontLayout from '@/layouts/storefront-layout';
import { logout } from '@/routes';
import type { CustomerDashboardProps } from '@/types/customer';

const shortcuts: {
    href: string;
    label: string;
    hint: string;
    icon: LucideIcon;
}[] = [
    {
        href: '/orders',
        label: 'Pesanan saya',
        hint: 'Status, invoice, dan pembatalan',
        icon: Receipt,
    },
    {
        href: '/returns',
        label: 'Retur saya',
        hint: 'Pengajuan retur dan progresnya',
        icon: RotateCcw,
    },
    {
        href: '/account/addresses',
        label: 'Alamat pengiriman',
        hint: 'Simpan alamat untuk checkout',
        icon: MapPin,
    },
    {
        href: '/account/agent',
        label: 'Program agen',
        hint: 'Ajukan atau lihat status agen',
        icon: Store,
    },
    {
        href: '/settings/profile',
        label: 'Profil',
        hint: 'Nama, email, dan nomor HP',
        icon: UserRound,
    },
    {
        href: '/settings/security',
        label: 'Keamanan akun',
        hint: 'Kata sandi dan verifikasi dua langkah',
        icon: ShieldCheck,
    },
];

export default function CustomerDashboard({
    account,
    orders,
}: CustomerDashboardProps) {
    const firstName = account.name.split(' ')[0];

    return (
        <>
            <Head title="Akun saya" />

            <div className="mx-auto max-w-3xl space-y-6">
                <header className="rounded-3xl bg-maroon-deep p-6 text-white shadow-card">
                    <p className="text-sm text-white/70">
                        {account.role_label}
                        {account.agent_level &&
                            ` · Level ${account.agent_level}`}
                    </p>
                    <h1 className="mt-1 text-2xl font-medium md:text-3xl">
                        Halo, {firstName}
                    </h1>
                    <p className="mt-1 text-sm text-white/70">
                        {account.email}
                    </p>
                    <dl className="mt-5 grid grid-cols-2 gap-3">
                        <div className="rounded-2xl bg-white/10 p-4">
                            <dt className="text-xs text-white/70">
                                Pesanan berjalan
                            </dt>
                            <dd className="mt-1 text-2xl font-semibold">
                                {orders.active}
                            </dd>
                        </div>
                        <div className="rounded-2xl bg-white/10 p-4">
                            <dt className="text-xs text-white/70">
                                Menunggu pembayaran
                            </dt>
                            <dd className="mt-1 text-2xl font-semibold">
                                {orders.awaiting_payment}
                            </dd>
                        </div>
                    </dl>
                </header>

                <section
                    aria-labelledby="pesanan-terbaru"
                    className="space-y-3"
                >
                    <div className="flex items-center justify-between">
                        <h2
                            id="pesanan-terbaru"
                            className="text-lg font-medium"
                        >
                            Pesanan terbaru
                        </h2>
                        {orders.recent.length > 0 && (
                            <Link
                                href="/orders"
                                className="text-sm text-primary hover:underline"
                            >
                                Lihat semua
                            </Link>
                        )}
                    </div>

                    {orders.recent.length === 0 ? (
                        <div className="space-y-3 rounded-2xl border border-dashed p-8 text-center">
                            <Receipt
                                className="mx-auto size-8 text-muted-foreground"
                                aria-hidden
                            />
                            <p className="text-sm text-muted-foreground">
                                Belum ada pesanan.
                            </p>
                            <Button asChild>
                                <Link href="/catalog">Mulai belanja</Link>
                            </Button>
                        </div>
                    ) : (
                        <ul className="space-y-3">
                            {orders.recent.map((order) => (
                                <li key={order.order_number}>
                                    <Link
                                        href={`/orders/${order.order_number}`}
                                        className="block rounded-2xl border bg-card p-4 shadow-card transition-colors hover:border-primary focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="font-medium">
                                                    {order.order_number}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {order.placed_at_display}{' '}
                                                    WIB · {order.items_count}{' '}
                                                    produk
                                                </p>
                                            </div>
                                            <OrderStatusBadge
                                                status={order.status}
                                                label={order.status_label}
                                            />
                                        </div>
                                        <p className="mt-2 text-sm font-semibold">
                                            {formatRupiah(order.total)}
                                        </p>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <nav aria-label="Menu akun">
                    <ul className="divide-y overflow-hidden rounded-2xl border bg-card shadow-card">
                        {shortcuts.map((item) => (
                            <li key={item.href}>
                                <Link
                                    href={item.href}
                                    className="flex min-h-14 items-center gap-3 px-4 py-3 transition-colors hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                                >
                                    <item.icon
                                        className="size-5 shrink-0 text-primary"
                                        aria-hidden
                                    />
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-sm font-medium">
                                            {item.label}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {item.hint}
                                        </span>
                                    </span>
                                    <ChevronRight
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                </Link>
                            </li>
                        ))}
                        <li>
                            <Link
                                href={logout()}
                                as="button"
                                onClick={() => router.flushAll()}
                                className="flex min-h-14 w-full items-center gap-3 px-4 py-3 text-left text-sm font-medium text-destructive transition-colors hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                            >
                                <LogOut className="size-5" aria-hidden />
                                Keluar
                            </Link>
                        </li>
                    </ul>
                </nav>
            </div>
        </>
    );
}

CustomerDashboard.layout = (page: ReactNode) => (
    <StorefrontLayout>{page}</StorefrontLayout>
);
