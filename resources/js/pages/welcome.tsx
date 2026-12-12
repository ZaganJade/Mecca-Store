import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ArrowUpRight,
    ChevronDown,
    Scissors,
    Shirt,
    Sparkles,
} from 'lucide-react';
import CollectionHero from '@/components/landing/collection-hero';
import { Button } from '@/components/ui/button';
import { register } from '@/routes';
import { index as catalogIndex } from '@/routes/catalog';

const highlights = [
    {
        icon: Shirt,
        title: 'Bahan yang nyaman',
        body: 'Kain ringan dan adem, dipilih agar nyaman dipakai dari pagi sampai malam.',
    },
    {
        icon: Scissors,
        title: 'Jahitan rapi',
        body: 'Potongan dan finishing diperiksa supaya jatuhnya pas dan tahan dipakai berulang.',
    },
    {
        icon: Sparkles,
        title: 'Mudah dipadupadankan',
        body: 'Warna dan motif tenang yang cocok dipadukan untuk kerja, jalan, maupun acara.',
    },
];

const edits = [
    {
        title: 'Untuk sehari-hari',
        body: 'Dress dan blouse berbahan ringan untuk aktivitas harian.',
        image: 'detail',
        alt: 'Deretan busana hijau pada gantungan',
    },
    {
        title: 'Untuk melengkapi gaya',
        body: 'Aksesori kecil yang membuat padu padan terasa selesai.',
        image: 'accessory',
        alt: 'Ilustrasi padu padan pakaian, sepatu, dan tas',
    },
    {
        title: 'Untuk momen istimewa',
        body: 'Potongan elegan untuk acara yang kamu nantikan.',
        image: 'editorial',
        alt: 'Ilustrasi gaya dengan mantel marun',
    },
];

const steps = [
    {
        title: 'Temukan potongan favorit',
        body: 'Telusuri dress, blouse, dan outerwear yang paling sesuai dengan gayamu.',
    },
    {
        title: 'Kenali bahan dan ukuran',
        body: 'Baca deskripsi bahan serta panduan ukuran sebelum memilih, agar jatuhnya pas di badan.',
    },
    {
        title: 'Lengkapi padu padan',
        body: 'Padukan warna dan aksesori untuk tampilan yang nyaman dan terasa milikmu.',
    },
];

const faq = [
    {
        question: 'Bagaimana cara memilih ukuran yang tepat?',
        answer: 'Setiap produk punya panduan ukuran. Ukur lingkar dada, pinggang, dan panjang badan, lalu cocokkan dengan tabel sebelum memilih.',
    },
    {
        question: 'Bahan apa yang dipakai koleksi Mecca Store?',
        answer: 'Koleksi memakai kain ringan yang adem dan tidak mudah kusut, dipilih agar nyaman untuk aktivitas harian maupun acara.',
    },
    {
        question: 'Apakah warna produk sama dengan foto?',
        answer: 'Kami berusaha menampilkan warna seakurat mungkin. Perbedaan kecil bisa muncul karena cahaya dan layar perangkatmu.',
    },
    {
        question: 'Bagaimana merawat busana agar awet?',
        answer: 'Cuci dengan air dingin dan deterjen lembut, hindari pemutih, lalu jemur di tempat teduh agar warna tetap terjaga.',
    },
];

