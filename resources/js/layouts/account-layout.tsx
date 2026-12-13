import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AdminLayout from '@/layouts/admin-layout';
import StorefrontLayout from '@/layouts/storefront-layout';

/** Pengaturan akun dipakai semua peran: staf tetap di shell admin, pelanggan/agen di shell toko. */
export default function AccountLayout({ children }: { children: ReactNode }) {
    const { auth } = usePage().props;

    return auth.can.access_admin ? (
        <AdminLayout>{children}</AdminLayout>
    ) : (
        <StorefrontLayout>{children}</StorefrontLayout>
    );
}
