import { Head, Link } from '@inertiajs/react';

export default function Returns({
    returns,
}: {
    returns: {
        data: { return_number: string; status_label: string }[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}) {
    return (
        <>
            <Head title="Retur saya" />
            <div className="mx-auto max-w-2xl space-y-4">
                <h1 className="text-2xl font-semibold">Retur saya</h1>
                <Link href="/orders" className="text-sm underline">
                    Lihat pesanan
                </Link>
                {returns.data.length === 0 && (
                    <p className="rounded-xl border border-dashed p-6 text-sm">
                        Belum ada pengajuan retur. Ajukan dari detail pesanan
                        yang sudah terkirim.
                    </p>
                )}
                {returns.data.map((item) => (
                    <Link
                        key={item.return_number}
                        href={`/returns/${item.return_number}`}
                        className="block space-y-2 rounded-xl border p-4"
                    >
                        <h2 className="font-medium break-words">
                            {item.return_number}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {item.status_label}
                        </p>
                    </Link>
                ))}
                <nav aria-label="Halaman retur" className="flex gap-4 text-sm">
                    {returns.prev_page_url && (
                        <Link href={returns.prev_page_url}>Sebelumnya</Link>
                    )}
                    {returns.next_page_url && (
                        <Link href={returns.next_page_url}>Berikutnya</Link>
                    )}
                </nav>
            </div>
        </>
    );
}
