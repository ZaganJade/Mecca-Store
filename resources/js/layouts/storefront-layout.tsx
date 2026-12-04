import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { index as catalogIndex } from '@/routes/catalog';

export default function StorefrontLayout({
    children,
}: {
    children: ReactNode;
}) {
    return (
        <div className="flex min-h-svh flex-col bg-background text-foreground">
            <header className="sticky top-0 z-10 border-b bg-background/95 backdrop-blur">
                <div className="mx-auto flex h-14 w-full max-w-5xl items-center justify-between px-4">
                    <Link
                        href="/"
                        className="font-semibold text-primary focus-visible:underline focus-visible:outline-none"
                    >
                        Danis Boutique
                    </Link>
                    <nav
                        aria-label="Navigasi toko"
                        className="flex items-center gap-1"
                    >
                        <Link
                            href={catalogIndex().url}
                            className="rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            Katalog
                        </Link>
                        <Link
                            href="/cart"
                            className="rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            Keranjang
                        </Link>
                    </nav>
                </div>
            </header>
            <main className="mx-auto w-full max-w-5xl flex-1 px-4 py-6">
                {children}
            </main>
        </div>
    );
}
