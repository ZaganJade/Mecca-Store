import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, PackageCheck, RotateCcw, Wallet } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { register } from '@/routes';
import { index as catalogIndex } from '@/routes/catalog';

const highlights = [
    {
        icon: Wallet,
        title: 'Bayar online atau COD',
        body: 'Pilih cara bayar yang paling nyaman saat checkout.',
    },
    {
        icon: PackageCheck,
        title: 'Lacak pesanan',
        body: 'Pantau status pesanan dan pengiriman dari akunmu.',
    },
    {
        icon: RotateCcw,
        title: 'Retur dengan bukti',
        body: 'Ajukan retur lengkap dengan foto langsung dari pesanan.',
    },
];

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Beranda" />

            <section className="relative overflow-hidden rounded-[2rem] border bg-card shadow-card">
                <div className="grid items-center gap-10 p-6 sm:p-10 md:grid-cols-[1.15fr_1fr] md:p-14">
                    <div className="stagger relative z-10 space-y-6">
                        <p className="inline-flex items-center gap-2 rounded-full bg-secondary px-3 py-1 text-xs font-semibold tracking-[0.14em] text-secondary-foreground uppercase">
                            <span className="size-1.5 rounded-full bg-primary" />
                            Koleksi Danis Boutique
                        </p>
                        <h1 className="text-5xl leading-[1.02] font-normal sm:text-6xl">
                            Anggun di setiap{' '}
                            <em className="text-gradient-maroon">momen</em>.
                        </h1>
                        <p className="max-w-md text-base text-muted-foreground sm:text-lg">
                            Temukan busana pilihan dengan harga jelas, stok
                            terkini, dan pesanan yang mudah dipantau.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button asChild size="lg">
                                <Link href={catalogIndex().url}>
                                    Jelajahi katalog
                                    <ArrowRight />
                                </Link>
                            </Button>
                            {auth.user ? (
                                <Button asChild size="lg" variant="outline">
                                    <Link href="/orders">Pesanan saya</Link>
                                </Button>
                            ) : (
                                <Button asChild size="lg" variant="outline">
                                    <Link href={register()}>Buat akun</Link>
                                </Button>
                            )}
                        </div>
                    </div>

                    {/* Lengkung khas butik: panel berbentuk gapura dengan gradien maroon. */}
                    <div
                        aria-hidden
                        className="relative mx-auto aspect-[4/5] w-full max-w-sm animate-fade"
                    >
                        <div className="absolute inset-0 rounded-tl-[50%_40%] rounded-tr-[50%_40%] rounded-b-[2rem] bg-[linear-gradient(160deg,var(--color-maroon)_0%,oklch(0.5_0.14_14)_45%,var(--color-blush)_100%)] shadow-lift" />
                        <div className="absolute inset-4 rounded-tl-[50%_40%] rounded-tr-[50%_40%] rounded-b-[1.6rem] border border-white/30" />
                        <div className="absolute -top-6 -right-4 size-28 animate-float rounded-full bg-[radial-gradient(circle,var(--color-champagne),transparent_70%)] opacity-80" />
                        <p className="absolute inset-x-0 bottom-10 text-center font-display text-3xl text-white/95 italic">
                            Danis Boutique
                        </p>
                    </div>
                </div>
            </section>

            <section className="mt-10 grid gap-4 sm:grid-cols-3">
                {highlights.map((item) => (
                    <article
                        key={item.title}
                        className="reveal lift rounded-3xl border bg-card p-6 shadow-card"
                    >
                        <span className="grid size-11 place-items-center rounded-2xl bg-secondary text-primary">
                            <item.icon className="size-5" />
                        </span>
                        <h2 className="mt-5 text-base font-semibold">
                            {item.title}
                        </h2>
                        <p className="mt-1.5 text-sm text-muted-foreground">
                            {item.body}
                        </p>
                    </article>
                ))}
            </section>

            <section className="reveal mt-10 flex flex-col items-start justify-between gap-6 rounded-[2rem] bg-primary p-8 text-primary-foreground shadow-glow sm:flex-row sm:items-center sm:p-10">
                <div className="space-y-2">
                    <h2 className="font-display text-3xl font-normal">
                        Siap memilih koleksi favoritmu?
                    </h2>
                    <p className="text-sm text-white/75">
                        Semua produk lengkap dengan varian, harga, dan
                        ketersediaan stok.
                    </p>
                </div>
                <Button
                    asChild
                    size="lg"
                    className="bg-white text-primary hover:bg-white/90"
                >
                    <Link href={catalogIndex().url}>
                        Lihat katalog
                        <ArrowRight />
                    </Link>
                </Button>
            </section>
        </>
    );
}
