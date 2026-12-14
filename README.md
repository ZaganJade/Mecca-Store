# Mecca Store Marketplace

Website penjualan langsung **Mecca Store** (sebelumnya Danis Boutique). Menggantikan ketergantungan pada Shopee, TikTok, dan Facebook supaya toko memegang sendiri margin dan data pelanggan. Proyek mata kuliah Design Thinking, Kelompok 4.

Dokumen ini pintu masuk proyek: cara menjalankan, akun demo, daftar role, alur belanja, dan **galeri screenshot semua halaman** per role.

---

## Status

Aplikasi sudah berjalan: katalog Eloquent, cart, checkout, order, payment mock, fulfillment, retur, stok, HPP, pricing, agen, promosi, analytics, settings, dan audit log. Perencanaan lengkap tetap menjadi acuan di `_bmad-output/`.

- Readiness gate perencanaan: **PASS** (2026-11-28)
- Implementasi: story Sprint 7–12
- UI: identitas maroon "Maroon Atelier", mobile-first, Plus Jakarta Sans

---

## Stack

Laravel 13 + starter kit React (Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/ui), PHP 8.4, MySQL 8.4 LTS. Queue dan scheduler memakai driver `database`; testing memakai Pest. Payment, ongkir, dan tracking memakai **adapter mock** (AD-11), jadi development tidak butuh akun provider.

Aturan arsitektur utama (lengkap di [ARCHITECTURE-SPINE.md](_bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md)):

- satu folder per modul di `app/Modules/<Modul>/` (AD-9);
- uang disimpan sebagai rupiah integer, waktu UTC (AD-10);
- antar-modul berkomunikasi lewat domain event (AD-12);
- minimal satu Feature test Pest untuk setiap AC (AD-13).

---

## Menjalankan lokal

Prasyarat: PHP 8.4, Composer, Node 20+, MySQL 8.4.

```bash
composer install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env (contoh memakai port 3307)
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Terminal lain untuk aset development:

```bash
npm install
npm run dev        # atau: npm run build
```

Buka `http://localhost:8000`.

### Data demo katalog

`php artisan db:seed --class="Database\Seeders\CatalogDemoSeeder"` mengisi 4 kategori, 14 produk, 34 varian, gambar, dan stok awal.

---

## Akun demo (lokal)

Untuk mencoba semua akun di bawah, jalankan `php artisan migrate --seed` dengan `APP_ENV=local`.

| Role | Email | Password | Masuk ke |
|---|---|---|---|
| Owner | `owner@meccastore.test` | `password` | `/admin/analytics` |
| Admin | `admin@meccastore.test` | `password` | `/admin/analytics` (atau halaman admin pertama yang diizinkan permission) |
| Pelanggan | `customer.demo@meccastore.test` | `password` | dashboard akun `/account` |
| Agen (aktif, level Silver) | `agent.demo@meccastore.test` | `password` | dashboard akun `/account` |
| Pelanggan lama | `test@example.com` | `password` | dashboard akun `/account` |

Setelah login, halaman yang diminta sebelumnya (mis. `/orders`) didahulukan; tanpa itu pengguna diarahkan ke landing perannya.

Jika akun owner atau admin diarahkan ke `/settings/security`, selesaikan aktivasi autentikasi dua faktor sebelum membuka panel.

---

## Role dan batas akses

| Aktor | Akses utama | Batas |
|---|---|---|
| Pengunjung | Katalog, pencarian, detail produk | Tidak melihat data pribadi, order, atau harga agen |
| Pelanggan | Profil, alamat, cart, checkout, payment, order, invoice, tracking, retur milik sendiri | Tidak melihat order pengguna lain atau fungsi admin |
| Agen | Fungsi pelanggan + harga dan minimum order khusus saat status aktif | Status selain active tidak memperoleh harga agen |
| Admin | Produk, inventory, order, fulfillment, retur, promo, pelanggan sesuai permission | Tidak otomatis dapat mengubah role, secret, atau kebijakan owner |
| Owner | Seluruh fungsi bisnis, HPP, pricing, approval agen, analytics, permission, settings, audit | Aksi tetap tunduk pada validasi dan audit |