export default function Welcome() {
    const { auth } = usePage().props;
    const catalog = catalogIndex().url;

    return (
        <>
            <Head title="Beranda">
                <meta
                    name="description"
                    content="Jelajahi koleksi dress, blouse, dan outerwear Mecca Store dengan bahan pilihan, jahitan rapi, dan motif yang mudah dipadupadankan."
                />
            </Head>
            <CollectionHero />

            <section
                aria-label="Yang tersedia di Mecca Store"
                className="py-8 sm:py-10"
            >
                <div className="marquee-mask overflow-hidden">
                    <div className="marquee-track flex w-max">
                        {[0, 1].map((copy) => (
                            <ul
                                key={copy}
                                aria-hidden={copy === 1 ? true : undefined}
                                className={
                                    copy === 1
                                        ? 'marquee-copy flex shrink-0 items-center'
                                        : 'flex shrink-0 items-center'
                                }
                            >
                                {[
                                    'Bahan pilihan',
                                    'Jahitan rapi',
                                    'Nyaman dipakai',
                                    'Motif elegan',
                                    'Dress',
                                    'Blouse',
                                    'Outerwear',
                                    'Aksesoris',
                                ].map((label) => (
                                    <li
                                        key={`${copy}-${label}`}
                                        className="px-1"
                                    >
                                        <span className="flex items-center gap-4 px-5 py-2 text-foreground/40 sm:gap-6 sm:px-8">
                                            <span
                                                aria-hidden="true"
                                                className="size-2 shrink-0 rounded-full bg-primary/50"
                                            />
                                            <span className="text-[clamp(3rem,9vw,9rem)] leading-[0.92] font-normal tracking-[-0.045em] whitespace-nowrap">
                                                {label}
                                            </span>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        ))}
                    </div>
                </div>
            </section>

            <section
                aria-labelledby="tentang-mecca"
                className="mx-auto grid max-w-7xl gap-7 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[1.1fr_1fr] lg:items-center lg:gap-12"
            >
                <div className="space-y-5">
                    <p className="w-fit rounded-full bg-secondary px-4 py-2 text-sm font-normal text-secondary-foreground">
                        Tentang Mecca Store
                    </p>
                    <h2
                        id="tentang-mecca"
                        className="reveal text-3xl font-normal text-balance sm:text-5xl"
                    >
                        Dibuat nyaman, supaya kamu percaya diri sepanjang hari.
                    </h2>
                    <p className="max-w-xl text-base leading-relaxed text-pretty text-muted-foreground">
                        Setiap potongan dipilih agar mudah dipadupadankan: kain
                        yang adem, jahitan yang rapi, dan warna yang menenangkan
                        untuk aktivitas harian maupun acara istimewa.
                    </p>
                </div>
                <img
                    src="/images/landing/rack.webp"
                    width={1200}
                    height={801}
                    alt="Ilustrasi interior toko pakaian"
                    loading="lazy"
                    className="aspect-[3/2] w-full rounded-3xl object-cover outline-1 -outline-offset-1 outline-black/10 dark:outline-white/10"
                />
            </section>

            <section
                id="koleksi"
                aria-labelledby="judul-koleksi"
                className="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20"
            >
                <div className="flex flex-wrap items-end justify-between gap-5">
                    <div className="space-y-3">
                        <p className="w-fit rounded-full bg-secondary px-4 py-2 text-sm font-normal text-secondary-foreground">
                            Inspirasi koleksi
                        </p>
                        <h2
                            id="judul-koleksi"
                            className="reveal text-3xl font-normal text-balance sm:text-5xl"
                        >
                            Temukan gaya untuk rencanamu.
                        </h2>
                        <p className="text-pretty text-muted-foreground">
                            Pilih potongan dan bahan yang paling terasa kamu.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={catalog}>
                            Lihat semua koleksi{' '}
                            <ArrowUpRight aria-hidden="true" />
                        </Link>
                    </Button>
                </div>
                <div className="mt-8 grid gap-4 sm:grid-cols-3">
                    {edits.map((edit) => (
                        <article
                            key={edit.title}
                            className="overflow-hidden rounded-3xl border bg-card"
                        >
                            <img
                                src={`/images/landing/${edit.image}.webp`}
                                alt={edit.alt}
                                loading="lazy"
                                className="aspect-square w-full object-cover outline-1 -outline-offset-1 outline-black/10 dark:outline-white/10"
                            />
                            <div className="space-y-2 p-5">
                                <h3 className="text-lg font-normal text-balance">
                                    {edit.title}
                                </h3>
                                <p className="text-sm leading-relaxed text-pretty text-muted-foreground">
                                    {edit.body}
                                </p>
                            </div>
                        </article>
                    ))}
                </div>
            </section>

            <section
                id="cara-belanja"
                aria-labelledby="judul-langkah"
                className="bg-secondary px-4 py-14 text-secondary-foreground sm:px-6 sm:py-20"
            >
                <div className="mx-auto max-w-6xl">
                    <h2
                        id="judul-langkah"
                        className="reveal text-3xl font-normal text-balance sm:text-5xl"
                    >
                        Dari pilihan pertama sampai favorit baru.
                    </h2>
                    <ol className="mt-8 grid gap-4 md:grid-cols-3">
                        {steps.map((step, index) => (
                            <li
                                key={step.title}
                                className="rounded-3xl bg-card p-6 text-card-foreground"
                            >
                                <span className="grid size-10 place-items-center rounded-full bg-secondary font-normal text-secondary-foreground tabular-nums">
                                    {index + 1}
                                </span>
                                <h3 className="mt-4 text-lg font-normal text-balance">
                                    {step.title}
                                </h3>
                                <p className="mt-2 text-sm leading-relaxed text-pretty text-muted-foreground">
                                    {step.body}
                                </p>
                            </li>
                        ))}
                    </ol>
                </div>
            </section>

            <section
                aria-labelledby="judul-fitur"
                className="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20"
            >
                <h2
                    id="judul-fitur"
                    className="reveal text-3xl font-normal text-balance sm:text-5xl"
                >
                    Kenapa memilih Mecca Store.
                </h2>
                <div className="mt-8 grid gap-4 md:grid-cols-3">
                    {highlights.map(({ icon: Icon, title, body }) => (
                        <article
                            key={title}
                            className="rounded-3xl border bg-card p-6"
                        >
                            <Icon
                                aria-hidden="true"
                                className="size-6 text-primary"
                            />
                            <h3 className="mt-4 text-lg font-normal text-balance">
                                {title}
                            </h3>
                            <p className="mt-2 text-sm leading-relaxed text-pretty text-muted-foreground">
                                {body}
                            </p>
                        </article>
                    ))}
                </div>
            </section>

            <section
                id="tanya-jawab"
                aria-labelledby="judul-faq"
                className="mx-auto grid max-w-7xl gap-6 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[1fr_1.35fr]"
            >
                <div className="space-y-3">
                    <p className="w-fit rounded-full bg-secondary px-4 py-2 text-sm font-normal text-secondary-foreground">
                        Panduan
                    </p>
                    <h2
                        id="judul-faq"
                        className="reveal text-3xl font-normal text-balance sm:text-5xl"
                    >
                        Tanya jawab
                    </h2>
                </div>
                <div className="divide-y rounded-3xl border bg-card px-4 sm:px-6">
                    {faq.map(({ question, answer }) => (
                        <details key={question} className="group">
                            <summary className="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 rounded-md py-4 font-normal">
                                {question}
                                <ChevronDown
                                    aria-hidden="true"
                                    className="size-5 shrink-0 text-primary group-open:rotate-180 motion-safe:transition-transform motion-safe:duration-150"
                                />
                            </summary>
                            <p className="pb-5 text-sm leading-relaxed text-pretty text-muted-foreground">
                                {answer}
                            </p>
                        </details>
                    ))}
                </div>
            </section>

            <section
                aria-labelledby="judul-cta"
                className="mx-auto max-w-7xl px-3 pb-16 sm:px-6 sm:pb-24"
            >
                <div className="grid overflow-hidden rounded-3xl bg-maroon-deep text-white md:grid-cols-2">
                    <div className="flex flex-col items-start justify-center gap-4 p-6 sm:p-10">
                        <h2
                            id="judul-cta"
                            className="reveal text-3xl font-normal text-balance sm:text-5xl"
                        >
                            Temukan busana favoritmu hari ini.
                        </h2>
                        <p className="text-pretty text-white/85">
                            Jelajahi dress, blouse, dan outerwear dengan bahan
                            pilihan, jahitan rapi, dan warna yang mudah
                            dipadupadankan.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button
                                asChild
                                className="bg-white text-maroon-deep hover:bg-white/90"
                            >
                                <Link href={catalog}>
                                    Jelajahi koleksi{' '}
                                    <ArrowRight aria-hidden="true" />
                                </Link>
                            </Button>
                            {!auth.user && (
                                <Button
                                    asChild
                                    variant="outline"
                                    className="border-white/50 bg-transparent text-white hover:bg-white/10 hover:text-white dark:bg-transparent"
                                >
                                    <Link href={register()}>Buat akun</Link>
                                </Button>
                            )}
                        </div>
                    </div>
                    <img
                        src="/images/landing/hero.webp"
                        alt=""
                        loading="lazy"
                        className="aspect-[3/2] size-full object-cover"
                    />
                </div>
            </section>
        </>
    );
}
