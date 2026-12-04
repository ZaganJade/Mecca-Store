import { Head, Link, router, usePage } from '@inertiajs/react';
import {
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

    // Server adalah sumber kebenaran qty setelah setiap perubahan (AD-10).
    useEffect(() => {
        setQuantity(line.qty);
    }, [line.qty]);

    const commit = (next: number) => {
        const clamped = Math.min(maxQty, Math.max(1, next));

        setQuantity(clamped);

        if (clamped !== line.qty) {
            onChangeQuantity(line, clamped);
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
                'rounded-xl border bg-card p-4 shadow-sm transition-opacity',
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
                    {!line.available && (
                        <p className="text-xs font-medium text-destructive">
                            Produk sudah tidak tersedia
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
                        className="flex items-center gap-1"
                        disabled={processing || !line.available}
                    >
                        <legend className="sr-only">Jumlah {line.name}</legend>
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            aria-label={`Kurangi jumlah ${line.name}`}
                            disabled={
                                processing || !line.available || quantity <= 1
                            }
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
                            disabled={processing || !line.available}
                            className="h-9 w-16 text-center"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            aria-label={`Tambah jumlah ${line.name}`}
                            disabled={
                                processing ||
                                !line.available ||
                                quantity >= maxQty
                            }
                            onClick={() => commit(quantity + 1)}
                        >
                            <Plus className="size-4" aria-hidden />
                        </Button>
                    </fieldset>
                    {quantity !== line.qty && (
                        <Button
                            type="submit"
                            size="sm"
                            disabled={processing || !line.available}
                        >
                            {processing ? (
                                <Spinner className="size-4" />
                            ) : (
                                'Perbarui'
                            )}
                        </Button>
                    )}
                </form>

                <div className="text-right">
                    <p className="text-xs text-muted-foreground">
                        {formatRupiah(line.unit_price)} / item
                    </p>
                    <p className="text-sm font-semibold">
                        {formatRupiah(line.subtotal)}
                    </p>
                </div>
            </div>
        </li>
    );
}

export default function CartIndex({ cart, max_qty }: CartPageProps) {
    const errors = usePage().props.errors as Record<string, string> | undefined;
    const errorMessages = useMemo(() => Object.values(errors ?? {}), [errors]);

    const [processingId, setProcessingId] = useState<number | null>(null);
    const [successMessage, setSuccessMessage] = useState<string | null>(null);

    const changeQuantity = (line: CartLine, quantity: number) => {
        setProcessingId(line.id);
        setSuccessMessage(null);

        router.patch(
            `/cart/items/${line.id}`,
            { quantity },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () =>
                    setSuccessMessage(`Jumlah ${line.name} diperbarui.`),
                onFinish: () => setProcessingId(null),
            },
        );
    };

    const removeLine = (line: CartLine) => {
        setProcessingId(line.id);
        setSuccessMessage(null);

        router.delete(`/cart/items/${line.id}`, {
            preserveScroll: true,
            onSuccess: () => setSuccessMessage(`${line.name} dihapus.`),
            onFinish: () => setProcessingId(null),
        });
    };

    return (
        <>
            <Head title="Keranjang" />

            <div className="mx-auto max-w-2xl space-y-4">
                <header className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Keranjang
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {cart.item_count > 0
                            ? `${cart.item_count} item siap dipesan.`
                            : 'Belum ada item di keranjang.'}
                    </p>
                </header>

                {errorMessages.length > 0 && (
                    <AlertError
                        title="Keranjang belum bisa diperbarui"
                        errors={errorMessages}
                    />
                )}

                {successMessage && (
                    <Alert aria-live="polite">
                        <CheckCircle2 aria-hidden />
                        <AlertTitle>Berhasil</AlertTitle>
                        <AlertDescription>{successMessage}</AlertDescription>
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

                {cart.lines.length === 0 ? (
                    <div className="rounded-xl border border-dashed bg-card p-8 text-center">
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
                        <ul className="space-y-3">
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
                        className="space-y-2 rounded-xl border bg-card p-4 shadow-sm"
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
                        </p>
                    </section>
                )}
            </div>
        </>
    );
}