Sumber: FSD §2.4 dan enum `App\Modules\Identity\Domain\Enums\UserRole` (`customer`, `agent`, `admin`, `owner`).

---

## Alur belanja pelanggan

```text
Katalog → Detail produk → Keranjang → Checkout → Konfirmasi pesanan
   → Instruksi bayar online / pemenuhan COD → Lacak kiriman → Paket diterima
   → Ajukan retur bila memenuhi syarat
```

1. **Pengunjung** membuka katalog dan detail produk tanpa login (`/catalog`, `/products/{slug}`).
2. Tombol **Tambah ke Cart** di detail produk menyimpan SKU terpilih ke keranjang di server (`/cart`). Cart bisa dipakai guest maupun pelanggan; cart guest digabung ke akun saat login/daftar.
3. **Checkout** (`/checkout`): alamat → kurir & metode bayar → ringkasan; total dihitung server.
4. **Konfirmasi** (`/orders/{nomor}/confirmation`): pesanan sudah terbentuk. Untuk pembayaran online, pilih **Bayar sekarang** untuk membuka instruksi pembayaran (`/orders/{nomor}/payment`). Gateway mock menghasilkan nomor virtual account; status lunas diperbarui melalui webhook terverifikasi. Jika memilih COD dan memenuhi syarat, bayar saat paket diterima.
5. **Dashboard akun** (`/account`) merangkum pesanan berjalan, pesanan terbaru, dan pintasan ke pesanan, retur, alamat, program agen, profil, keamanan.
6. **Pesanan** di `/orders`; detail `/orders/{nomor}` memuat status, tombol bayar (bila menunggu pembayaran), lacak pengiriman, invoice, opsi batal.
7. **Tracking** (`/orders/{nomor}/tracking`) menampilkan kurir, resi, dan riwayat perjalanan paket.
8. **Retur**: setelah paket terkirim, ajukan dari detail pesanan (`/orders/{nomor}/returns/create`) dengan bukti foto, lalu ditinjau admin/owner.

### Coba alur dengan data demo

