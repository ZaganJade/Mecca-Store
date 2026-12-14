import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    BadgePercent,
    CheckCircle2,
    Minus,
    Plus,
    ShoppingCart,
    Trash2,
    TriangleAlert,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useMemo, useState } from 'react';
import AlertError from '@/components/alert-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import type { CartLine, CartPageProps } from '@/types/checkout';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function formatRupiah(value: number): string {
    return rupiah.format(value);
}

function CartLineRow({
    line,
    maxQty,
    processing,
    onChangeQuantity,
    onRemove,
}: {
    line: CartLine;
    maxQty: number;
    processing: boolean;
    onChangeQuantity: (line: CartLine, quantity: number) => void;
    onRemove: (line: CartLine) => void;
}) {
    const [quantity, setQuantity] = useState(line.qty);
    const quantityLimit = Math.min(maxQty, line.stock_available ?? maxQty);
    const canEdit =
        line.available && line.in_stock && quantityLimit >= 1 && !processing;

    // Server adalah sumber kebenaran qty setelah revalidasi stok (AD-10).
    useEffect(() => {
        setQuantity(line.qty);
    }, [line.qty]);

    const commit = (next: number) => {
        if (!canEdit) {
            return;
        }

        const requested = Math.min(maxQty, Math.max(1, Math.trunc(next) || 1));
        setQuantity(Math.min(requested, quantityLimit));

        if (requested !== line.qty) {
            onChangeQuantity(line, requested);
        }
    };

    const submitQuantity = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        commit(quantity);
    };

    return (
        <li
            aria-busy={processing}
            className={cn(
                'lift rounded-3xl border bg-card p-4 shadow-card transition-opacity sm:p-5',
                processing && 'opacity-70',
            )}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0 space-y-1">
                    <h2 className="text-sm font-semibold break-words">
                        {line.name}
                    </h2>
                    {line.variant_label && (
                        <p className="text-xs text-muted-foreground">
                            {line.variant_label}
                        </p>
                    )}
                    <p className="text-xs text-muted-foreground">
                        SKU {line.sku}
                    </p>
                    {!line.available ? (
                        <p className="text-xs font-medium text-destructive">
                            Produk sudah tidak tersedia
                        </p>
                    ) : !line.in_stock ? (
                        <p className="text-xs font-medium text-destructive">
                            Stok habis
                        </p>
                    ) : line.over_stock ? (
                        <p className="text-xs font-medium text-destructive">
                            {line.stock_available === null
                                ? 'Jumlah melebihi stok tersedia'
                                : `Jumlah melebihi stok tersisa ${line.stock_available}`}
                        </p>
                    ) : line.stock_available === null ? (
                        <p className="text-xs text-muted-foreground">
                            {line.stock_status === 'low'
                                ? 'Stok menipis'
                                : 'Stok tersedia'}
                        </p>
                    ) : (
                        <p className="text-xs text-muted-foreground">
                            Sisa stok {line.stock_available}
                        </p>
                    )}
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={`Hapus ${line.name}`}
                    disabled={processing}
                    onClick={() => onRemove(line)}
                    className="shrink-0 text-muted-foreground hover:text-destructive"
                >
                    <Trash2 className="size-4" aria-hidden />
                </Button>
            </div>

            <div className="mt-3 flex flex-wrap items-end justify-between gap-3">
                <form
                    onSubmit={submitQuantity}
                    className="flex items-center gap-1.5"
                >
                    <fieldset
                        className="flex items-center gap-1 rounded-full border bg-muted/60 p-1"
                        disabled={!canEdit}
                    >
                        <legend className="sr-only">Jumlah {line.name}</legend>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-8 rounded-full hover:bg-card hover:shadow-xs"
                            aria-label={`Kurangi jumlah ${line.name}`}
                            disabled={!canEdit || quantity <= 1}
                            onClick={() => commit(quantity - 1)}
                        >
                            <Minus className="size-4" aria-hidden />
                        </Button>
                        <label htmlFor={`qty-${line.id}`} className="sr-only">
                            Jumlah {line.name}
                        </label>
                        <Input
                            id={`qty-${line.id}`}
                            name="quantity"
                            type="number"
                            inputMode="numeric"
                            min={1}
                            max={maxQty}
                            value={quantity}
                            onChange={(event) =>
                                setQuantity(Number(event.target.value) || 1)
                            }
                            disabled={!canEdit}
                            className="h-8 w-12 border-0 bg-transparent px-1 text-center font-semibold shadow-none"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-8 rounded-full hover:bg-card hover:shadow-xs"
                            aria-label={`Tambah jumlah ${line.name}`}
                            disabled={!canEdit || quantity >= quantityLimit}
                            onClick={() => commit(quantity + 1)}
                        >
                            <Plus className="size-4" aria-hidden />
                        </Button>
                    </fieldset>
                    {quantity !== line.qty && (
                        <Button type="submit" size="sm" disabled={!canEdit}>
                            {processing ? (
                                <Spinner className="size-4" />
                            ) : (
                                'Perbarui'
                            )}
                        </Button>
                    )}
                </form>

                <div className="text-right">
                    {line.agent_price ? (
                        <p className="text-xs text-muted-foreground">
                            <span className="mr-1 rounded-full bg-primary/10 px-1.5 py-0.5 font-medium text-primary">
                                Harga agen
                            </span>
                            <span className="line-through">
                                {formatRupiah(line.retail_unit_price)}
                            </span>{' '}
                            <span className="font-medium text-foreground">
                                {formatRupiah(line.current_unit_price)}
                            </span>{' '}
                            / item
                        </p>
                    ) : line.price_changed ? (
                        <p className="text-xs text-muted-foreground">
                            <span className="line-through">
                                {formatRupiah(line.unit_price)}
                            </span>{' '}
                            <span className="font-medium text-foreground">
                                {formatRupiah(line.current_unit_price)}
                            </span>{' '}
                            / item
                        </p>
                    ) : (
                        <p className="text-xs text-muted-foreground">
                            {formatRupiah(line.current_unit_price)} / item
                        </p>
                    )}
                    <p className="text-sm font-semibold">
                        {formatRupiah(line.subtotal)}
                    </p>
                </div>
            </div>
        </li>
    );
}

