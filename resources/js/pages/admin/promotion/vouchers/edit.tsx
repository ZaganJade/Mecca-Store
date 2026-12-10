import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import VoucherForm from '@/components/promotion/voucher-form';
import AdminLayout from '@/layouts/admin-layout';
import type { VoucherEditProps } from '@/types/promotion';

export default function VoucherEdit({
    voucher,
    products,
    categories,
    defaults,
}: VoucherEditProps) {
    return (
        <>
            <Head title={`Edit Voucher ${voucher.code}`} />

            <div className="mx-auto max-w-4xl space-y-5">
                <Link
                    href="/admin/vouchers"
                    className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Semua voucher
                </Link>

                <div className="space-y-1">
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Edit voucher {voucher.code}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Perubahan kebijakan voucher dicatat di activity log
                        (BRULE-26). Kuota yang sudah terpakai tidak ditampilkan
                        di sini karena pencatatan redemption dikerjakan pada
                        Story 13.2.
                    </p>
                </div>

                <VoucherForm
                    action={`/admin/vouchers/${voucher.id}`}
                    method="put"
                    submitLabel="Simpan perubahan"
                    voucher={voucher}
                    products={products}
                    categories={categories}
                    defaults={defaults}
                    codeEditable={false}
                />
            </div>
        </>
    );
}

VoucherEdit.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