1. Masuk sebagai **Pelanggan Demo**, buka [Dress Batik Parang](http://localhost:8000/products/dress-batik-parang), pilih varian yang tersedia, lalu klik **Tambah ke Cart**. Pastikan produk dan jumlahnya tampil di [keranjang](http://localhost:8000/cart).
2. Buka [checkout](http://localhost:8000/checkout), isi alamat contoh dengan kode pos `40115`, pilih kurir **MOCK-REG** dan pembayaran online. Periksa ringkasan sebelum mengonfirmasi pesanan.
3. Dari konfirmasi, klik **Bayar sekarang** → **Buat instruksi pembayaran**. Ini menampilkan nomor virtual account demo; tidak perlu transfer sungguhan.
4. Untuk melihat tracking dan form retur, lanjutkan pesanan demo mengikuti [panduan status pengiriman](docs/screenshots/README.md#screenshot-setelah-pengiriman), lalu buka kembali pesanan sebagai pelanggan yang membuatnya.

## Alur operasional admin/owner

```text
Katalog & stok → Pesanan masuk → Pembayaran/rekonsiliasi → Fulfillment
   → Retur/refund → Promosi → Analytics & audit
```

- Admin mengerjakan modul sesuai permission yang diberikan owner.
- Owner memegang harga/HPP, margin guard, approval agen, level agen, permission, settings, activity log, dan keputusan opname.

---

## Daftar halaman (route)

### Publik — tanpa login

| Halaman | Route | Screenshot |
|---|---|---|
| Beranda | `/` | `docs/screenshots/beranda.png` |
| Katalog | `/catalog` | `docs/screenshots/katalog.png` |
| Katalog filter kategori | `/catalog?category=dress` | `docs/screenshots/katalog-dress.png` |
| Detail produk | `/products/{slug}` | `docs/screenshots/detail-produk.png` |
| Keranjang (kosong) | `/cart` | `docs/screenshots/keranjang-kosong.png` |
| Keranjang (berisi) | `/cart` | `docs/screenshots/keranjang-berisi.png` |
| Checkout: pengiriman & bayar | `/checkout` | `docs/screenshots/checkout-pengiriman.png` |
| Checkout: ringkasan | `/checkout` | `docs/screenshots/checkout-ringkasan.png` |
| Masuk | `/login` | `docs/screenshots/masuk.png` |
| Daftar | `/register` | `docs/screenshots/daftar.png` |
| Lupa kata sandi | `/forgot-password` | `docs/screenshots/lupa-kata-sandi.png` |

### Pelanggan & agen — login

| Halaman | Route | Role | Screenshot |
|---|---|---|---|
| Akun saya (dashboard) | `/account` | customer, agent | `docs/screenshots/akun-saya.png` |
| Pesanan saya | `/orders` | customer, agent | `docs/screenshots/pesanan-saya.png` |
| Konfirmasi pesanan | `/orders/{nomor}/confirmation` | pemilik order / signed URL | `docs/screenshots/konfirmasi-pesanan.png` |
| Pembayaran | `/orders/{nomor}/payment` | pemilik order / signed URL | `docs/screenshots/pembayaran.png` |
| Detail pesanan | `/orders/{nomor}` | pemilik order | `docs/screenshots/detail-pesanan.png` |
| Lacak pengiriman | `/orders/{nomor}/tracking` | pemilik order / signed URL | `docs/screenshots/tracking.png` |
| Ajukan retur | `/orders/{nomor}/returns/create` | customer, agent | `docs/screenshots/form-retur.png` |
| Alamat pengiriman | `/account/addresses` | customer, agent | `docs/screenshots/alamat-pengiriman.png` |
| Profil | `/settings/profile` | semua login | `docs/screenshots/profil.png` |
| Keamanan akun (konfirmasi sandi) | `/settings/security` | semua login | `docs/screenshots/keamanan-akun.png` |
| Program agen / pengajuan | `/account/agent` | customer, agent | `docs/screenshots/program-agen.png` |

### Admin & owner — `/admin`

| Halaman | Route | Permission | Screenshot |
|---|---|---|---|
| Dashboard analitik | `/admin/analytics` | `analytics.view` | `docs/screenshots/admin-dashboard.png` |
| Sumber campaign | `/admin/analytics/campaign-sources` | `analytics.view` | `docs/screenshots/admin-sumber-campaign.png` |
| Pesanan | `/admin/orders` | `order.manage` | `docs/screenshots/admin-pesanan.png` |
| Retur | `/admin/returns` | `order.manage` | `docs/screenshots/admin-retur.png` |
| Pengiriman | `/admin/fulfillment` | `fulfillment.manage` | `docs/screenshots/admin-pengiriman.png` |
| Pembayaran & rekonsiliasi | `/admin/payments` | `payment.manage` | `docs/screenshots/admin-pembayaran.png` |
| Setoran COD | `/admin/payments/cod-settlements` | `payment.manage` | `docs/screenshots/admin-setoran-cod.png` |
| Refund | `/admin/payments/refunds` | `payment.manage` | `docs/screenshots/admin-refund.png` |
| Produk | `/admin/products` | `catalog.manage` | `docs/screenshots/admin-produk.png` |
| Kategori | `/admin/categories` | `catalog.manage` | `docs/screenshots/admin-kategori.png` |
| Stok | `/admin/inventory` | `inventory.manage` | `docs/screenshots/admin-stok.png` |
| Stok menipis | `/admin/inventory/low-stock` | `inventory.manage` | `docs/screenshots/admin-stok-menipis.png` |
| Mutasi stok | `/admin/inventory/movements` | `inventory.manage` | `docs/screenshots/admin-mutasi-stok.png` |
| Stock opname | `/admin/inventory/opnames` | `inventory.manage` | `docs/screenshots/admin-stock-opname.png` |
| Pelanggan | `/admin/customers` | `customer.manage` | `docs/screenshots/admin-pelanggan.png` |
| Agen | `/admin/agents` | `customer.manage` | `docs/screenshots/admin-agen.png` |
| Level agen | `/admin/agent-levels` | `customer.manage` + owner | `docs/screenshots/admin-level-agen.png` |
| Campaign | `/admin/campaigns` | `promotion.manage` | `docs/screenshots/admin-campaign.png` |
| Voucher | `/admin/vouchers` | `promotion.manage` | `docs/screenshots/admin-voucher.png` |
| Harga retail & agen | `/admin/pricing/prices` | owner | `docs/screenshots/admin-harga.png` |
| Simulator margin | `/admin/pricing/simulator` | owner | `docs/screenshots/admin-simulator-margin.png` |
| HPP per SKU | `/admin/hpp` | owner | `docs/screenshots/admin-hpp.png` |
| Pengaturan toko | `/admin/settings` | owner | `docs/screenshots/admin-pengaturan.png` |
| Permission admin | `/admin/permissions` | owner | `docs/screenshots/admin-permission.png` |
| Activity log | `/admin/activity-log` | owner | `docs/screenshots/admin-activity-log.png` |
| Kegagalan job | `/admin/job-failures` | owner | `docs/screenshots/admin-job-failures.png` |

<!--PART3-->

---

## Galeri screenshot

Diambil pada viewport desktop 1440×900, full page, memakai data demo. Semua gambar ada di `docs/screenshots/`.

### Publik

**Beranda** — `/`
<img src="docs/screenshots/beranda.png" alt="Beranda Mecca Store" width="820" />

**Katalog** — `/catalog`
<img src="docs/screenshots/katalog.png" alt="Katalog Mecca Store" width="820" />

**Katalog filter Dress** — `/catalog?category=dress`
<img src="docs/screenshots/katalog-dress.png" alt="Katalog filter kategori Dress" width="820" />

**Detail produk** — `/products/dress-batik-parang`
<img src="docs/screenshots/detail-produk.png" alt="Detail produk Dress Batik Parang" width="820" />

**Keranjang kosong** — `/cart`
<img src="docs/screenshots/keranjang-kosong.png" alt="Keranjang kosong" width="820" />

**Keranjang berisi** — `/cart`
<img src="docs/screenshots/keranjang-berisi.png" alt="Keranjang berisi dua produk" width="820" />

**Checkout: pengiriman & pembayaran** — `/checkout`
<img src="docs/screenshots/checkout-pengiriman.png" alt="Checkout langkah pengiriman dan pembayaran" width="820" />

**Checkout: ringkasan** — `/checkout`
<img src="docs/screenshots/checkout-ringkasan.png" alt="Checkout langkah ringkasan" width="820" />

**Masuk** — `/login`
<img src="docs/screenshots/masuk.png" alt="Halaman masuk" width="820" />

**Daftar** — `/register`
<img src="docs/screenshots/daftar.png" alt="Halaman daftar akun" width="820" />

**Lupa kata sandi** — `/forgot-password`
<img src="docs/screenshots/lupa-kata-sandi.png" alt="Lupa kata sandi" width="820" />

### Pelanggan

**Akun saya** — `/account`
<img src="docs/screenshots/akun-saya.png" alt="Dashboard akun pelanggan" width="820" />

**Konfirmasi pesanan** — `/orders/{nomor}/confirmation`
<img src="docs/screenshots/konfirmasi-pesanan.png" alt="Konfirmasi pesanan" width="820" />

**Pembayaran** — `/orders/{nomor}/payment`
<img src="docs/screenshots/pembayaran.png" alt="Instruksi pembayaran virtual account" width="820" />

**Pesanan saya** — `/orders`
<img src="docs/screenshots/pesanan-saya.png" alt="Pesanan saya" width="820" />

**Detail pesanan** — `/orders/{nomor}`
<img src="docs/screenshots/detail-pesanan.png" alt="Detail pesanan terkirim" width="820" />

**Lacak pengiriman** — `/orders/{nomor}/tracking`
<img src="docs/screenshots/tracking.png" alt="Lacak pengiriman" width="820" />

**Ajukan retur** — `/orders/{nomor}/returns/create`
<img src="docs/screenshots/form-retur.png" alt="Form pengajuan retur" width="820" />

**Alamat pengiriman** — `/account/addresses`
<img src="docs/screenshots/alamat-pengiriman.png" alt="Alamat pengiriman" width="820" />

**Profil** — `/settings/profile`
<img src="docs/screenshots/profil.png" alt="Profil pengguna" width="820" />

**Keamanan akun** — `/settings/security` (meminta konfirmasi sandi)
<img src="docs/screenshots/keamanan-akun.png" alt="Keamanan akun" width="820" />

### Agen

**Program agen** — `/account/agent`
<img src="docs/screenshots/program-agen.png" alt="Program agen" width="820" />

<!--PART4-->

### Admin & Owner

**Dashboard analitik** — `/admin/analytics`
<img src="docs/screenshots/admin-dashboard.png" alt="Dashboard analitik" width="820" />

**Sumber campaign** — `/admin/analytics/campaign-sources`
<img src="docs/screenshots/admin-sumber-campaign.png" alt="Sumber campaign" width="820" />

**Pesanan** — `/admin/orders`
<img src="docs/screenshots/admin-pesanan.png" alt="Pesanan admin" width="820" />

**Retur** — `/admin/returns`
<img src="docs/screenshots/admin-retur.png" alt="Review retur" width="820" />

**Pengiriman** — `/admin/fulfillment`
<img src="docs/screenshots/admin-pengiriman.png" alt="Fulfillment pengiriman" width="820" />

**Pembayaran & rekonsiliasi** — `/admin/payments`
<img src="docs/screenshots/admin-pembayaran.png" alt="Pembayaran dan rekonsiliasi" width="820" />

**Setoran COD** — `/admin/payments/cod-settlements`
<img src="docs/screenshots/admin-setoran-cod.png" alt="Setoran COD" width="820" />

**Refund** — `/admin/payments/refunds`
<img src="docs/screenshots/admin-refund.png" alt="Refund" width="820" />

**Produk** — `/admin/products`
<img src="docs/screenshots/admin-produk.png" alt="Produk admin" width="820" />

**Kategori** — `/admin/categories`
<img src="docs/screenshots/admin-kategori.png" alt="Kategori admin" width="820" />

**Stok** — `/admin/inventory`
<img src="docs/screenshots/admin-stok.png" alt="Stok per SKU" width="820" />

**Stok menipis** — `/admin/inventory/low-stock`
<img src="docs/screenshots/admin-stok-menipis.png" alt="Stok menipis" width="820" />

**Mutasi stok** — `/admin/inventory/movements`
<img src="docs/screenshots/admin-mutasi-stok.png" alt="Mutasi stok" width="820" />

**Stock opname** — `/admin/inventory/opnames`
<img src="docs/screenshots/admin-stock-opname.png" alt="Stock opname" width="820" />

**Pelanggan** — `/admin/customers`
<img src="docs/screenshots/admin-pelanggan.png" alt="Pelanggan admin" width="820" />

**Agen** — `/admin/agents`
<img src="docs/screenshots/admin-agen.png" alt="Agen admin" width="820" />

**Level agen** — `/admin/agent-levels`
<img src="docs/screenshots/admin-level-agen.png" alt="Level agen" width="820" />

**Campaign** — `/admin/campaigns`
<img src="docs/screenshots/admin-campaign.png" alt="Campaign" width="820" />

**Voucher** — `/admin/vouchers`
<img src="docs/screenshots/admin-voucher.png" alt="Voucher" width="820" />

**Harga retail & agen** — `/admin/pricing/prices`
<img src="docs/screenshots/admin-harga.png" alt="Harga retail dan agen" width="820" />

**Simulator margin** — `/admin/pricing/simulator`
<img src="docs/screenshots/admin-simulator-margin.png" alt="Simulator margin" width="820" />

**HPP per SKU** — `/admin/hpp`
<img src="docs/screenshots/admin-hpp.png" alt="HPP per SKU" width="820" />

**Pengaturan toko** — `/admin/settings`
<img src="docs/screenshots/admin-pengaturan.png" alt="Pengaturan toko" width="820" />

**Permission admin** — `/admin/permissions`
<img src="docs/screenshots/admin-permission.png" alt="Permission admin" width="820" />

**Activity log** — `/admin/activity-log`
<img src="docs/screenshots/admin-activity-log.png" alt="Activity log" width="820" />

**Kegagalan job** — `/admin/job-failures`
<img src="docs/screenshots/admin-job-failures.png" alt="Kegagalan job" width="820" />

<!--PART5-->

---

## Struktur modul

```text
app/Modules/
  Administration/  settings, activity log, job failure, audit
  Analytics/       dashboard KPI, campaign source, ekspor laporan
  Catalog/         kategori, produk, varian/SKU, media, katalog publik
  Checkout/        cart, checkout, ongkir, COD, payment inline
  Customer/        alamat, pelanggan, agen, level agen
  Identity/        auth, role, permission, TOTP, passkey, sesi
  Inventory/       saldo, movement, opname, low stock
  Order/           state machine order, invoice, pembatalan, retur
  Payment/         gateway mock, webhook, rekonsiliasi, COD settlement, refund
  Pricing/         HPP, price list, simulator, margin guard
  Promotion/       voucher, campaign, atribusi
  Shipping/        fulfillment, tracking
```

Storefront ada di `resources/js/pages/storefront/`, admin di `resources/js/pages/admin/`, layout di `resources/js/layouts/`.

## Testing

```bash
php artisan test
npm run types:check
npm run check
```

Provider selalu lewat driver `mock` atau `Http::fake()`; tidak ada panggilan jaringan nyata di test.

## Dokumen perencanaan

- `FSD_Kelompok4.pdf` — requirement bisnis
- `_bmad-output/planning-artifacts/prds/.../prd.md` — PRD + nilai kebijakan (§12A)
- `_bmad-output/planning-artifacts/architecture/.../ARCHITECTURE-SPINE.md` — aturan AD-1..AD-14
- `_bmad-output/implementation-artifacts/stories/` — AC, tasks, DoD per story

## Tim

| Nama | Domain |
|---|---|
| Alan | Tech lead & platform: scaffold, CI, queue, settings, ongkir, rekonsiliasi, security, deployment |
| Vito | Catalog & inventory: admin produk/SKU, stok, COD, opname, inspeksi retur, ekspor |
| Faza | Cart, checkout & promo: katalog publik, cart, checkout, pricing, voucher |
| Sukma | Auth, payment & fulfillment: login, TOTP, payment, webhook, fulfillment, tracking, refund |
| Fernandito | Order, pricing & agen: profil, detail produk, order, invoice, HPP, profit, agen, dashboard |

---

## Regenerasi screenshot

Galeri dibuat otomatis dengan Playwright memakai data demo. Lihat skrip di `docs/screenshots/README.md` untuk perintah dan daftar halaman.




