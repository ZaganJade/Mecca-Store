import { Head, Link, usePage } from '@inertiajs/react';
import type { ReturnCase } from '@/types/returns';

const date = (value: string) =>
    new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));

export default function ShowReturn({
    return_case: item,
}: {
    return_case: ReturnCase;
}) {
    const page = usePage();
    const flash = page.props.flash as { success?: string } | undefined;
    return (
        <>
            <Head title={`Retur ${item.return_number}`} />
            <div className="mx-auto max-w-2xl space-y-4">
                <Link href="/returns" className="text-sm underline">
                    Semua retur saya
                </Link>
                <h1 className="text-xl font-semibold break-words">
                    {item.return_number}
                </h1>
                <p
                    role="status"
                    className="rounded-xl border bg-primary/5 p-4 font-medium text-primary"
                >
                    ◷ {item.status_label}
                </p>
                {flash?.success && <p role="status">{flash.success}</p>}
                {Object.values(page.props.errors ?? {}).map((error, index) => (
                    <p
                        role="alert"
                        key={index}
                        className="text-sm text-destructive"
                    >
                        {error}
                    </p>
                ))}
                <section className="space-y-2 rounded-xl border bg-card p-4">
                    <h2 className="font-semibold">Pengajuan</h2>
                    <p className="text-sm break-words whitespace-pre-wrap">
                        {item.reason}
                    </p>
                    <p className="text-sm">
                        Permintaan:{' '}
                        {item.requested_resolution === 'replacement'
                            ? 'Barang pengganti'
                            : 'Refund'}
                    </p>
                    {item.items.map((line) => (
                        <p key={line.id} className="text-sm break-words">
                            {line.name} · {line.sku} · {line.quantity} pcs
                        </p>
                    ))}
                    {item.decision_reason && (
                        <p className="text-sm whitespace-pre-wrap">
                            Catatan toko: {item.decision_reason}
                        </p>
                    )}
                </section>
                <section className="space-y-3 rounded-xl border bg-card p-4">
                    <h2 className="font-semibold">Bukti privat</h2>
                    <div className="grid grid-cols-2 gap-3">
                        {item.evidence.map((evidence, index) =>
                            evidence.url ? (
                                <a
                                    key={evidence.id}
                                    href={evidence.url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <img
                                        src={evidence.url}
                                        alt={`Foto bukti retur ${index + 1}`}
                                        className="aspect-square w-full rounded-lg object-cover"
                                    />
                                </a>
                            ) : (
                                <p key={evidence.id} className="text-sm">
                                    Bukti tersimpan privat. Akses tautan belum
                                    dikonfigurasi.
                                </p>
                            ),
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        Tautan bukti berumur pendek dan tetap memerlukan izin
                        akun.
                    </p>
                </section>
                <section className="rounded-xl border bg-card p-4">
                    <h2 className="mb-3 font-semibold">Perjalanan retur</h2>
                    <ol className="space-y-3">
                        {item.history.map((entry, index) => (
                            <li
                                key={index}
                                className="border-l-2 border-primary pl-3 text-sm"
                            >
                                <p>{entry.status.replaceAll('_', ' ')}</p>
                                <p className="text-xs text-muted-foreground">
                                    {date(entry.occurred_at)} WIB
                                </p>
                                {entry.reason && <p>{entry.reason}</p>}
                            </li>
                        ))}
                    </ol>
                </section>
            </div>
        </>
    );
}
