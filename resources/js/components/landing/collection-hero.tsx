import { Link } from '@inertiajs/react';
import { ArrowRight, Search } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as catalogIndex } from '@/routes/catalog';

const scenes = [
    {
        label: 'Sehari-hari',
        image: 'hero',
        alt: 'Busana warna netral tersusun di rak',
    },
    {
        label: 'Momen istimewa',
        image: 'editorial',
        alt: 'Ilustrasi gaya dengan mantel marun',
    },
] as const;

export default function CollectionHero() {
    const [scene, setScene] = useState<(typeof scenes)[number]>(scenes[0]);

    return (
        <section
            aria-labelledby="judul-beranda"
            className="mx-auto max-w-7xl px-3 sm:px-6"
        >
            <div className="grid overflow-hidden rounded-3xl bg-maroon-deep text-white lg:grid-cols-[1fr_1.12fr]">
                <div className="landing-intro flex flex-col justify-center gap-6 p-6 sm:p-10 lg:p-12">
                    <p className="flex w-fit items-center gap-2 rounded-full border border-white/25 px-4 py-2 text-sm">
                        <span
                            aria-hidden="true"
                            className="size-1.5 rounded-full bg-blush"
                        />
                        Koleksi Mecca Store
                    </p>
                    <h1
                        id="judul-beranda"
                        className="max-w-lg text-4xl leading-[1.08] font-bold text-balance sm:text-5xl xl:text-6xl"
                    >
                        Anggun di setiap momen, nyaman sepanjang hari.
                    </h1>
                    <p className="max-w-md text-base leading-relaxed text-pretty text-white/85 sm:text-lg">
                        Dress, blouse, dan outerwear dengan bahan pilihan,
                        jahitan rapi, serta motif yang mudah dipadupadankan.
                    </p>
                    <Button
                        asChild
                        className="w-fit bg-white text-maroon-deep hover:bg-white/90"
                    >
                        <Link href={catalogIndex().url}>
                            Jelajahi koleksi <ArrowRight aria-hidden="true" />
                        </Link>
                    </Button>
                    <form
                        action={catalogIndex().url}
                        role="search"
                        aria-label="Cari di katalog"
                        className="flex max-w-md items-center gap-1 rounded-full border border-white/25 p-1"
                    >
                        <label className="sr-only" htmlFor="cari-koleksi">
                            Cari produk
                        </label>
                        <Input
                            id="cari-koleksi"
                            type="search"
                            name="q"
                            placeholder="Cari dress, blouse, outerwear..."
                            className="min-h-11 min-w-0 rounded-full border-0 bg-transparent pl-4 text-base text-white placeholder:text-white/75 dark:bg-transparent"
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            size="icon"
                            className="size-11 shrink-0 bg-white text-maroon-deep hover:bg-white/90 dark:bg-white"
                            aria-label="Cari"
                        >
                            <Search aria-hidden="true" />
                        </Button>
                    </form>
                </div>
                <figure className="relative isolate min-h-72 overflow-hidden bg-secondary sm:min-h-96 lg:min-h-[34rem]">
                    <img
                        key={scene.image}
                        src={`/images/landing/${scene.image}.webp`}
                        alt={scene.alt}
                        fetchPriority={scene.image === 'hero' ? 'high' : 'auto'}
                        className="landing-scene absolute inset-0 size-full object-cover"
                    />
                    <figcaption className="absolute inset-x-0 bottom-0 flex flex-wrap items-end justify-between gap-2 p-3 sm:p-5">
                        <div
                            role="group"
                            aria-label="Suasana koleksi"
                            className="inline-flex flex-wrap gap-1 rounded-full border bg-background p-1 text-foreground shadow-sm"
                        >
                            {scenes.map((option) => (
                                <Button
                                    key={option.image}
                                    variant={
                                        scene === option ? 'default' : 'ghost'
                                    }
                                    type="button"
                                    aria-pressed={scene === option}
                                    onClick={() => setScene(option)}
                                    className="min-h-11 rounded-full px-3"
                                >
                                    {option.label}
                                </Button>
                            ))}
                        </div>
                        <span className="rounded-full bg-background px-3 py-1.5 text-xs text-foreground">
                            Foto ilustrasi
                        </span>
                    </figcaption>
                </figure>
            </div>
        </section>
    );
}
