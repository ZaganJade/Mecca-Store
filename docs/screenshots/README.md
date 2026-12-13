# Screenshot galeri

Gambar di folder ini dipakai oleh `README.md` utama. Diambil otomatis dengan Playwright (Chromium) pada viewport **1440×900**, full page, memakai data demo.

## Prasyarat

- Server lokal hidup di `http://localhost:8000`
- Data demo sudah di-seed:

```bash
php artisan migrate --seed
php artisan db:seed --class="Database\Seeders\CatalogDemoSeeder"
php artisan storage:link
```

- Akun demo aktif: `owner@meccastore.test`, `admin@meccastore.test`, `customer.demo@meccastore.test`, `agent.demo@meccastore.test` (semua password `password`; dibuat `DatabaseSeeder` saat `APP_ENV=local`).
- Untuk screenshot halaman admin/pelanggan, setelan `security.totp_roles` dikosongkan agar owner tidak dialihkan ke `/settings/security`.

## Regenerasi

```bash
node capture.mjs
```

Skrip `capture.mjs` ada di folder ini dan memakai `browser.mjs` dari skill browser-automation. Login dilakukan lewat `fetch('/login')` dengan header `X-XSRF-TOKEN` supaya tidak terkena rate limit form.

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
| `akun-saya.png` | `/account` | pelanggan |
| `pesanan-saya.png` | `/orders` | pelanggan |
| `detail-pesanan.png` | `/orders/{nomor}` | pelanggan (order terkirim) |
| `tracking.png` | `/orders/{nomor}/tracking` | pelanggan (order terkirim) |
| `form-retur.png` | `/orders/{nomor}/returns/create` | pelanggan (order terkirim) |
| `alamat-pengiriman.png` | `/account/addresses` | pelanggan |
| `profil.png` | `/settings/profile` | pelanggan |
| `keamanan-akun.png` | `/settings/security` | pelanggan |
| `program-agen.png` | `/account/agent` | agen |
| `admin-*.png` | `/admin/*` | owner |

`capture.mjs` menjalankan flow belanja `customer.demo` (Tambah ke Cart → checkout → konfirmasi → instruksi pembayaran) dan membuat satu order baru setiap dijalankan.

`detail-pesanan.png`, `tracking.png`, dan `form-retur.png` butuh order yang sudah lunas dan terkirim, jadi diambil manual: kirim webhook mock bertanda tangan (`X-Mock-Signature` = HMAC-SHA256 `timestamp.body` dengan `PAYMENT_MOCK_WEBHOOK_SECRET`) ke `POST /webhooks/payments/mock`, lalu proses → kemas → kirim → terkirim dari `/admin/fulfillment`, kemudian buka halaman tersebut sebagai pemilik order.
