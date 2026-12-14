import { Head, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { AgentStatusBadge } from '@/components/agent-status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import StorefrontLayout from '@/layouts/storefront-layout';
import type { AgentApplication } from '@/types/customer';

export default function AgentApplicationPage({
    application,
}: {
    application: AgentApplication | null;
}) {
    const canApply = application === null || application.status === 'rejected';
    const form = useForm({
        business_name: application?.business_name ?? '',
        phone: application?.phone ?? '',
        city: application?.city ?? '',
        sales_channel: application?.sales_channel ?? '',
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/account/agent', { preserveScroll: true });
    };

    return (
        <>
            <Head title="Daftar agen" />

            <div className="mx-auto max-w-xl space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Program agen
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Agen aktif mendapat harga khusus dengan minimum order
                        per level.
                    </p>
                </div>

                {application && (
                    <section className="space-y-2 rounded-2xl border bg-card p-4 text-sm shadow-card">
                        <div className="flex items-center justify-between gap-3">
                            <p className="font-medium">
                                {application.business_name}
                            </p>
                            <AgentStatusBadge
                                status={application.status}
                                label={application.status_label}
                            />
                        </div>
                        <p className="text-muted-foreground">
                            Diajukan {application.applied_at_display}
                        </p>
                        {application.status === 'active' && (
                            <p>
                                Level{' '}
                                <strong className="capitalize">
                                    {application.level_label}
                                </strong>{' '}
                                · minimum order {application.min_order_qty} pcs
                                · berlaku {application.effective_from_display}
                            </p>
                        )}
                        {application.status_reason && (
                            <p className="text-muted-foreground">
                                Catatan: {application.status_reason}
                            </p>
                        )}
                    </section>
                )}

                {canApply && (
                    <form
                        onSubmit={submit}
                        className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                    >
                        <h2 className="font-semibold">
                            {application
                                ? 'Ajukan ulang'
                                : 'Ajukan sebagai agen'}
                        </h2>
                        {(
                            [
                                ['business_name', 'Nama usaha', 'organization'],
                                ['phone', 'No. HP', 'tel'],
                                ['city', 'Kota', 'address-level2'],
                                [
                                    'sales_channel',
                                    'Kanal penjualan (opsional)',
                                    'off',
                                ],
                            ] as const
                        ).map(([name, label, autoComplete]) => (
                            <div key={name} className="grid gap-1.5">
                                <Label htmlFor={name}>{label}</Label>
                                <Input
                                    id={name}
                                    autoComplete={autoComplete}
                                    value={form.data[name]}
                                    onChange={(e) =>
                                        form.setData(name, e.target.value)
                                    }
                                />
                                <InputError message={errors[name]} />
                            </div>
                        ))}
                        <InputError message={errors.application} />
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Mengirim…' : 'Kirim pengajuan'}
                        </Button>
                    </form>
                )}
            </div>
        </>
    );
}

AgentApplicationPage.layout = (page: ReactNode) => (
    <StorefrontLayout>{page}</StorefrontLayout>
);
