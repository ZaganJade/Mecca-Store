import { Head } from '@inertiajs/react';

export default function ContentPageShow({
    page,
}: {
    page: { title: string; body: string; updated_at_display: string | null };
}) {
    return (
        <>
            <Head title={page.title} />
            <article className="mx-auto max-w-2xl space-y-4 py-4">
                <h1 className="text-3xl font-normal text-balance">
                    {page.title}
                </h1>
                {page.updated_at_display && (
                    <p className="text-xs text-muted-foreground">
                        Diperbarui {page.updated_at_display}
                    </p>
                )}
                <div className="text-sm leading-relaxed whitespace-pre-line text-foreground/90">
                    {page.body}
                </div>
            </article>
        </>
    );
}
