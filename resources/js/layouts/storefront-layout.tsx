import { Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { Home, LayoutGrid, ShoppingBag, UserRound } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { BrandMark } from '@/components/brand-mark';
import { WordmarkReveal } from '@/components/landing/wordmark-reveal';
import { cn } from '@/lib/utils';
import { index as catalogIndex } from '@/routes/catalog';

type NavLink = { label: string; href: string; icon: LucideIcon };

const NAV_LINK_CLASS =
    'relative inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium text-muted-foreground transition-colors duration-200 after:absolute after:inset-x-4 after:bottom-2 after:h-px after:origin-right after:scale-x-0 after:bg-primary after:transition-transform after:duration-300 hover:text-foreground hover:after:origin-left hover:after:scale-x-100';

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
    const [scrolled, setScrolled] = useState(false);
    // Checkout punya tombol aksi sendiri di bawah; navigasi mengambang disembunyikan.
    const showDock = !component.startsWith('storefront/checkout');

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 24);

        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    return (
        <div className="flex min-h-svh flex-col bg-background text-foreground">
            <header className="fixed inset-x-0 top-0 z-40 px-3 sm:px-6">
                <div className="mx-auto max-w-6xl">
                    <div
                        className={cn(
                            'flex min-h-16 items-center justify-between gap-2 rounded-full py-2 pr-2 pl-3 backdrop-blur-xl transition-[background-color,box-shadow] duration-300 sm:pl-4',
                            scrolled
                                ? 'bg-background/95 shadow-sm ring-1 ring-border'
                                : 'bg-background/70 ring-1 ring-border/60',
                        )}
                    >
                        <Link
                            href="/"
                            className="inline-flex min-h-11 items-center rounded-full"
                            aria-label="Mecca Store, beranda"
                        >
                            <BrandMark />
                        </Link>
                        <span
                            aria-hidden="true"
                            className="hidden h-px flex-1 bg-border md:block"
                        />
                        <nav
                            aria-label="Navigasi toko"
                            className="hidden items-center divide-x divide-border md:flex"
                        >
                            {links.map((link) => (
                                <Link
                                    key={link.href}
                                    href={link.href}
                                    aria-current={
                                        isActive(link.href) ? 'page' : undefined
                                    }
                                    className={cn(
                                        NAV_LINK_CLASS,
                                        isActive(link.href) &&
                                            'text-foreground after:origin-left after:scale-x-100',
                                    )}
                                >
                                    {link.label}
                                </Link>
                            ))}
                        </nav>
                        <span
                            aria-hidden="true"
                            className="hidden h-px flex-1 bg-border md:block"
                        />
                        <Link
                            href="/cart"
                            aria-label="Keranjang"
                            className="grid size-10 shrink-0 place-items-center rounded-full border bg-card transition hover:-translate-y-0.5 hover:shadow-card focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:hidden"
                        >
                            <ShoppingBag className="size-[18px]" />
                        </Link>
                    </div>
                </div>
            </header>

            <main
                key={component}
                className={cn(
                    'mx-auto w-full max-w-6xl flex-1 animate-rise px-4 pt-24 pb-6 md:px-6 md:pt-28 md:pb-10',
                    showDock && 'pb-28 md:pb-10',
                )}
            >
                {children}
            </main>

            <footer className="overflow-hidden bg-maroon-deep text-white">
                <div className="mx-auto grid max-w-6xl gap-8 px-5 py-12 sm:grid-cols-[1.4fr_1fr_1fr] sm:px-8">
                    <div>
                        <Link href="/" className="inline-flex rounded-lg">
                            <BrandMark tone="inverse" />
                        </Link>
                        <p className="mt-4 max-w-xs text-sm leading-relaxed text-pretty text-white/80">
                            Busana pilihan untuk hari biasa dan momen istimewa.
                        </p>
                    </div>
                    <div>
                        <h2 className="font-semibold">Jelajahi</h2>
                        <ul className="mt-3 space-y-3 text-sm text-white/80">
                            <li>
                                <Link href="/" className="hover:underline">
                                    Beranda
                                </Link>
                            </li>
                            <li>
                                <Link
                                    href={catalogIndex().url}
                                    className="hover:underline"
                                >
                                    Katalog
                                </Link>
                            </li>
                            <li>
                                <Link href="/cart" className="hover:underline">
                                    Keranjang
                                </Link>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h2 className="font-semibold">Akun</h2>
                        <ul className="mt-3 space-y-3 text-sm text-white/80">
                            {links.slice(-1).map((link) => (
                                <li key={link.href}>
                                    <Link
                                        href={link.href}
                                        className="hover:underline"
                                    >
                                        {link.label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <p className="border-t border-white/20 pt-5 text-sm text-white/80 sm:col-span-3">
                        © {new Date().getFullYear()} Mecca Store
                    </p>
                </div>
                <WordmarkReveal
                    text="Mecca Store"
                    className="pb-24 font-display text-[clamp(2.75rem,14vw,12rem)] leading-none font-bold whitespace-nowrap text-white/20 md:pb-3"
                />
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
