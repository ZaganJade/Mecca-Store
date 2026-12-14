import { Head, router, usePage } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';

type Integration = {
    provider: string;
    label: string;
    driver: string;
    secret_ref: string | null;
    secret_configured: boolean;
    secret_hint: string | null;
    rotated_at_display: string | null;
};

export default function Integrations({
    environment,
    integrations,
}: {
    environment: string;
    integrations: Integration[];
}) {
    const errors = usePage().props.errors as Record<string, string | undefined>;

    const rotate = (integration: Integration) => {
        // AKS-10: konfirmasi objek dan dampak sebelum mencatat rotasi.
        if (
            !window.confirm(
                `Catat rotasi secret ${integration.label}? Pastikan nilai baru sudah dipasang di environment server (${integration.secret_ref}).`,
            )
        ) {
            return;
        }
        router.post(
            `/admin/integrations/${integration.provider}/rotate`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Integrasi" />
            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Integrasi provider
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Environment: {environment}. Secret hanya disimpan di
                        environment server; halaman ini menampilkan hint termask
                        dan riwayat rotasi, bukan nilai secret.
                    </p>
                </div>
                <ul className="space-y-2">
                    {integrations.map((integration) => (
                        <li
                            key={integration.provider}
                            className="space-y-2 rounded-2xl border bg-card p-4 shadow-card"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h2 className="font-medium">
                                    {integration.label}
                                </h2>
                                <span className="rounded-full bg-muted px-2 py-1 font-mono text-xs">
                                    driver: {integration.driver}
                                </span>
                            </div>
                            {integration.secret_ref === null ? (
                                <p className="text-sm text-muted-foreground">
                                    Tidak memakai secret pada driver ini.
                                </p>
                            ) : (
                                <>
                                    <dl className="grid gap-2 text-sm sm:grid-cols-3">
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Secret ref
                                            </dt>
                                            <dd className="font-mono">
                                                {integration.secret_ref}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Status
                                            </dt>
                                            <dd>
                                                {integration.secret_configured
                                                    ? `Terpasang ${integration.secret_hint ?? ''}`
                                                    : 'Belum diisi'}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Rotasi terakhir
                                            </dt>
                                            <dd>
                                                {integration.rotated_at_display
                                                    ? `${integration.rotated_at_display} WIB`
                                                    : 'Belum dicatat'}
                                            </dd>
                                        </div>
                                    </dl>
                                    <InputError
                                        message={
                                            errors[
                                                `integration_${integration.provider}`
                                            ]
                                        }
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => rotate(integration)}
                                    >
                                        Catat rotasi
                                    </Button>
                                </>
                            )}
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}
