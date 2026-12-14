import { Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    ArrowUpRight,
    Home,
    LayoutGrid,
    ShoppingBag,
    UserRound,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { BrandMark } from '@/components/brand-mark';
import { WordmarkReveal } from '@/components/landing/wordmark-reveal';
import { Button } from '@/components/ui/button';
import { ThemeToggle } from '@/components/theme-toggle';
import { cn } from '@/lib/utils';
import { index as catalogIndex } from '@/routes/catalog';

type NavLink = { label: string; href: string; icon: LucideIcon };

const NAV_LINK_CLASS =
    'relative inline-flex min-h-11 items-center rounded-full px-4 text-sm font-normal text-muted-foreground transition-colors duration-200 after:absolute after:inset-x-4 after:bottom-2 after:h-px after:origin-right after:scale-x-0 after:bg-primary after:transition-transform after:duration-300 hover:text-foreground hover:after:origin-left hover:after:scale-x-100';

function useStoreNav(): {
    links: NavLink[];
    cart: NavLink;
    account: NavLink;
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
            : { label: 'Akun', href: '/account', icon: UserRound }
        : { label: 'Masuk', href: '/login', icon: UserRound };

    return {
        links: [
            { label: 'Beranda', href: '/', icon: Home },
            { label: 'Katalog', href: catalogIndex().url, icon: LayoutGrid },
        ],
        cart: { label: 'Keranjang', href: '/cart', icon: ShoppingBag },
        account,
        isActive: (href) =>
            href === '/'
                ? path === '/'
                : // Halaman turunan akun (pesanan, retur, pengaturan) tetap menyorot tab Akun.
                  (href === '/account'
                      ? ['/account', '/orders', '/returns', '/settings']
                      : [href]
                  ).some(
                      (base) => path === base || path.startsWith(`${base}/`),
                  ),
    };
}

export default function StorefrontLayout({
    children,
}: {
    children: ReactNode;
}) {
    const {
        component,
        props: { contentPages },
    } = usePage();
    const { links, cart, account, isActive } = useStoreNav();
    const [scrolled, setScrolled] = useState(false);
    // Checkout punya tombol aksi sendiri di bawah; navigasi mengambang disembunyikan.
    const showDock = !component.startsWith('storefront/checkout');
    const cta =
        component === 'storefront/catalog/index'
            ? { href: '/cart', label: 'Keranjang' }
            : { href: catalogIndex().url, label: 'Buka katalog' };

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 24);

        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    return (
        <div className="storefront flex min-h-svh flex-col bg-background text-foreground">
            <header className="landing-header fixed inset-x-0 top-0 z-50 px-3 sm:px-6">
                <div className="mx-auto max-w-7xl">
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
                        <div className="flex items-center gap-1">
                            <ThemeToggle />
                            <Button
                                asChild
                                variant="ghost"
                                size="icon"
                                className="hidden size-11 sm:inline-flex"
                            >
                                <Link href="/cart" aria-label="Keranjang">
                                    <ShoppingBag aria-hidden="true" />
                                </Link>
                            </Button>
                            <Button
                                asChild
                                variant="ghost"
                                className="hidden min-h-11 sm:inline-flex"
                            >
                                <Link href={account.href}>{account.label}</Link>
                            </Button>
                            <Button
                                asChild
                                className="hidden min-h-11 lg:inline-flex"
                            >
                                <Link href={cta.href}>
                                    {cta.label}{' '}
                                    <ArrowUpRight aria-hidden="true" />
                                </Link>
                            </Button>
                            <Link
                                href="/cart"
                                aria-label="Keranjang"
                                className="grid size-10 shrink-0 place-items-center rounded-full border bg-card transition hover:-translate-y-0.5 hover:shadow-card focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:hidden"
                            >
                                <ShoppingBag className="size-[18px]" />
                            </Link>
                        </div>
                    </div>
                </div>
            </header>

            <main
                key={component}
                className={cn(
                    'mx-auto w-full max-w-7xl flex-1 animate-rise px-4 pt-24 pb-6 md:px-6 md:pt-28 md:pb-10',
                    showDock && 'pb-28 md:pb-10',
                )}
            >
                {children}
            </main>

            <footer className="overflow-hidden bg-maroon-deep text-white">
                <div className="mx-auto grid max-w-7xl gap-8 px-5 py-12 sm:grid-cols-[1.4fr_1fr_1fr] sm:px-8">
                    <div>
                        <Link href="/" className="inline-flex rounded-lg">
                            <BrandMark tone="inverse" />
                        </Link>
                        <p className="mt-4 max-w-xs text-sm leading-relaxed text-pretty text-white/80">
                            Busana pilihan untuk hari biasa dan momen istimewa.
                        </p>
                    </div>
                    <div>
                        <h2 className="font-normal">Jelajahi</h2>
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
                        <h2 className="font-normal">Akun</h2>
                        <ul className="mt-3 space-y-3 text-sm text-white/80">
                            <li>
                                <Link
                                    href={account.href}
                                    className="hover:underline"
                                >
                                    {account.label}
                                </Link>
                            </li>
                        </ul>
                    </div>
                    {contentPages.length > 0 && (
                        <ul className="flex flex-wrap gap-x-5 gap-y-2 text-sm text-white/80 sm:col-span-3">
                            {contentPages.map((page) => (
                                <li key={page.slug}>
                                    <Link
                                        href={`/pages/${page.slug}`}
                                        className="hover:underline"
                                    >
                                        {page.title}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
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
                    {[...links, cart, account].map((link) => {
                        const active = isActive(link.href);

                        return (
                            <Link
                                key={link.href}
                                href={link.href}
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'flex min-h-12 flex-1 flex-col items-center justify-center gap-0.5 rounded-full text-[11px] font-normal text-muted-foreground transition-all duration-300 ease-(--ease-out-expo) active:scale-95',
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
