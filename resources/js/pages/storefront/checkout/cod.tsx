import { Head } from '@inertiajs/react';
import type { CodEligibility } from '@/types/checkout';

const rupiah = new Intl.NumberFormat('id-ID');

export default function CodSummary({
    eligibility,
}: {
    eligibility: CodEligibility;
}) {
    return (
        <>
            <Head title="Opsi pembayaran" />

            <div className="mx-auto w-full max-w-xl space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Opsi pembayaran
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        COD hanya tersedia bila wilayah, nilai order, produk,
                        dan profil akun memenuhi aturan toko.
                    </p>
                </div>

                {eligibility.available ? (
                    <div className="rounded-2xl border bg-card p-4 shadow-card">
                        <p className="font-medium">COD tersedia</p>
                        {eligibility.max_order_value !== null &&
                            eligibility.max_order_value > 0 && (
                                <p className="text-sm text-muted-foreground">
                                    Batas nilai COD Rp
                                    {rupiah.format(eligibility.max_order_value)}
                                    .
                                </p>
                            )}
                    </div>
                ) : (
                    <div className="space-y-2 rounded-xl border border-destructive/40 bg-card p-4">
                        <p className="font-medium">COD tidak tersedia</p>
                        <ul className="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                            {eligibility.reasons.map((reason) => (
                                <li key={reason.code}>{reason.message}</li>
                            ))}
                        </ul>
                    </div>
                )}
            </div>
        </>
    );
}
