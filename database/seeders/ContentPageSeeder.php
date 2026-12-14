<?php

namespace Database\Seeders;

use App\Modules\Administration\Domain\ContentPage;
use Illuminate\Database\Seeder;

/**
 * FIXTURE DEV — teks contoh halaman konten (DAT-38). Owner mengganti isinya lewat
 * Admin → Konten toko; angka kebijakan tetap dibaca dari Settings, bukan dari teks ini.
 */
class ContentPageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            ['slug' => 'tentang-kami', 'title' => 'Tentang Mecca Store', 'body' => "Mecca Store adalah toko online resmi Danis Boutique.\n\nKami menjual busana muslimah dan aksesoris pilihan langsung dari butik."],
            ['slug' => 'kebijakan-pengiriman', 'title' => 'Kebijakan Pengiriman', 'body' => "Ongkos kirim dihitung saat checkout berdasarkan alamat dan kurir yang dipilih.\n\nNomor resi dan status pengiriman dapat dilacak dari halaman pesanan."],
            ['slug' => 'kebijakan-retur', 'title' => 'Kebijakan Retur', 'body' => "Retur diajukan dari halaman pesanan setelah pesanan diterima, selama masih dalam batas waktu retur.\n\nSertakan foto bukti. Tim kami meninjau pengajuan dan menginformasikan hasilnya."],
            ['slug' => 'kebijakan-privasi', 'title' => 'Kebijakan Privasi', 'body' => "Data pribadi dipakai hanya untuk memproses pesanan, pengiriman, dan layanan pelanggan.\n\nKamu dapat meminta koreksi atau penghapusan akun dari halaman pengaturan akun."],
        ];

        foreach ($pages as $order => $page) {
            ContentPage::query()->firstOrCreate(['slug' => $page['slug']], [...$page, 'sort_order' => $order, 'is_published' => true]);
        }
    }
}
