import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ArrowUpRight,
    ChevronDown,
    PackageCheck,
    RotateCcw,
    Wallet,
} from 'lucide-react';
import CollectionHero from '@/components/landing/collection-hero';
import { Button } from '@/components/ui/button';
import { register } from '@/routes';
import { index as catalogIndex } from '@/routes/catalog';

const highlights = [
    {
        icon: Wallet,
        title: 'Online atau COD',
        body: 'Pilih bayar online atau bayar saat paket tiba jika pesanan memenuhi syarat COD.',
    },
    {
        icon: PackageCheck,
        title: 'Status mudah dipantau',
        body: 'Buka detail pesanan untuk melihat status pengiriman dan riwayatnya.',
    },
    {
        icon: RotateCcw,
        title: 'Retur dengan bukti foto',
        body: 'Ajukan retur dari detail pesanan, lalu pantau hasil peninjauannya dari akun.',
    },
];

const edits = [
    {
        title: 'Untuk sehari-hari',
        body: 'Temukan pilihan untuk aktivitas harian.',
        image: 'detail',
        alt: 'Deretan busana hijau pada gantungan',
    },
    {
        title: 'Untuk melengkapi gaya',
        body: 'Cari pelengkap untuk padu padanmu.',
        image: 'accessory',
        alt: 'Ilustrasi padu padan pakaian, sepatu, dan tas',
    },
    {
        title: 'Untuk momen istimewa',
        body: 'Jelajahi pilihan untuk acara yang kamu nantikan.',
        image: 'editorial',
        alt: 'Ilustrasi gaya dengan mantel marun',
    },
];

const steps = [
    {
        title: 'Pilih busana',
        body: 'Cek warna, ukuran, harga, dan ketersediaan sebelum menambahkannya ke keranjang.',
    },
    {
        title: 'Periksa ringkasan',
        body: 'Lengkapi alamat, pilih pengiriman dan metode bayar, lalu cek total sebelum membuat pesanan.',
    },
    {
        title: 'Pantau paket',
        body: 'Gunakan halaman pesanan untuk melihat status dan membuka invoice.',
    },
];

const faq = [
    {
        question: 'Bisakah saya melihat katalog tanpa akun?',
        answer: 'Bisa. Katalog dan detail produk terbuka untuk semua pengunjung. Masuk untuk melihat riwayat pesanan di akunmu.',
    },
    {
        question: 'Kapan saya bisa bayar dengan COD?',
        answer: 'Opsi COD tersedia bila alamat, nilai pesanan, produk, dan riwayat pengiriman memenuhi aturan toko. Cek ketersediaannya saat checkout.',
    },
    {
        question: 'Bagaimana kalau harga atau stok berubah?',
        answer: 'Ringkasan diperiksa ulang sebelum pesanan dibuat. Periksa harga, stok, ongkir, dan promo yang tampil sebelum mengonfirmasi pesanan.',
    },
    {
        question: 'Bagaimana cara mengajukan retur?',
        answer: 'Buka detail pesanan yang sudah terkirim. Jika masih memenuhi syarat, pilih Ajukan retur dan lampirkan foto bukti.',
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
                    content="Jelajahi koleksi Mecca Store, cek varian dan stok, lalu pantau pesananmu dari satu tempat."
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
                                    'Harga jelas',
                                    'Stok terkini',
                                    'Online atau COD',
                                    'Lacak pesanan',
                                    'Retur dengan bukti',
                                    'Sehari-hari',
                                    'Momen istimewa',
                                    'Aksesori',
                                ].map((label) => (
                                    <li
                                        key={`${copy}-${label}`}
                                        className="px-2"
                                    >
                                        <span className="flex items-center gap-3 px-6 py-2 text-foreground/40 sm:px-9">
                                            <span
                                                aria-hidden="true"
                                                className="size-1.5 rounded-full bg-primary/50"
                                            />
                                            <span className="text-2xl font-semibold tracking-tight whitespace-nowrap">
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
                    <p className="w-fit rounded-full bg-secondary px-4 py-2 text-sm font-medium text-secondary-foreground">
                        Tentang Mecca Store
                    </p>
                    <h2
                        id="tentang-mecca"
                        className="reveal text-3xl font-semibold text-balance sm:text-5xl"
                    >
                        Lihat detail busananya sebelum menentukan pilihan.
                    </h2>
                    <p className="max-w-xl text-base leading-relaxed text-pretty text-muted-foreground">
                        Mulai dari katalog, kamu bisa membandingkan ukuran,
                        warna, harga, dan stok. Saat siap checkout, lihat ongkir
                        dan total dalam satu ringkasan.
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
                        <p className="w-fit rounded-full bg-secondary px-4 py-2 text-sm font-medium text-secondary-foreground">
                            Inspirasi koleksi
                        </p>
                        <h2
                            id="judul-koleksi"
                            className="reveal text-3xl font-semibold text-balance sm:text-5xl"
                        >
                            Temukan gaya untuk rencanamu.
                        </h2>
                        <p className="text-pretty text-muted-foreground">
                            Foto ilustrasi. Lihat katalog untuk produk dan stok
                            terkini.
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
                                <h3 className="text-lg font-semibold text-balance">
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
                        className="reveal text-3xl font-semibold text-balance sm:text-5xl"
                    >
                        Dari katalog sampai paket tiba.
                    </h2>
                    <ol className="mt-8 grid gap-4 md:grid-cols-3">
                        {steps.map((step, index) => (
                            <li
                                key={step.title}
                                className="rounded-3xl bg-card p-6 text-card-foreground"
                            >
                                <span className="grid size-10 place-items-center rounded-full bg-secondary font-semibold text-secondary-foreground tabular-nums">
                                    {index + 1}
                                </span>
                                <h3 className="mt-4 text-lg font-semibold text-balance">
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
                    className="reveal text-3xl font-semibold text-balance sm:text-5xl"
                >
                    Yang bisa kamu lakukan di Mecca Store.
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
                            <h3 className="mt-4 text-lg font-semibold text-balance">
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
                    <p className="w-fit rounded-full bg-secondary px-4 py-2 text-sm font-medium text-secondary-foreground">
                        Bantuan
                    </p>
                    <h2
                        id="judul-faq"
                        className="reveal text-3xl font-semibold text-balance sm:text-5xl"
                    >
                        Tanya jawab
                    </h2>
                </div>
                <div className="divide-y rounded-3xl border bg-card px-4 sm:px-6">
                    {faq.map(({ question, answer }) => (
                        <details key={question} className="group">
                            <summary className="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 rounded-md py-4 font-medium">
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
                            className="reveal text-3xl font-semibold text-balance sm:text-5xl"
                        >
                            Siap memilih favoritmu?
                        </h2>
                        <p className="text-pretty text-white/85">
                            Bandingkan varian dan cek ketersediaan langsung di
                            katalog.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button
                                asChild
                                className="bg-white text-maroon-deep hover:bg-white/90"
                            >
                                <Link href={catalog}>
                                    Buka katalog{' '}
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
