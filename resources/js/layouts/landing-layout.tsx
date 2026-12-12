import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, Menu, ShoppingBag } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { PropsWithChildren } from 'react';
import { BrandMark } from '@/components/brand-mark';
import { WordmarkReveal } from '@/components/landing/wordmark-reveal';
import { ThemeToggle } from '@/components/theme-toggle';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { login, register } from '@/routes';
import { index as catalogIndex } from '@/routes/catalog';
import { cn } from '@/lib/utils';

const sections = [
    { label: 'Koleksi', href: '#koleksi' },
    { label: 'Cara belanja', href: '#cara-belanja' },
    { label: 'Tanya jawab', href: '#tanya-jawab' },
];

/** Tautan nav dengan garis bawah yang tumbuh dari kanan ke kiri saat disorot. */
const NAV_LINK_CLASS =
    'relative inline-flex min-h-11 items-center rounded-full px-4 text-sm font-normal transition-colors duration-200 after:absolute after:inset-x-4 after:bottom-2 after:h-px after:origin-right after:scale-x-0 after:bg-primary after:transition-transform after:duration-300 hover:after:origin-left hover:after:scale-x-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

export default function LandingLayout({ children }: PropsWithChildren) {
    const { auth } = usePage().props;
    const [scrolled, setScrolled] = useState(false);
    const account = auth.can.access_admin
        ? { href: '/admin', label: 'Dashboard' }
        : auth.user
          ? { href: '/settings/profile', label: 'Akun saya' }
          : { href: login().url, label: 'Masuk' };
    const catalog = catalogIndex().url;

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 24);

        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    return (
        <div className="mecca-landing min-h-dvh bg-background">
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-full focus:bg-background focus:px-4 focus:py-3"
            >
                Lewati ke konten
            </a>
            <header className="landing-header fixed inset-x-0 top-0 z-50 px-3 sm:px-6">
                <div className="mx-auto max-w-7xl">
                    <nav
                        aria-label="Navigasi utama"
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
                            className="hidden h-px flex-1 bg-border lg:block"
                        />
                        <ul className="hidden items-center divide-x divide-border lg:flex">
                            {sections.map(({ href, label }) => (
                                <li key={href} className="px-1">
                                    <a href={href} className={NAV_LINK_CLASS}>
                                        {label}
                                    </a>
                                </li>
                            ))}
                        </ul>
                        <span
                            aria-hidden="true"
                            className="hidden h-px flex-1 bg-border lg:block"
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
                                <Link href={catalog}>
                                    Buka katalog{' '}
                                    <ArrowUpRight aria-hidden="true" />
                                </Link>
                            </Button>
                            <DropdownMenu modal={false}>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        className="size-11 lg:hidden"
                                        aria-label="Menu navigasi"
                                    >
                                        <Menu aria-hidden="true" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    sideOffset={10}
                                    aria-label="Navigasi Mecca Store"
                                    className="landing-menu w-56 max-w-[calc(100vw-1.5rem)] overscroll-contain rounded-2xl lg:hidden"
                                >
                                    {sections.map(({ href, label }) => (
                                        <DropdownMenuItem
                                            key={href}
                                            asChild
                                            className="min-h-11"
                                        >
                                            <a href={href}>{label}</a>
                                        </DropdownMenuItem>
                                    ))}
                                    <DropdownMenuItem
                                        asChild
                                        className="min-h-11"
                                    >
                                        <Link href={catalog}>Buka katalog</Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        asChild
                                        className="min-h-11"
                                    >
                                        <Link href="/cart">Keranjang</Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        asChild
                                        className="min-h-11"
                                    >
                                        <Link href={account.href}>
                                            {account.label}
                                        </Link>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </nav>
                </div>
            </header>
            <main id="konten" tabIndex={-1} className="pt-20 sm:pt-24">
                {children}
            </main>
            <footer className="overflow-hidden bg-maroon-deep text-white">
                <div className="mx-auto grid max-w-7xl gap-10 px-5 py-14 sm:grid-cols-[1.4fr_1fr_1fr] sm:px-8">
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
                                <Link
                                    href={catalog}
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
                            <li>
                                <a
                                    href="#cara-belanja"
                                    className="hover:underline"
                                >
                                    Cara belanja
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h2 className="font-normal">Bantuan dan akun</h2>
                        <ul className="mt-3 space-y-3 text-sm text-white/80">
                            <li>
                                <a
                                    href="#tanya-jawab"
                                    className="hover:underline"
                                >
                                    Tanya jawab
                                </a>
                            </li>
                            <li>
                                <Link
                                    href={account.href}
                                    className="hover:underline"
                                >
                                    {account.label}
                                </Link>
                            </li>
                            {auth.can.shop && (
                                <li>
                                    <Link
                                        href="/orders"
                                        className="hover:underline"
                                    >
                                        Pesanan saya
                                    </Link>
                                </li>
                            )}
                            {!auth.user && (
                                <li>
                                    <Link
                                        href={register()}
                                        className="hover:underline"
                                    >
                                        Buat akun
                                    </Link>
                                </li>
                            )}
                        </ul>
                    </div>
                    <p className="border-t border-white/20 pt-5 text-sm text-white/80 sm:col-span-3">
                        © {new Date().getFullYear()} Mecca Store · Foto pada
                        beranda adalah ilustrasi.
                    </p>
                </div>
                <WordmarkReveal
                    text="Mecca Store"
                    className="pb-3 font-display text-[clamp(2.75rem,14vw,12rem)] leading-none font-bold whitespace-nowrap text-white/20"
                />
            </footer>
        </div>
    );
}