export default function CartIndex({ cart, max_qty }: CartPageProps) {
    const page = usePage();
    const errors = page.props.errors as Record<string, string> | undefined;
    const flash = page.props.flash as { status?: string | null } | undefined;
    const errorMessages = useMemo(() => Object.values(errors ?? {}), [errors]);

    const [processingId, setProcessingId] = useState<number | null>(null);

    const changeQuantity = (line: CartLine, quantity: number) => {
        setProcessingId(line.id);

        router.patch(
            `/cart/items/${line.id}`,
            { quantity },
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => setProcessingId(null),
            },
        );
    };

    const removeLine = (line: CartLine) => {
        setProcessingId(line.id);

        router.delete(`/cart/items/${line.id}`, {
            preserveScroll: true,
            onFinish: () => setProcessingId(null),
        });
    };

    return (
        <>
            <Head title="Keranjang" />

            <div className="mx-auto max-w-2xl space-y-4">
                <header className="space-y-1">
                    <h1 className="text-3xl font-medium">Keranjang</h1>
                    <p className="text-sm text-muted-foreground">
                        {cart.item_count > 0
                            ? `${cart.item_count} item siap dipesan.`
                            : 'Belum ada item di keranjang.'}
                    </p>
                </header>

                {errorMessages.length > 0 && (
                    <AlertError
                        title="Periksa keranjang"
                        errors={errorMessages}
                    />
                )}

                {flash?.status && (
                    <Alert aria-live="polite">
                        <CheckCircle2 aria-hidden />
                        <AlertTitle>Keranjang diperbarui</AlertTitle>
                        <AlertDescription>{flash.status}</AlertDescription>
                    </Alert>
                )}

                {cart.adjustments.length > 0 && (
                    <Alert>
                        <TriangleAlert aria-hidden />
                        <AlertTitle>Jumlah disesuaikan dengan stok</AlertTitle>
                        <AlertDescription>
                            <ul className="list-inside list-disc">
                                {cart.adjustments.map((adjustment) => (
                                    <li key={adjustment.line_id}>
                                        {adjustment.name}:{' '}
                                        {adjustment.previous_qty} menjadi{' '}
                                        {adjustment.new_qty} item.
                                    </li>
                                ))}
                            </ul>
                        </AlertDescription>
                    </Alert>
                )}

                {cart.has_price_changes && (
                    <Alert>
                        <BadgePercent aria-hidden />
                        <AlertTitle>Harga produk berubah</AlertTitle>
                        <AlertDescription>
                            Subtotal memakai harga terbaru dari server. Harga
                            final dikunci saat checkout.
                        </AlertDescription>
                    </Alert>
                )}

                {cart.has_unavailable_items && (
                    <Alert variant="destructive">
                        <TriangleAlert aria-hidden />
                        <AlertTitle>Sebagian produk tidak tersedia</AlertTitle>
                        <AlertDescription>
                            Hapus produk yang ditandai sebelum melanjutkan
                            belanja.
                        </AlertDescription>
                    </Alert>
                )}

                {cart.has_stock_issues && (
                    <Alert variant="destructive">
                        <TriangleAlert aria-hidden />
                        <AlertTitle>Stok produk tidak mencukupi</AlertTitle>
                        <AlertDescription>
                            Turunkan jumlah atau hapus produk yang stoknya
                            habis. Stok baru dikurangi saat checkout.
                        </AlertDescription>
                    </Alert>
                )}

                {cart.agent && (
                    <Alert
                        variant={
                            cart.agent.violations.length > 0
                                ? 'destructive'
                                : 'default'
                        }
                    >
                        <BadgePercent aria-hidden />
                        <AlertTitle>
                            Harga agen level {cart.agent.level_label}
                        </AlertTitle>
                        <AlertDescription>
                            {cart.agent.violations.length > 0
                                ? cart.agent.violations.join(' ')
                                : `Minimum order ${cart.agent.min_order_qty} pcs per order terpenuhi (${cart.agent.total_qty} pcs). Voucher retail tidak berlaku untuk harga agen.`}
                        </AlertDescription>
                    </Alert>
                )}

                {cart.promotion && (
                    <Alert>
                        <BadgePercent aria-hidden />
                        <AlertTitle>{cart.promotion.label}</AlertTitle>
                        {cart.promotion.description && (
                            <AlertDescription>
                                {cart.promotion.description}
                            </AlertDescription>
                        )}
                    </Alert>
                )}

                {cart.lines.length === 0 ? (
                    <div className="rounded-2xl border border-dashed bg-card p-8 text-center">
                        <div className="mx-auto flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <ShoppingCart className="size-6" aria-hidden />
                        </div>
                        <h2 className="mt-3 text-lg font-semibold">
                            Keranjang masih kosong
                        </h2>
                        <p className="mx-auto mt-1 max-w-sm text-sm text-muted-foreground">
                            Pilih dress, blouse, outerwear, atau aksesoris
                            favoritmu dari katalog. Item yang kamu tambahkan
                            akan tersimpan di sesi ini.
                        </p>
                        <Button asChild className="mt-4">
                            <Link href="/catalog">Mulai belanja</Link>
                        </Button>
                    </div>
                ) : (
                    <section aria-label="Daftar item keranjang">
                        <ul className="stagger space-y-3">
                            {cart.lines.map((line) => (
                                <CartLineRow
                                    key={line.id}
                                    line={line}
                                    maxQty={max_qty}
                                    processing={processingId === line.id}
                                    onChangeQuantity={changeQuantity}
                                    onRemove={removeLine}
                                />
                            ))}
                        </ul>
                    </section>
                )}

                {cart.lines.length > 0 && (
                    <section
                        aria-label="Ringkasan keranjang"
                        className="space-y-2 rounded-2xl border bg-card p-4 shadow-card"
                    >
                        <div className="flex items-center justify-between gap-3">
                            <span className="text-sm text-muted-foreground">
                                Total item
                            </span>
                            <span className="text-sm font-medium">
                                {cart.item_count}
                            </span>
                        </div>
                        <div className="flex items-center justify-between gap-3 border-t pt-2">
                            <span className="font-semibold">Subtotal</span>
                            <span className="text-lg font-semibold text-primary">
                                {formatRupiah(cart.subtotal)}
                            </span>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            Subtotal dihitung ulang oleh server. Ongkir, promo,
                            dan ketersediaan stok final dicek saat checkout.
                            Stok tidak dikurangi sampai reservasi checkout
                            dibuat.
                        </p>
                        {!cart.has_unavailable_items &&
                            !cart.has_stock_issues &&
                            (cart.agent?.violations.length ?? 0) === 0 && (
                                <Button asChild className="min-h-11 w-full">
                                    <Link href="/checkout">
                                        Lanjut checkout
                                    </Link>
                                </Button>
                            )}
                    </section>
                )}
            </div>
        </>
    );
}
