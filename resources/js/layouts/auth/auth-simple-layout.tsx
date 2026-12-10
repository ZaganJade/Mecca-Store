import { Link } from '@inertiajs/react';
import { BrandMark } from '@/components/brand-mark';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-[1.05fr_1fr]">
            {/* Panel merek (desktop): gradien maroon dengan tipografi serif. */}
            <aside className="relative hidden overflow-hidden bg-primary p-12 text-primary-foreground lg:flex lg:flex-col lg:justify-between">
                <div
                    aria-hidden
                    className="absolute -top-32 -right-24 size-[28rem] animate-float rounded-full bg-[radial-gradient(circle,oklch(0.82_0.075_78/0.35),transparent_65%)]"
                />
                <div
                    aria-hidden
                    className="absolute -bottom-40 -left-24 size-[32rem] rounded-full bg-[radial-gradient(circle,oklch(0.851_0.062_7.1/0.25),transparent_65%)]"
                />
                <Link href={home()} className="relative w-fit">
                    <BrandMark tone="inverse" />
                </Link>
                <div className="relative max-w-md animate-rise">
                    <p className="font-display text-5xl leading-[1.05] font-normal tracking-tight">
                        Busana yang <em className="text-blush">anggun</em>,
                        dipilih dengan cermat.
                    </p>
                </div>
                <p className="relative text-sm text-white/70">
                    © {new Date().getFullYear()} Danis Boutique
                </p>
            </aside>

            <div className="bg-atelier flex flex-col items-center justify-center p-6 md:p-10">
                <div className="w-full max-w-sm animate-rise">
                    <div className="flex flex-col gap-8">
                        <div className="flex flex-col items-center gap-5 text-center">
                            <Link
                                href={home()}
                                className="rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:hidden"
                            >
                                <BrandMark />
                                <span className="sr-only">{title}</span>
                            </Link>
                            <div className="space-y-2">
                                <h1 className="text-3xl font-medium">
                                    {title}
                                </h1>
                                <p className="text-sm text-muted-foreground">
                                    {description}
                                </p>
                            </div>
                        </div>
                        <div className="rounded-3xl border bg-card p-6 shadow-card sm:p-7">
                            {children}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
