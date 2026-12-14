import { Head, router } from '@inertiajs/react';
import { ImageOff, Minus, Plus } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import StorefrontLayout from '@/layouts/storefront-layout';
import { cn } from '@/lib/utils';
import type {
    StorefrontMedia,
    StorefrontProduct,
    StorefrontVariant,
} from '@/types/storefront-catalog';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

export default function ProductDetail({
    product,
    media,
    variants,
    default_variant_id,
}: {
    product: StorefrontProduct;
    media: StorefrontMedia[];
    variants: StorefrontVariant[];
    default_variant_id: number | null;
}) {
    const [selectedId, setSelectedId] = useState(default_variant_id);
    const [activeMedia, setActiveMedia] = useState(0);
    const [adding, setAdding] = useState(false);
    const [cartError, setCartError] = useState<string | null>(null);
    const [quantity, setQuantity] = useState(1);

    const sizes = [...new Set(variants.map((variant) => variant.size))];
    const colors = [...new Set(variants.map((variant) => variant.color))];

    // Memakai baris SKU dari server untuk harga, berat, dan stok.
    const selected =
        variants.find((variant) => variant.id === selectedId) ??
        variants.find((variant) => variant.id === default_variant_id) ??
        null;
    // Batas tampilan saja; server tetap membatasi qty ke stok tersedia (AC-3.2).
    const maxQuantity = selected?.available ?? 99;

    function selectVariant(id: number) {
        setSelectedId(id);
        setQuantity(1);
    }

    function changeQuantity(next: number) {
        setQuantity(Math.min(maxQuantity, Math.max(1, Math.trunc(next) || 1)));
    }

    function variantForOption(kind: 'size' | 'color', value: string | null) {
        if (selected?.[kind] === value) {
            return selected;
        }

        const other = kind === 'size' ? 'color' : 'size';
        const matches = variants.filter((variant) => variant[kind] === value);

        return (
            matches.find((variant) => variant[other] === selected?.[other]) ??
            matches.find((variant) => !variant.sold_out) ??
            matches[0]
        );
    }

    const image = media[activeMedia];

    function addToCart() {
        if (!selected) {
            return;
        }

        setCartError(null);
        router.post(
            '/cart/items',
            { product_variant_id: selected.id, quantity },
            {
                preserveScroll: true,
                onStart: () => setAdding(true),
                onFinish: () => setAdding(false),
                onError: (errors) =>
                    setCartError(
                        errors.product_variant_id ??
                            errors.quantity ??
                            'Gagal menambahkan ke keranjang.',
                    ),
            },
        );
    }

    return (
        <>
            <Head title={product.name} />

            <div className="grid gap-6 md:grid-cols-2">
                <section aria-label="Foto produk" className="space-y-3">
                    <div className="aspect-[4/5] overflow-hidden rounded-3xl bg-muted shadow-card">
                        {image ? (
                            <img
                                key={image.url}
                                src={image.url}
                                alt={image.alt}
                                className="size-full animate-fade object-cover"
                            />
                        ) : (
                            <div className="flex size-full items-center justify-center text-muted-foreground">
                                <ImageOff className="size-10" aria-hidden />
                                <span className="sr-only">Belum ada foto</span>
                            </div>
                        )}
                    </div>
                    {media.length > 1 && (
                        <div className="flex gap-2 overflow-x-auto">
                            {media.map((item, index) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => setActiveMedia(index)}
                                    aria-label={`Lihat foto ${index + 1}`}
                                    aria-pressed={index === activeMedia}
                                    className={cn(
                                        'size-16 shrink-0 overflow-hidden rounded-xl border-2 transition-all duration-300 ease-(--ease-out-expo) hover:-translate-y-0.5',
                                        index === activeMedia
                                            ? 'border-primary'
                                            : 'border-transparent',
                                    )}
                                >
                                    <img
                                        src={item.url}
                                        alt=""
                                        className="size-full object-cover"
                                    />
                                </button>
                            ))}
                        </div>
                    )}
                </section>

                <section className="space-y-5">
                    <div className="space-y-3">
                        {product.category && (
                            <p className="w-fit rounded-full bg-secondary px-3 py-1 text-xs font-medium text-secondary-foreground">
                                {product.category}
                            </p>
                        )}
                        <h1 className="text-3xl font-semibold text-balance">
                            {product.name}
                        </h1>
                        {selected && (
                            <p className="text-2xl font-semibold text-primary">
                                {rupiah.format(selected.price)}
                            </p>
                        )}
                        {selected?.agent_price !== undefined && (
                            <p className="text-sm">
                                Harga agen:{' '}
                                <strong>
                                    {rupiah.format(selected.agent_price)}
                                </strong>
                            </p>
                        )}
                    </div>

                    {sizes.some((value) => value !== null) && (
                        <fieldset className="space-y-2">
                            <legend className="text-sm font-medium">
                                Ukuran
                            </legend>
                            <div className="flex flex-wrap gap-2">
                                {sizes.map((value) => {
                                    const option = variantForOption(
                                        'size',
                                        value,
                                    );

                                    return (
                                        <button
                                            key={JSON.stringify(value)}
                                            type="button"
                                            onClick={() =>
                                                selectVariant(option.id)
                                            }
                                            aria-pressed={
                                                selected?.size === value
                                            }
                                            className={cn(
                                                'min-w-12 rounded-full border bg-card px-4 py-2 text-sm font-medium transition-all duration-300 ease-(--ease-out-expo) hover:border-foreground/40 active:scale-95',
                                                selected?.size === value &&
                                                    'border-primary bg-primary text-primary-foreground shadow-glow',
                                                option.sold_out &&
                                                    'line-through',
                                            )}
                                        >
                                            {value ?? 'Tanpa ukuran'}
                                        </button>
                                    );
                                })}
                            </div>
                        </fieldset>
                    )}

                    {colors.some((value) => value !== null) && (
                        <fieldset className="space-y-2">
                            <legend className="text-sm font-medium">
                                Warna
                                {selected?.color && (
                                    <span className="text-muted-foreground">
                                        {' '}
                                        · {selected.color}
                                    </span>
                                )}
                            </legend>
                            <div className="flex flex-wrap gap-2">
                                {colors.map((value) => {
                                    const option = variantForOption(
                                        'color',
                                        value,
                                    );

                                    return (
                                        <button
                                            key={JSON.stringify(value)}
                                            type="button"
                                            onClick={() =>
                                                selectVariant(option.id)
                                            }
                                            aria-pressed={
                                                selected?.color === value
                                            }
                                            className={cn(
                                                'rounded-full border bg-card px-4 py-2 text-sm font-medium transition-all duration-300 ease-(--ease-out-expo) hover:border-foreground/40 active:scale-95',
                                                selected?.color === value &&
                                                    'border-primary bg-primary text-primary-foreground shadow-glow',
                                                option.sold_out &&
                                                    'line-through',
                                            )}
                                        >
                                            {value ?? 'Tanpa warna'}
                                        </button>
                                    );
                                })}
                            </div>
                        </fieldset>
                    )}

                    <div
                        className="space-y-1 text-sm"
                        aria-live="polite"
                        data-testid="variant-summary"
                    >
                        {selected === null ? (
                            <p className="text-muted-foreground">
                                Kombinasi ini tidak tersedia.
                            </p>
                        ) : selected.sold_out ? (
                            <p className="font-medium text-destructive">
                                Sold out untuk {selected.sku}.
                            </p>
                        ) : (
                            <p>
                                {selected.available === null
                                    ? `Stok ${selected.stock_status === 'low' ? 'menipis' : 'tersedia'}`
                                    : `Stok tersisa ${selected.available}`}{' '}
                                untuk{' '}
                                {[selected.color, selected.size]
                                    .filter(Boolean)
                                    .join(' · ') || selected.sku}
                                .
                            </p>
                        )}
                        {selected && (
                            <p className="text-muted-foreground">
                                SKU {selected.sku} · Berat{' '}
                                {selected.weight_gram} gram
                            </p>
                        )}
                    </div>

                    {selected && !selected.sold_out && (
                        <div className="flex items-center gap-3">
                            <span
                                id="quantity-label"
                                className="text-sm font-medium"
                            >
                                Jumlah
                            </span>
                            <div
                                role="group"
                                aria-labelledby="quantity-label"
                                className="flex items-center rounded-full border"
                            >
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Kurangi jumlah"
                                    disabled={quantity <= 1 || adding}
                                    onClick={() => changeQuantity(quantity - 1)}
                                >
                                    <Minus aria-hidden />
                                </Button>
                                <input
                                    type="number"
                                    inputMode="numeric"
                                    min={1}
                                    max={maxQuantity}
                                    value={quantity}
                                    aria-label="Jumlah pembelian"
                                    onChange={(event) =>
                                        changeQuantity(
                                            Number(event.target.value),
                                        )
                                    }
                                    className="w-12 [appearance:textfield] bg-transparent text-center text-sm focus:outline-none [&::-webkit-inner-spin-button]:appearance-none"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Tambah jumlah"
                                    disabled={quantity >= maxQuantity || adding}
                                    onClick={() => changeQuantity(quantity + 1)}
                                >
                                    <Plus aria-hidden />
                                </Button>
                            </div>
                        </div>
                    )}

                    {/* Server tetap menolak SKU habis/nonaktif (AC-3.1) dan membatasi qty ke stok. */}
                    <Button
                        className="w-full"
                        size="lg"
                        disabled={
                            selected === null || selected.sold_out || adding
                        }
                        onClick={addToCart}
                    >
                        {adding && <Spinner />}
                        {selected?.sold_out || product.sold_out
                            ? 'Sold out'
                            : 'Tambah ke Cart'}
                    </Button>
                    {cartError && (
                        <p role="alert" className="text-sm text-destructive">
                            {cartError}
                        </p>
                    )}

                    {product.description && (
                        <div className="space-y-2 border-t pt-4">
                            <h2 className="text-sm font-semibold">
                                Detail & bahan
                            </h2>
                            <p className="text-sm whitespace-pre-line text-muted-foreground">
                                {product.description}
                            </p>
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ProductDetail.layout = (page: ReactNode) => (
    <StorefrontLayout>{page}</StorefrontLayout>
);
