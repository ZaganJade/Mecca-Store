import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    Voucher,
    VoucherDefaults,
    VoucherOption,
    VoucherType,
} from '@/types/promotion';

type Props = {
    action: string;
    method: 'post' | 'put';
    submitLabel: string;
    products: VoucherOption[];
    categories: VoucherOption[];
    defaults: VoucherDefaults;
    voucher?: Voucher;
    codeEditable?: boolean;
};

function jakartaDate(offsetDays = 0): string {
    const date = new Date();
    date.setDate(date.getDate() + offsetDays);

    return date.toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
}

export default function VoucherForm({
    action,
    method,
    submitLabel,
    products,
    categories,
    defaults,
    voucher,
    codeEditable = true,
}: Props) {
    const form = useForm({
        code: voucher?.code ?? '',
        name: voucher?.name ?? '',
        type: (voucher?.type ?? 'item') as VoucherType,
        value: String(voucher?.value ?? ''),
        min_spend: String(voucher?.min_spend ?? 0),
        total_quota: String(voucher?.total_quota ?? 100),
        per_user_quota: String(
            voucher?.per_user_quota ?? defaults.per_user_quota,
        ),
        starts_at: voucher?.starts_at_input ?? jakartaDate(),
        ends_at: voucher?.ends_at_input ?? jakartaDate(30),
        is_active: voucher?.is_active ?? true,
        product_ids:
            voucher?.targets
                .filter((target) => target.target_type === 'product')
                .map((target) => target.target_id) ?? [],
        category_ids:
            voucher?.targets
                .filter((target) => target.target_type === 'category')
                .map((target) => target.target_id) ?? [],
    });

    const targetError = (form.errors as Record<string, string | undefined>)
        .targets;

    const toggleId = (key: 'product_ids' | 'category_ids', id: number) => {
        const current = form.data[key];
        form.setData(
            key,
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            targets: [
                ...data.product_ids.map((id) => ({
                    target_type: 'product' as const,
                    target_id: id,
                })),
                ...data.category_ids.map((id) => ({
                    target_type: 'category' as const,
                    target_id: id,
                })),
            ],
        }));

        if (method === 'put') {
            form.put(action, { preserveScroll: true });
        } else {
            form.post(action, { preserveScroll: true });
        }
    };

    return (
        <form onSubmit={submit} className="space-y-5 rounded-xl border p-4">
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-1.5">
                    <Label htmlFor="code">Kode voucher</Label>
                    <Input
                        id="code"
                        value={form.data.code}
                        readOnly={!codeEditable}
                        autoCapitalize="characters"
                        placeholder="MAROON10"
                        onChange={(event) =>
                            form.setData(
                                'code',
                                event.target.value.toUpperCase(),
                            )
                        }
                    />
                    {!codeEditable && (
                        <p className="text-xs text-muted-foreground">
                            Kode tidak dapat diubah agar referensi redemption
                            tetap stabil.
                        </p>
                    )}
                    <InputError message={form.errors.code} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="name">Nama voucher</Label>
                    <Input
                        id="name"
                        value={form.data.name}
                        placeholder="Diskon akhir tahun"
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                    />
                    <InputError message={form.errors.name} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="type">Jenis voucher</Label>
                    <select
                        id="type"
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                        value={form.data.type}
                        onChange={(event) =>
                            form.setData(
                                'type',
                                event.target.value as VoucherType,
                            )
                        }
                    >
                        <option value="item">Diskon item</option>
                        <option value="free_shipping">Subsidi ongkir</option>
                    </select>
                    <InputError message={form.errors.type} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="value">
                        {form.data.type === 'free_shipping'
                            ? 'Plafon subsidi ongkir (Rp)'
                            : 'Nilai potongan (Rp)'}
                    </Label>
                    <Input
                        id="value"
                        type="number"
                        min={1}
                        inputMode="numeric"
                        value={form.data.value}
                        onChange={(event) =>
                            form.setData('value', event.target.value)
                        }
                    />
                    <p className="text-xs text-muted-foreground">
                        {form.data.type === 'free_shipping'
                            ? 'Subsidi dibayar maksimal sebesar plafon ini; sisanya tetap ditanggung pembeli.'
                            : 'Potongan tetap dalam rupiah, bukan persen.'}
                    </p>
                    <InputError message={form.errors.value} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="min_spend">Minimum belanja (Rp)</Label>
                    <Input
                        id="min_spend"
                        type="number"
                        min={0}
                        inputMode="numeric"
                        value={form.data.min_spend}
                        onChange={(event) =>
                            form.setData('min_spend', event.target.value)
                        }
                    />
                    <p className="text-xs text-muted-foreground">
                        Dihitung dari subtotal item sebelum diskon, tanpa
                        ongkir.
                    </p>
                    <InputError message={form.errors.min_spend} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="total_quota">Kuota total</Label>
                    <Input
                        id="total_quota"
                        type="number"
                        min={1}
                        inputMode="numeric"
                        value={form.data.total_quota}
                        onChange={(event) =>
                            form.setData('total_quota', event.target.value)
                        }
                    />
                    <InputError message={form.errors.total_quota} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="per_user_quota">Kuota per pengguna</Label>
                    <Input
                        id="per_user_quota"
                        type="number"
                        min={1}
                        inputMode="numeric"
                        value={form.data.per_user_quota}
                        onChange={(event) =>
                            form.setData('per_user_quota', event.target.value)
                        }
                    />
                    <p className="text-xs text-muted-foreground">
                        Default dari setting{' '}
                        <code>promo.default_per_user_limit</code>.
                    </p>
                    <InputError message={form.errors.per_user_quota} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="starts_at">Mulai berlaku</Label>
                    <Input
                        id="starts_at"
                        type="date"
                        value={form.data.starts_at}
                        onChange={(event) =>
                            form.setData('starts_at', event.target.value)
                        }
                    />
                    <InputError message={form.errors.starts_at} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="ends_at">Berakhir</Label>
                    <Input
                        id="ends_at"
                        type="date"
                        value={form.data.ends_at}
                        onChange={(event) =>
                            form.setData('ends_at', event.target.value)
                        }
                    />
                    <InputError message={form.errors.ends_at} />
                </div>
            </div>

            <label className="flex items-center gap-2 text-sm">
                <Checkbox
                    checked={form.data.is_active}
                    onCheckedChange={(checked) =>
                        form.setData('is_active', checked === true)
                    }
                />
                Langsung aktifkan voucher ini
            </label>

            <fieldset className="space-y-2">
                <legend className="text-sm font-medium">
                    Target produk (opsional)
                </legend>
                <p className="text-xs text-muted-foreground">
                    Kosongkan produk dan kategori untuk voucher yang berlaku di
                    semua produk.
                </p>
                <div className="max-h-56 space-y-2 overflow-y-auto rounded-md border p-3">
                    {products.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Belum ada produk aktif.
                        </p>
                    ) : (
                        products.map((product) => (
                            <label
                                key={product.id}
                                className="flex items-center gap-2 text-sm"
                            >
                                <Checkbox
                                    checked={form.data.product_ids.includes(
                                        product.id,
                                    )}
                                    onCheckedChange={() =>
                                        toggleId('product_ids', product.id)
                                    }
                                />
                                {product.name}
                            </label>
                        ))
                    )}
                </div>
            </fieldset>

            <fieldset className="space-y-2">
                <legend className="text-sm font-medium">
                    Target kategori (opsional)
                </legend>
                <div className="max-h-56 space-y-2 overflow-y-auto rounded-md border p-3">
                    {categories.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Belum ada kategori aktif.
                        </p>
                    ) : (
                        categories.map((category) => (
                            <label
                                key={category.id}
                                className="flex items-center gap-2 text-sm"
                            >
                                <Checkbox
                                    checked={form.data.category_ids.includes(
                                        category.id,
                                    )}
                                    onCheckedChange={() =>
                                        toggleId('category_ids', category.id)
                                    }
                                />
                                {category.name}
                            </label>
                        ))
                    )}
                </div>
            </fieldset>

            {targetError && (
                <p className="text-sm text-destructive">{targetError}</p>
            )}

            <div className="flex flex-wrap items-center gap-3">
                <Button type="submit" disabled={form.processing}>
                    {form.processing ? 'Menyimpan...' : submitLabel}
                </Button>
                {form.recentlySuccessful && (
                    <p role="status" className="text-sm text-muted-foreground">
                        Perubahan tersimpan.
                    </p>
                )}
            </div>
        </form>
    );
}
