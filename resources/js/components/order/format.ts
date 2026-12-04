const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

/** Hanya memformat angka dari server; tidak menghitung apa pun (AD-10). */
export function formatRupiah(value: number): string {
    return rupiah.format(value);
}
