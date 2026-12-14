# Screenshot galeri

Gambar di folder ini dipakai oleh `README.md` utama. Diambil otomatis dengan Playwright (Chromium) pada viewport **1440×900**, full page, mode terang, memakai data demo. Gambar diperbarui per halaman saat tampilannya berubah, jadi data demo antar gambar bisa sedikit berbeda.

## Prasyarat

- Server lokal hidup di `http://localhost:8000`
- Data demo sudah di-seed:

```bash
php artisan migrate --seed
php artisan db:seed --class="Database\Seeders\CatalogDemoSeeder"
php artisan storage:link
```

- Akun demo aktif: `owner@meccastore.test`, `admin@meccastore.test`, `customer.demo@meccastore.test`, `agent.demo@meccastore.test` (semua password `password`; dibuat `DatabaseSeeder` saat `APP_ENV=local`).
- Gunakan database demo lokal terpisah. Capture tidak memakai data pelanggan asli.
- Owner dan admin wajib TOTP. Skrip tidak menangani TOTP, jadi ambil gambar admin dari sesi browser yang sudah menyelesaikan verifikasi dua langkah.

## Regenerasi

Jalankan dari root repo. Skrip ini mengekspor fungsi untuk runner `browser.mjs` dari skill `browser-automation`; ganti `<folder-skill>` dengan lokasi skill di mesinmu.

```bash
node "<folder-skill>/browser.mjs" http://localhost:8000/ --script docs/screenshots/capture.mjs
```

Skrip menggunakan akun `customer.demo` untuk mengisi keranjang, checkout, membuka konfirmasi, dan membuat instruksi pembayaran mock. Setiap alur yang berhasil menambah satu pesanan demo. Periksa judul dan heading hasil capture agar halaman login atau konfirmasi sandi tidak keliru dianggap sebagai halaman tujuan.

## Daftar file

| File | Halaman | Role |
|---|---|---|
| `beranda.png` | `/` | publik |
| `katalog.png` | `/catalog` | publik |
| `katalog-dress.png` | `/catalog?category=dress` | publik |
| `detail-produk.png` | `/products/dress-batik-parang` | publik |
| `keranjang-kosong.png` | `/cart` | publik |
| `keranjang-berisi.png` | `/cart` | pelanggan (flow) |
| `checkout-pengiriman.png` | `/checkout` langkah 2 | pelanggan (flow) |
| `checkout-ringkasan.png` | `/checkout` langkah 3 | pelanggan (flow) |
| `konfirmasi-pesanan.png` | `/orders/{nomor}/confirmation` | pelanggan (flow) |
| `pembayaran.png` | `/orders/{nomor}/payment` | pelanggan (flow) |
| `masuk.png` | `/login` | publik |
| `daftar.png` | `/register` | publik |
| `lupa-kata-sandi.png` | `/forgot-password` | publik |
| `halaman-konten.png` | `/pages/kebijakan-retur` | publik |
| `akun-saya.png` | `/account` | pelanggan |
| `pesanan-saya.png` | `/orders` | pelanggan |
| `detail-pesanan.png` | `/orders/{nomor}` | pelanggan (order terkirim) |
| `tracking.png` | `/orders/{nomor}/tracking` | pelanggan (order terkirim) |
| `form-retur.png` | `/orders/{nomor}/returns/create` | pelanggan (order terkirim) |
| `retur-saya.png` | `/returns` | pelanggan |
| `alamat-pengiriman.png` | `/account/addresses` | pelanggan |
| `profil.png` | `/settings/profile` | pelanggan |
| `keamanan-akun.png` | `/settings/security` | pelanggan |
| `program-agen.png` | `/account/agent` | agen |
| `admin-*.png` | `/admin/*` | owner |

## Screenshot setelah pengiriman

`detail-pesanan.png`, `tracking.png`, dan `form-retur.png` menunjukkan satu pesanan demo online yang sudah lunas dan terkirim. Ketiganya diambil manual:

1. Untuk pesanan demo online, gunakan webhook mock bertanda tangan yang valid agar pembayaran tercatat lunas. Gunakan konfigurasi mock lokal.
2. Masuk sebagai owner atau admin yang punya akses pengiriman. Dari `/admin/fulfillment`, proses, kemas, kirim, lalu tandai paket terkirim.
3. Buka detail pesanan dan tracking sebagai pelanggan yang membuat pesanan. Buka form **Ajukan retur** dari detail jika pesanan masih memenuhi syarat retur.
