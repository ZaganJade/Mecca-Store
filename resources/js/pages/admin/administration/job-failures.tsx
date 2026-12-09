import { Head, router } from '@inertiajs/react';
import { CircleAlert, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import type { Paginated, QueueJobFailureEntry } from '@/types/administration';

type FailurePage = Paginated<QueueJobFailureEntry> & {
    prev_page_url: string | null;
    next_page_url: string | null;
};

function shortName(name: string) {
    return name.split('\\').at(-1) ?? name;
}

export default function QueueJobFailures({
    failures,
}: {
    failures: FailurePage;
}) {
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(false);

    function load(url?: string) {
        const showError = () => {
            setError(true);
            return false;
        };

        router.visit(url ?? window.location.href, {
            only: ['failures'],
            preserveState: true,
            preserveScroll: url === undefined,
            onStart: () => {
                setLoading(true);
                setError(false);
            },
            onHttpException: showError,
            onNetworkError: showError,
            onFinish: () => setLoading(false),
        });
    }

    return (
        <>
            <Head title="Kegagalan job" />

            <section
                className="mx-auto max-w-5xl space-y-4"
                aria-labelledby="failures-title"
                aria-busy={loading}
            >
                <header className="flex flex-wrap items-end justify-between gap-3 border-b-2 border-primary pb-4">
                    <div className="space-y-1">
                        <p className="text-xs font-semibold tracking-wide text-primary uppercase">
                            Operasional · Antrean
                        </p>
                        <h1
                            id="failures-title"
                            className="text-2xl font-semibold"
                        >
                            Kegagalan job
                        </h1>
                        <p className="max-w-lg text-sm text-muted-foreground">
                            Riwayat kegagalan akhir. Gunakan ID korelasi untuk
                            menelusuri job tanpa membuka data internalnya.
                        </p>
                    </div>
                    <Button disabled={loading} onClick={() => load()}>
                        <RefreshCw aria-hidden="true" />
                        {loading ? 'Memuat…' : 'Muat ulang'}
                    </Button>
                </header>

                {error && (
                    <p
                        role="alert"
                        className="rounded-md border border-destructive/40 bg-card p-3 text-sm text-destructive"
                    >
                        Daftar gagal dimuat. Coba muat ulang.
                    </p>
                )}

                <p role="status" className="text-sm text-muted-foreground">
                    {loading
                        ? 'Memuat daftar…'
                        : `${failures.total} kegagalan tercatat`}
                </p>

                {failures.data.length === 0 ? (
                    <div className="rounded-lg border border-dashed bg-card px-4 py-8 text-center">
                        <p className="font-medium">
                            {failures.total === 0
                                ? 'Belum ada kegagalan job tercatat.'
                                : 'Tidak ada catatan di halaman ini.'}
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y rounded-lg border bg-card">
                        {failures.data.map((failure) => (
                            <li
                                key={failure.correlation_id}
                                className="grid min-w-0 gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]"
                            >
                                <div className="min-w-0">
                                    <p
                                        className="flex items-start gap-2 font-semibold break-all"
                                        title={failure.job_name}
                                    >
                                        <CircleAlert
                                            aria-hidden="true"
                                            className="mt-0.5 size-4 shrink-0 text-destructive"
                                        />
                                        {shortName(failure.job_name)}
                                    </p>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {failure.failed_at} WIB ·{' '}
                                        {failure.attempts} percobaan
                                    </p>
                                </div>
                                <dl className="grid min-w-0 grid-cols-[auto_minmax(0,1fr)] gap-x-3 gap-y-1 text-sm">
                                    <dt className="text-muted-foreground">
                                        Antrean
                                    </dt>
                                    <dd className="break-all">
                                        {failure.queue}
                                    </dd>
                                    <dt className="text-muted-foreground">
                                        Objek
                                    </dt>
                                    <dd className="break-all">
                                        {failure.object_id !== null
                                            ? `${failure.object_type} #${failure.object_id}`
                                            : 'Tidak tersedia'}
                                    </dd>
                                    <dt className="text-muted-foreground">
                                        Tipe error
                                    </dt>
                                    <dd
                                        className="break-all"
                                        title={failure.error_type}
                                    >
                                        {shortName(failure.error_type)}
                                    </dd>
                                    <dt className="text-muted-foreground">
                                        ID korelasi
                                    </dt>
                                    <dd>
                                        <code className="text-xs break-all">
                                            {failure.correlation_id}
                                        </code>
                                    </dd>
                                </dl>
                            </li>
                        ))}
                    </ul>
                )}

                {failures.last_page > 1 && (
                    <nav
                        aria-label="Halaman kegagalan job"
                        className="flex flex-wrap items-center justify-between gap-2"
                    >
                        <span className="text-sm text-muted-foreground">
                            Halaman {failures.current_page} dari{' '}
                            {failures.last_page}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                disabled={
                                    loading || failures.prev_page_url === null
                                }
                                onClick={() =>
                                    load(failures.prev_page_url ?? undefined)
                                }
                            >
                                Sebelumnya
                            </Button>
                            <Button
                                variant="outline"
                                disabled={
                                    loading || failures.next_page_url === null
                                }
                                onClick={() =>
                                    load(failures.next_page_url ?? undefined)
                                }
                            >
                                Berikutnya
                            </Button>
                        </div>
                    </nav>
                )}
            </section>
        </>
    );
}
