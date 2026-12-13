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

- Akun demo aktif: `owner@meccastore.test`, `admin@meccastore.test`, `customer.demo@meccastore.test`, `agent.demo@meccastore.test` (semua password `password`).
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
| `masuk.png` | `/login` | publik |
| `daftar.png` | `/register` | publik |
| `lupa-kata-sandi.png` | `/forgot-password` | publik |
| `pesanan-saya.png` | `/orders` | pelanggan |
| `alamat-pengiriman.png` | `/account/addresses` | pelanggan |
| `profil.png` | `/settings/profile` | pelanggan |
| `keamanan-akun.png` | `/settings/security` | pelanggan |
| `program-agen.png` | `/account/agent` | agen |
| `admin-*.png` | `/admin/*` | owner |

Halaman yang belum punya screenshot karena butuh state tambahan: checkout berisi, keranjang berisi, konfirmasi pesanan, pembayaran, tracking, dan form retur. Isi keranjang saat ini masih menunggu tombol **Tambah ke Cart** disambungkan ke aksi server.
