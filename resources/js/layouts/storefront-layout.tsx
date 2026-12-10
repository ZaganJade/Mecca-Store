import { Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { Home, LayoutGrid, ShoppingBag, UserRound } from 'lucide-react';
import type { ReactNode } from 'react';
import { BrandMark } from '@/components/brand-mark';
import { cn } from '@/lib/utils';
import { index as catalogIndex } from '@/routes/catalog';

type NavLink = { label: string; href: string; icon: LucideIcon };

function useStoreNav(): {
    links: NavLink[];
    isActive: (href: string) => boolean;
} {
    const {
        props: { auth },
        url,
    } = usePage();
    const path = new URL(url, 'http://localhost').pathname;
    const account: NavLink = auth.user
        ? auth.can.access_admin
            ? { label: 'Admin', href: '/admin/analytics', icon: UserRound }
            : { label: 'Pesanan', href: '/orders', icon: UserRound }
        : { label: 'Masuk', href: '/login', icon: UserRound };

    return {
        links: [
            { label: 'Beranda', href: '/', icon: Home },
            { label: 'Katalog', href: catalogIndex().url, icon: LayoutGrid },
            { label: 'Keranjang', href: '/cart', icon: ShoppingBag },
            account,
        ],
        isActive: (href) =>
            href === '/'
                ? path === '/'
                : path === href || path.startsWith(`${href}/`),
    };
}

export default function StorefrontLayout({
    children,
}: {
    children: ReactNode;
}) {
    const { component } = usePage();
    const { links, isActive } = useStoreNav();
    // Checkout punya tombol aksi sendiri di bawah; navigasi mengambang disembunyikan.
    const showDock = !component.startsWith('storefront/checkout');

    return (
        <div className="flex min-h-svh flex-col bg-background text-foreground">
            <header className="glass sticky top-0 z-30 border-b border-border/60">
                <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-4 px-4 md:px-6">
                    <Link
                        href="/"
                        className="rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <BrandMark />
                    </Link>
                    <nav
                        aria-label="Navigasi toko"
                        className="hidden items-center gap-1 md:flex"
                    >
                        {links.map((link) => (
                            <Link
                                key={link.href}
                                href={link.href}
                                aria-current={
                                    isActive(link.href) ? 'page' : undefined
                                }
                                className={cn(
                                    'group relative rounded-full px-4 py-2 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                    isActive(link.href) && 'text-foreground',
                                )}
                            >
                                {link.label}
                                <span
                                    aria-hidden
                                    className={cn(
                                        'absolute inset-x-4 -bottom-0.5 h-0.5 origin-left scale-x-0 rounded-full bg-primary transition-transform duration-500 ease-(--ease-out-expo) group-hover:scale-x-100',
                                        isActive(link.href) && 'scale-x-100',
                                    )}
                                />
                            </Link>
                        ))}
                    </nav>
                    <Link
                        href="/cart"
                        aria-label="Keranjang"
                        className="grid size-10 place-items-center rounded-full border bg-card transition hover:-translate-y-0.5 hover:shadow-card focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:hidden"
                    >
                        <ShoppingBag className="size-[18px]" />
                    </Link>
                </div>
            </header>

            <main
                key={component}
                className={cn(
                    'mx-auto w-full max-w-6xl flex-1 animate-rise px-4 py-6 md:px-6 md:py-10',
                    showDock && 'pb-28 md:pb-10',
                )}
            >
                {children}
            </main>

            <footer className="hidden border-t border-border/60 md:block">
                <div className="mx-auto flex w-full max-w-6xl items-center justify-between gap-6 px-6 py-8 text-sm text-muted-foreground">
                    <BrandMark />
                    <p>© {new Date().getFullYear()} Danis Boutique</p>
                </div>
            </footer>

            {showDock && (
                <nav
                    aria-label="Navigasi toko"
                    className="glass fixed inset-x-4 bottom-4 z-40 flex items-center justify-between rounded-full border border-border/70 p-1.5 shadow-lift md:hidden"
                >
                    {links.map((link) => {
                        const active = isActive(link.href);

                        return (
                            <Link
                                key={link.href}
                                href={link.href}
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'flex min-h-12 flex-1 flex-col items-center justify-center gap-0.5 rounded-full text-[11px] font-medium text-muted-foreground transition-all duration-300 ease-(--ease-out-expo) active:scale-95',
                                    active &&
                                        'bg-primary text-primary-foreground shadow-glow',
                                )}
                            >
                                <link.icon className="size-[18px]" />
                                {link.label}
                            </Link>
                        );
                    })}
                </nav>
            )}
        </div>
    );
}
