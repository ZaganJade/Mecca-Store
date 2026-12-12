import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AdminSidebar } from '@/components/admin-sidebar';
import { AppShell } from '@/components/app-shell';
import { ThemeToggle } from '@/components/theme-toggle';
import { SidebarInset, SidebarTrigger } from '@/components/ui/sidebar';

export default function AdminLayout({ children }: { children: ReactNode }) {
    const { component } = usePage();

    return (
        <AppShell variant="sidebar">
            <AdminSidebar />
            <SidebarInset className="min-w-0 overflow-x-clip">
                <header className="glass sticky top-0 z-20 flex h-14 shrink-0 items-center gap-3 border-b border-border/60 px-4 md:rounded-t-3xl md:px-6">
                    <SidebarTrigger className="-ml-1 rounded-full" />
                    <span className="h-5 w-px bg-border" aria-hidden />
                    <span className="text-sm font-medium text-muted-foreground">
                        Admin Mecca Store
                    </span>
                    <ThemeToggle className="ml-auto size-9" />
                </header>
                {/* key per halaman: animasi masuk diputar ulang saat pindah halaman, tidak saat filter. */}
                <main
                    key={component}
                    className="flex-1 animate-rise p-4 md:p-8"
                >
                    {children}
                </main>
            </SidebarInset>
        </AppShell>
    );
}
