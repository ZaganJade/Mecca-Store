import { Head, router, useForm } from '@inertiajs/react';
import { MapPin, Plus } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import StorefrontLayout from '@/layouts/storefront-layout';
import type { CustomerAddress } from '@/types/customer';

type AddressForm = Omit<CustomerAddress, 'id' | 'district'> & {
    district: string;
};

const empty: AddressForm = {
    label: 'Rumah',
    recipient_name: '',
    phone: '',
    address_line: '',
    district: '',
    city: '',
    province: '',
    postal_code: '',
    is_default: false,
};

export default function Addresses({
    addresses,
}: {
    addresses: CustomerAddress[];
}) {
    const [editing, setEditing] = useState<CustomerAddress | 'new' | null>(
        addresses.length === 0 ? 'new' : null,
    );
    const form = useForm<AddressForm>(empty);

    const open = (address: CustomerAddress | 'new') => {
        form.clearErrors();
        form.setData(
            address === 'new'
                ? empty
                : { ...address, district: address.district ?? '' },
        );
        setEditing(address);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        };

        if (editing === 'new') {
            form.post('/account/addresses', options);
        } else if (editing) {
            form.put(`/account/addresses/${editing.id}`, options);
        }
    };

    const remove = (address: CustomerAddress) => {
        if (!window.confirm(`Hapus alamat "${address.label}"?`)) {
            return;
        }

        router.delete(`/account/addresses/${address.id}`, {
            preserveScroll: true,
        });
    };

    const field = (
        name: Exclude<keyof AddressForm, 'is_default'>,
        label: string,
        props: Partial<React.ComponentProps<typeof Input>> = {},
    ) => (
        <div className="grid gap-1.5">
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                value={form.data[name]}
                onChange={(e) => form.setData(name, e.target.value)}
                aria-invalid={Boolean(form.errors[name])}
                {...props}
            />
            <InputError message={form.errors[name]} />
        </div>
    );

    return (
        <>
            <Head title="Alamat pengiriman" />

            <div className="mx-auto max-w-xl space-y-4">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            Alamat pengiriman
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {addresses.length} alamat tersimpan
                        </p>
                    </div>
                    {editing === null && (
                        <Button onClick={() => open('new')}>
                            <Plus className="size-4" aria-hidden />
                            Tambah alamat
                        </Button>
                    )}
                </div>

                {editing !== null && (
                    <form
                        onSubmit={submit}
                        className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
                    >
                        <h2 className="font-semibold">
                            {editing === 'new'
                                ? 'Tambah alamat baru'
                                : `Ubah alamat ${editing.label}`}
                        </h2>
                        {field('label', 'Label alamat', {
                            placeholder: 'Rumah, Kantor',
                        })}
                        {field('recipient_name', 'Nama penerima', {
                            autoComplete: 'name',
                        })}
                        {field('phone', 'No. HP', {
                            type: 'tel',
                            autoComplete: 'tel',
                            placeholder: '0812xxxxxxxx',
                        })}
                        {field('address_line', 'Alamat lengkap', {
                            autoComplete: 'street-address',
                            placeholder: 'Nama jalan, nomor, patokan',
                        })}
                        {field('district', 'Kecamatan')}
                        <div className="grid gap-3 sm:grid-cols-2">
                            {field('city', 'Kota / Kabupaten', {
                                autoComplete: 'address-level2',
                            })}
                            {field('province', 'Provinsi', {
                                autoComplete: 'address-level1',
                            })}
                        </div>
                        {field('postal_code', 'Kode pos', {
                            inputMode: 'numeric',
                            autoComplete: 'postal-code',
                        })}
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={form.data.is_default}
                                onCheckedChange={(checked) =>
                                    form.setData('is_default', checked === true)
                                }
                            />
                            Jadikan alamat utama
                        </label>
                        <div className="flex gap-2">
                            <Button type="submit" disabled={form.processing}>
                                {form.processing
                                    ? 'Menyimpan…'
                                    : 'Simpan alamat'}
                            </Button>
                            {addresses.length > 0 && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => setEditing(null)}
                                >
                                    Batal
                                </Button>
                            )}
                        </div>
                    </form>
                )}

                {addresses.length === 0 && editing === null ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        <MapPin className="mx-auto mb-2 size-8" aria-hidden />
                        Belum ada alamat. Tambahkan alamat pertama untuk
                        mempercepat checkout.
                    </div>
                ) : (
                    <ul className="space-y-3">
                        {addresses.map((address) => (
                            <li
                                key={address.id}
                                className="rounded-2xl border bg-card p-4 shadow-card"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0 text-sm">
                                        <p className="font-semibold uppercase">
                                            {address.label}
                                            {address.is_default && (
                                                <span className="ml-2 rounded-full bg-primary/10 px-2 py-0.5 text-xs text-primary normal-case">
                                                    Utama
                                                </span>
                                            )}
                                        </p>
                                        <p>
                                            {address.recipient_name} ·{' '}
                                            {address.phone}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {[
                                                address.address_line,
                                                address.district,
                                                address.city,
                                                address.province,
                                                address.postal_code,
                                            ]
                                                .filter(Boolean)
                                                .join(', ')}
                                        </p>
                                    </div>
                                </div>
                                <div className="mt-3 flex gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => open(address)}
                                    >
                                        Ubah
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() => remove(address)}
                                    >
                                        Hapus
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

Addresses.layout = (page: ReactNode) => (
    <StorefrontLayout>{page}</StorefrontLayout>
);
