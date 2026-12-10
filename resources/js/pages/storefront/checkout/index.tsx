import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CheckoutPageProps } from '@/types/checkout';

const money = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const labels = {
    recipient_name: 'Nama penerima',
    phone: 'Nomor HP',
    address_line: 'Alamat lengkap',
    city: 'Kota / kabupaten',
    province: 'Provinsi',
    postal_code: 'Kode pos',
} as const;

export default function Checkout({
    step,
    addresses,
    draft,
    selection,
    preview,
    identity,
    max_vouchers,
    can_place_order,
    checkout_token,
}: CheckoutPageProps) {
    const page = usePage();
    const errors = Object.values(page.props.errors ?? {});
    const [voucherCodes, setVoucherCodes] = useState<string[]>(
        selection?.voucher_codes ?? [],
    );
    const maxVoucherInputs = max_vouchers.item + max_vouchers.free_shipping;
    const form = useForm({
        customer_email: draft?.customer_email ?? identity.email ?? '',
        address_id: '',
        recipient_name: draft?.address.recipient_name ?? identity.name ?? '',
        phone: draft?.address.phone ?? '',
        address_line: draft?.address.address_line ?? '',
        city: draft?.address.city ?? '',
        province: draft?.address.province ?? '',
        postal_code: draft?.address.postal_code ?? '',
        courier: selection?.courier ?? '',
        service: selection?.service ?? '',
        payment_method: selection?.payment_method ?? 'online',
        confirmed: false,
    });
    const fieldErrors = form.errors as Record<string, string | undefined>;

    // Ringkasan yang berubah tidak boleh membawa centang konfirmasi lama (AC-5.6).
    useEffect(() => {
        if (step !== 'review') {
            form.setData('confirmed', false);
        }
    }, [step, draft, selection]);

    // Kelayakan COD dihitung server per tarif; React hanya menampilkannya (AD-10).
    const selectedRate =
        preview.rates.find(
            (rate) =>
                rate.courier === form.data.courier &&
                rate.service === form.data.service,
        ) ?? null;
    const codAvailableForSelection =
        selectedRate !== null && selectedRate.cod_eligible;
    return (
        <>
            <Head title="Checkout" />
            <div className="mx-auto max-w-2xl space-y-5">
                <header className="space-y-2">
                    <Link href="/cart" className="text-sm underline">
                        Kembali ke keranjang
                    </Link>
                    <h1 className="text-3xl font-medium">Checkout</h1>
                    <ol
                        aria-label="Langkah checkout"
                        className="flex flex-wrap gap-3 text-sm text-muted-foreground"
                    >
                        {(['address', 'shipping', 'review'] as const).map(
                            (value, index) => (
                                <li
                                    key={value}
                                    aria-current={
                                        step === value ? 'step' : undefined
                                    }
                                    className={
                                        step === value
                                            ? 'font-semibold text-primary'
                                            : ''
                                    }
                                >
                                    {index + 1}.{' '}
                                    {
                                        {
                                            address: 'Alamat',
                                            shipping: 'Pengiriman & bayar',
                                            review: 'Ringkasan',
                                        }[value]
                                    }
                                </li>
                            ),
                        )}
                    </ol>
                </header>
                {errors.length > 0 && (
                    <div
                        role="alert"
                        className="space-y-1 rounded-xl border border-destructive p-4 text-sm text-destructive"
                    >
                        {errors.map((error, index) => (
                            <p key={index}>{error}</p>
                        ))}
                    </div>
                )}
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.transform((data) => ({
                            ...data,
                            idempotency_key: checkout_token,
                            voucher_codes: voucherCodes
                                .map((code) => code.trim().toUpperCase())
                                .filter((code) => code !== ''),
                        }));
                        form.post(
                            step === 'address'
                                ? '/checkout/address'
                                : step === 'shipping'
                                  ? '/checkout/shipping'
                                  : '/checkout/orders',
                        );
                    }}
                >
                    {step === 'address' && (
                        <section className="space-y-4 rounded-2xl border bg-card p-4 shadow-card">
                            <h2 className="font-semibold">
                                Identitas & alamat penerima
                            </h2>
                            <div className="grid gap-2">
                                <Label htmlFor="customer_email">
                                    Email konfirmasi
                                </Label>
                                <Input
                                    id="customer_email"
                                    type="email"
                                    autoComplete="email"
                                    value={form.data.customer_email}
                                    readOnly={identity.email !== null}
                                    onChange={(event) =>
                                        form.setData(
                                            'customer_email',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.customer_email}
                                />
                            </div>
                            {addresses.length > 0 && (
                                <div className="grid gap-2">
                                    <Label htmlFor="address_id">
                                        Alamat tersimpan
                                    </Label>
                                    <select
                                        id="address_id"
                                        value={form.data.address_id}
                                        onChange={(event) =>
                                            form.setData(
                                                'address_id',
                                                event.target.value,
                                            )
                                        }
                                        className="h-11 w-full min-w-0 rounded-md border bg-background px-3"
                                    >
                                        <option value="">
                                            Isi alamat baru
                                        </option>
                                        {addresses.map((address) => (
                                            <option
                                                key={address.id}
                                                value={address.id}
                                            >
                                                {address.label} — {address.city}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={form.errors.address_id}
                                    />
                                </div>
                            )}
                            {(Object.keys(labels) as (keyof typeof labels)[])
                                .filter(() => !form.data.address_id)
                                .map((key) => (
                                    <div key={key} className="grid gap-2">
                                        <Label htmlFor={key}>
                                            {labels[key]}
                                        </Label>
                                        <Input
                                            id={key}
                                            value={form.data[key]}
                                            onChange={(event) =>
                                                form.setData(
                                                    key,
                                                    event.target.value,
                                                )
                                            }
                                            required
                                            inputMode={
                                                key === 'phone'
                                                    ? 'tel'
                                                    : key === 'postal_code'
                                                      ? 'numeric'
                                                      : 'text'
                                            }
                                        />
                                        <InputError
                                            message={form.errors[key]}
                                        />
                                    </div>
                                ))}
                            <p className="text-xs text-muted-foreground">
                                Alamat baru hanya dipakai untuk pesanan ini.
                                Tarif saat ini memakai kurir mock pengembangan,
                                bukan layanan produksi.
                            </p>
                        </section>
                    )}
                    {step === 'shipping' && (
                        <section className="space-y-4 rounded-2xl border bg-card p-4 shadow-card">
                            <h2 className="font-semibold">
                                Pilih pengiriman & pembayaran
                            </h2>
                            {preview.rates.length === 0 && (
                                <p role="status">
                                    Belum ada kurir untuk alamat ini. Ubah
                                    alamat atau hubungi toko.
                                </p>
                            )}
                            <fieldset className="space-y-2">
                                <legend className="mb-2 text-sm font-medium">
                                    Kurir
                                </legend>
                                {preview.rates.map((rate) => (
                                    <label
                                        key={rate.courier + rate.service}
                                        className="flex min-h-11 cursor-pointer items-start gap-3 rounded-lg border p-3"
                                    >
                                        <input
                                            type="radio"
                                            name="courier"
                                            className="mt-1 size-4 accent-primary"
                                            checked={
                                                form.data.courier ===
                                                    rate.courier &&
                                                form.data.service ===
                                                    rate.service
                                            }
                                            onChange={() => {
                                                form.setData(
                                                    'courier',
                                                    rate.courier,
                                                );
                                                form.setData(
                                                    'service',
                                                    rate.service,
                                                );
                                                if (!rate.cod_eligible) {
                                                    form.setData(
                                                        'payment_method',
                                                        'online',
                                                    );
                                                }
                                            }}
                                            required
                                        />
                                        <span className="text-sm">
                                            {rate.courier} · {rate.etd_days}{' '}
                                            hari{' '}
                                            <strong className="block">
                                                {money.format(rate.cost)}
                                            </strong>
                                        </span>
                                    </label>
                                ))}
                            </fieldset>
                            <fieldset className="space-y-2">
                                <legend className="mb-2 text-sm font-medium">
                                    Pembayaran
                                </legend>
                                <label className="flex min-h-11 items-center gap-3">
                                    <input
                                        type="radio"
                                        name="payment"
                                        checked={
                                            form.data.payment_method ===
                                            'online'
                                        }
                                        onChange={() =>
                                            form.setData(
                                                'payment_method',
                                                'online',
                                            )
                                        }
                                    />
                                    Online
                                </label>
                                {codAvailableForSelection ? (
                                    <label className="flex min-h-11 items-center gap-3">
                                        <input
                                            type="radio"
                                            name="payment"
                                            checked={
                                                form.data.payment_method ===
                                                'cod'
                                            }
                                            onChange={() =>
                                                form.setData(
                                                    'payment_method',
                                                    'cod',
                                                )
                                            }
                                        />
                                        COD — bayar saat diterima
                                    </label>
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        COD tidak tersedia untuk alamat, produk,
                                        nilai, atau profil ini.
                                    </p>
                                )}
                            </fieldset>
                            {maxVoucherInputs > 0 && (
                                <fieldset className="space-y-2">
                                    <legend className="mb-2 text-sm font-medium">
                                        Kode voucher (opsional)
                                    </legend>
                                    {voucherCodes.map((code, index) => (
                                        <div
                                            key={index}
                                            className="flex items-center gap-2"
                                        >
                                            <Input
                                                value={code}
                                                placeholder="KODE VOUCHER"
                                                autoCapitalize="characters"
                                                onChange={(event) => {
                                                    const next = [
                                                        ...voucherCodes,
                                                    ];
                                                    next[index] =
                                                        event.target.value.toUpperCase();
                                                    setVoucherCodes(next);
                                                }}
                                            />
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() =>
                                                    setVoucherCodes(
                                                        voucherCodes.filter(
                                                            (_, position) =>
                                                                position !==
                                                                index,
                                                        ),
                                                    )
                                                }
                                            >
                                                Hapus
                                            </Button>
                                        </div>
                                    ))}
                                    {voucherCodes.length < maxVoucherInputs && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="min-h-11 w-full"
                                            onClick={() =>
                                                setVoucherCodes([
                                                    ...voucherCodes,
                                                    '',
                                                ])
                                            }
                                        >
                                            Tambah kode voucher
                                        </Button>
                                    )}
                                    <p className="text-xs text-muted-foreground">
                                        Maksimal {max_vouchers.item} voucher
                                        diskon item +{' '}
                                        {max_vouchers.free_shipping} voucher
                                        subsidi ongkir per pesanan. Voucher
                                        divalidasi di server saat checkout.
                                    </p>
                                    <InputError
                                        message={fieldErrors.voucher_code}
                                    />
                                    <InputError
                                        message={fieldErrors.voucher_codes}
                                    />
                                </fieldset>
                            )}
                        </section>
                    )}
                    {step === 'review' && draft && (
                        <section className="space-y-2 rounded-2xl border bg-card p-4 shadow-card">
                            <h2 className="font-semibold">
                                Periksa sebelum memesan
                            </h2>
                            <p className="text-sm break-words">
                                {draft.address.recipient_name} ·{' '}
                                {draft.address.phone}
                                <br />
                                {draft.address.address_line},{' '}
                                {draft.address.city}, {draft.address.province}{' '}
                                {draft.address.postal_code}
                            </p>
                            <p className="text-sm">
                                {selection?.courier} ·{' '}
                                {selection?.payment_method === 'cod'
                                    ? 'COD'
                                    : 'Pembayaran online'}
                            </p>
                            {preview.voucher_codes.length > 0 && (
                                <p className="text-sm">
                                    Voucher terpakai:{' '}
                                    {preview.voucher_codes.join(', ')}
                                </p>
                            )}
                            <label className="flex min-h-11 items-center gap-3 text-sm">
                                <input
                                    type="checkbox"
                                    checked={form.data.confirmed}
                                    onChange={(event) =>
                                        form.setData(
                                            'confirmed',
                                            event.target.checked,
                                        )
                                    }
                                    required
                                />
                                Saya sudah memeriksa alamat dan ringkasan
                                pesanan.
                            </label>
                        </section>
                    )}
                    <section
                        className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                        aria-label="Ringkasan pesanan"
                    >
                        <h2 className="font-semibold">Ringkasan pesanan</h2>
                        {preview.lines.map((line) => (
                            <div
                                key={line.sku_id}
                                className="flex justify-between gap-3 border-b pb-2 text-sm"
                            >
                                <span className="min-w-0 break-words">
                                    {line.product_name}
                                    <br />
                                    <span className="text-muted-foreground">
                                        {line.variant_label} · {line.quantity}{' '}
                                        pcs
                                    </span>
                                </span>
                                <span className="shrink-0 text-right">
                                    {money.format(line.line_total)}
                                    {line.discount_amount > 0 && (
                                        <span className="block text-xs text-muted-foreground">
                                            Diskon{' '}
                                            {money.format(line.discount_amount)}
                                        </span>
                                    )}
                                </span>
                            </div>
                        ))}
                        <dl className="space-y-2 text-sm">
                            <div className="flex justify-between gap-2">
                                <dt>Subtotal</dt>
                                <dd>{money.format(preview.subtotal)}</dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt>Diskon</dt>
                                <dd>{money.format(preview.discount_total)}</dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt>Ongkir</dt>
                                <dd>
                                    {step === 'review'
                                        ? money.format(preview.shipping_fee)
                                        : 'Dipilih di langkah pengiriman'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2 border-t pt-2 font-semibold">
                                <dt>
                                    Total{step !== 'review' && ' sementara'}
                                </dt>
                                <dd>{money.format(preview.total)}</dd>
                            </div>
                        </dl>
                    </section>
                    <Button
                        className="min-h-11 w-full"
                        disabled={
                            form.processing ||
                            (step === 'review' &&
                                (!can_place_order || !form.data.confirmed))
                        }
                        type="submit"
                    >
                        {form.processing
                            ? 'Memproses…'
                            : step === 'address'
                              ? 'Lanjut ke pengiriman'
                              : step === 'shipping'
                                ? 'Periksa ringkasan'
                                : 'Konfirmasi pesanan'}
                    </Button>
                    {step === 'review' && !can_place_order && (
                        <p
                            role="status"
                            className="text-sm text-muted-foreground"
                        >
                            Pembentukan order belum aktif pada versi preview
                            ini.
                        </p>
                    )}
                </form>
                {step !== 'address' && (
                    <Button
                        variant="outline"
                        className="min-h-11 w-full"
                        onClick={() => router.post('/checkout/restart')}
                    >
                        Ubah alamat / pengiriman
                    </Button>
                )}
            </div>
        </>
    );
}
