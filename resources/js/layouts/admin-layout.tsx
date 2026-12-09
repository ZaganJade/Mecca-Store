import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { Auth } from '@/types';

export default function AdminLayout({ children }: { children: ReactNode }) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <div className="flex min-h-svh flex-col bg-muted/40 text-foreground">
            <header className="sticky top-0 z-10 border-b bg-background">
                <div className="flex min-h-14 flex-wrap items-center justify-between gap-2 px-4 py-1">
                    <span className="font-semibold text-primary">
                        Admin Danis Boutique
                    </span>
                    {auth.can.owner && (
                        <Link
                            href="/admin/job-failures"
                            className="inline-flex min-h-10 items-center rounded-md px-2 text-sm font-medium text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            Kegagalan job
                        </Link>
                    )}
                </div>
            </header>
            <main className="flex-1 p-4 md:p-6">{children}</main>
        </div>
    );
}
