import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Campaign, CampaignPublication } from '@/types/promotion';

type Props = {
    campaigns: {
        data: Campaign[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    request_key: string;
    api_enabled: boolean;
    api_disabled_reason: string;
};

const PUBLICATION_LABELS: Record<CampaignPublication['status'], string> = {
    queued: 'Menunggu publikasi',
    published: 'Terpublikasi',
    failed: 'Gagal dipublikasikan',
};

export default function Campaigns({
    campaigns,
    request_key,
    api_enabled,
    api_disabled_reason,
}: Props) {
    const form = useForm({
        name: '',
        source: 'instagram',
        medium: 'social',
        destination_path: '/',
        caption: '',
        idempotency_key: request_key,
    });
    const [copied, setCopied] = useState<number | null>(null);
    const [copyError, setCopyError] = useState('');
    return (
        <>
            <Head title="Campaign manual" />
            <div className="mx-auto w-full max-w-3xl space-y-5 p-4">
                <h1 className="text-2xl font-medium md:text-3xl">
                    Campaign manual
                </h1>
                {api_enabled ? (
                    <section className="space-y-1 rounded-xl border p-4">
                        <h2 className="font-medium">
                            Publikasi otomatis aktif
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Campaign baru langsung bisa dipakai lewat tautan;
                            publikasi ke kanal berjalan di background dan
                            hasilnya tercatat di bawah.
                        </p>
                    </section>
                ) : (
                    <section className="space-y-2 rounded-xl border p-4">
                        <h2 className="font-medium">
                            Publikasi API belum tersedia
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {api_disabled_reason}
                        </p>
                        <Button disabled variant="outline">
                            Publikasi otomatis dinonaktifkan
                        </Button>
                    </section>
                )}
                <form
                    className="space-y-3 rounded-xl border p-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.transform((data) => ({
                            ...data,
                            idempotency_key: request_key,
                        }));
                        form.post('/admin/campaigns', {
                            onSuccess: () => form.reset('name', 'caption'),
                        });
                    }}
                >
                    <h2 className="font-medium">
                        Buat tautan untuk publikasi manual
                    </h2>
                    {(
                        [
                            'name',
                            'source',
                            'medium',
                            'destination_path',
                            'caption',
                        ] as const
                    ).map((key) => (
                        <div key={key} className="grid gap-1">
                            <Label htmlFor={key}>
                                {
                                    {
                                        name: 'Nama campaign',
                                        source: 'Sumber / kanal',
                                        medium: 'Medium',
                                        destination_path:
                                            'Path tujuan dalam toko',
                                        caption: 'Caption (opsional)',
                                    }[key]
                                }
                            </Label>
                            <Input
                                id={key}
                                value={form.data[key]}
                                onChange={(event) =>
                                    form.setData(key, event.target.value)
                                }
                            />
                            <InputError message={form.errors[key]} />
                        </div>
                    ))}
                    <Button disabled={form.processing} type="submit">
                        {form.processing
                            ? 'Menyiapkan…'
                            : 'Buat tautan campaign'}
                    </Button>
                </form>
                {form.recentlySuccessful && (
                    <p role="status">
                        {api_enabled
                            ? 'Tautan campaign siap; publikasi otomatis diantrekan.'
                            : 'Tautan manual berhasil dibuat. Tidak ada publikasi otomatis.'}
                    </p>
                )}
                {copyError && (
                    <p role="alert" className="text-destructive">
                        {copyError}
                    </p>
                )}
                {campaigns.data.length === 0 && (
                    <p className="rounded-xl border p-6">
                        Belum ada campaign. Buat tautan pertama di atas.
                    </p>
                )}
                {campaigns.data.map((campaign) => (
                    <article
                        key={campaign.id}
                        className="space-y-2 rounded-xl border p-4"
                    >
                        <h2 className="font-medium">{campaign.name}</h2>
                        <p className="text-sm">
                            {campaign.source} · {campaign.medium} ·{' '}
                            {campaign.mode}
                        </p>
                        <Label htmlFor={`link-${campaign.id}`}>
                            Tautan campaign
                        </Label>
                        <Input
                            id={`link-${campaign.id}`}
                            readOnly
                            value={campaign.campaign_url}
                            onFocus={(event) => event.target.select()}
                        />
                        <Button
                            variant="outline"
                            onClick={async () => {
                                try {
                                    await navigator.clipboard.writeText(
                                        campaign.campaign_url,
                                    );
                                    setCopied(campaign.id);
                                    setCopyError('');
                                } catch {
                                    setCopyError(
                                        'Clipboard tidak tersedia. Pilih tautan di atas lalu salin secara manual.',
                                    );
                                }
                            }}
                        >
                            {copied === campaign.id
                                ? 'Tersalin'
                                : 'Salin tautan'}
                        </Button>
                        {campaign.caption && (
                            <p className="text-sm whitespace-pre-wrap">
                                {campaign.caption}
                            </p>
                        )}
                        {campaign.publications.length > 0 && (
                            <ul
                                aria-label="Riwayat publikasi"
                                className="space-y-1 border-t pt-2 text-sm"
                            >
                                {campaign.publications.map((publication) => (
                                    <li key={publication.id}>
                                        <span
                                            className={
                                                publication.status === 'failed'
                                                    ? 'font-medium text-destructive'
                                                    : 'font-medium'
                                            }
                                        >
                                            {
                                                PUBLICATION_LABELS[
                                                    publication.status
                                                ]
                                            }
                                        </span>{' '}
                                        · {publication.channel}
                                        {publication.post_ref &&
                                            ` · ${publication.post_ref}`}
                                        {publication.error_code &&
                                            ` · ${publication.error_code}`}
                                        {' · '}
                                        {publication.published_at ??
                                            publication.created_at}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </article>
                ))}
                <nav className="flex gap-4" aria-label="Halaman campaign">
                    {campaigns.prev_page_url && (
                        <Link href={campaigns.prev_page_url}>Sebelumnya</Link>
                    )}
                    {campaigns.next_page_url && (
                        <Link href={campaigns.next_page_url}>Berikutnya</Link>
                    )}
                </nav>
            </div>
        </>
    );
}
