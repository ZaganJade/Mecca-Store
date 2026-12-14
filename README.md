# Mecca Store Marketplace

Website penjualan langsung **Mecca Store** (sebelumnya Danis Boutique). Menggantikan ketergantungan pada Shopee, TikTok, dan Facebook supaya toko memegang sendiri margin dan data pelanggan. Proyek mata kuliah Design Thinking, Kelompok 4.

Dokumen ini pintu masuk proyek: fitur, cara menjalankan, akun demo, role, alur, daftar halaman, dan **galeri screenshot** per role.

---

## Status

- Aplikasi berjalan end-to-end untuk pengunjung, pelanggan, agen, admin, dan owner: katalog, keranjang, checkout, pembayaran mock, order, fulfillment, tracking, retur & refund, stok, HPP & harga, agen, promosi, analytics, pengaturan, konten toko, integrasi, dan activity log.
- 56 dari 57 story berstatus `done` di [`sprint-status.yaml`](_bmad-output/implementation-artifacts/sprint-status.yaml); story 0-1 (scaffold proyek & CI) masih `in-progress`.
- Readiness gate perencanaan: **PASS** (2026-11-28). Perencanaan lengkap tetap menjadi acuan di `_bmad-output/`.
- UI: identitas maroon "Maroon Atelier", mobile-first, Plus Jakarta Sans, mode terang dan gelap.

---

## Fitur utama

**Storefront dan akun pelanggan**

- Katalog dengan pencarian, filter kategori, ukuran, warna, dan rentang harga, serta urutan. Kriteria terakhir tersimpan di sesi dan bisa dilanjutkan.
- Detail produk dengan pilihan varian dan jumlah.
- Keranjang untuk tamu maupun akun (digabung saat login). Agen aktif otomatis melihat harga agen dan aturan minimum order levelnya.
- Checkout tiga langkah (alamat → kurir & pembayaran → ringkasan) dengan voucher, ongkir, dan total yang dihitung server. COD tersedia bila area, nilai order, dan riwayat gagal COD memenuhi syarat.
- Pembayaran online lewat gateway mock (virtual account), invoice, tracking kiriman, dan tautan lacak ke situs kurir.
- Retur dengan bukti foto, lalu inspeksi, refund, atau penggantian.
- Email notifikasi untuk pesanan dibuat, dibayar, dibatalkan, dan perubahan status kiriman.
- Dashboard akun, alamat, pengajuan program agen beserta riwayat status, profil, keamanan (TOTP, passkey), dan tampilan.
- Halaman konten toko di footer: tentang kami, kebijakan pengiriman, kebijakan retur, kebijakan privasi.

**Operasional admin** (sesuai permission dari owner)

- Order: daftar, detail, hold/release dengan alasan, pembatalan.
- Fulfillment: kemas, label & resi (termasuk resi manual), serah ke kurir, hasil pengantaran.
- Pembayaran: rekonsiliasi provider, setoran dan selisih COD, refund dengan approval.
- Katalog: kategori, produk, varian/SKU, media.
- Stok: saldo per SKU, penerimaan barang, mutasi, stok menipis, stock opname.
- Pelanggan: catatan layanan, status akun (aktif/nonaktif), ringkasan retur dan COD gagal; daftar dan detail agen.
- Promosi: campaign (publikasi sosial atau manual) dan voucher, dengan peringatan bila periode voucher tumpang tindih.
- Analytics: dashboard KPI, sumber campaign, ekspor laporan.

**Khusus owner**

- Harga retail & agen, HPP per SKU, simulator margin, dan margin guard.
- Keputusan pengajuan agen, level agen, aturan minimum order, dan keputusan stock opname.
- Pengaturan toko (nilai kebijakan PRD §12A), integrasi provider, konten toko, pengguna internal (admin/owner), dan permission admin.
- Activity log append-only dan pemantauan kegagalan job.

---

## Stack

Laravel 13 + starter kit React (Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/ui, Vite+), PHP 8.4, MySQL 8.4 LTS. Autentikasi memakai Fortify (TOTP) dan Laravel Passkeys; route helper TypeScript dibuat Wayfinder. Queue, scheduler, cache, dan session memakai driver `database`; testing memakai Pest. Payment, ongkir, tracking, dan pemindai bukti retur memakai **driver mock**, email memakai driver `log` (AD-11), jadi development tidak butuh akun provider.

Aturan arsitektur utama (lengkap di [ARCHITECTURE-SPINE.md](_bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md)):

- satu folder per modul di `app/Modules/<Modul>/`; modul lain hanya memanggil `Contracts/` milik pemilik (AD-9);
- transisi status hanya lewat `Actions/` pemilik, di dalam transaksi DB (AD-2);
- uang disimpan sebagai rupiah integer, waktu disimpan UTC dan tampil Asia/Jakarta; React tidak menghitung harga (AD-10);
- provider lewat port dengan driver `mock` (AD-4, AD-11);
- efek sekunder lewat domain event dan listener queue (AD-12);
- minimal satu Feature test Pest untuk setiap AC (AD-13).

---

## Menjalankan lokal

Prasyarat: PHP 8.4 (ekstensi `pdo_mysql`, `intl`, `mbstring`, `zip`, `fileinfo`), Composer, Node 22, MySQL 8.4.

```bash
composer install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env (default: database mecca_app di 127.0.0.1:3306)
php artisan migrate --seed
php artisan storage:link
npm install
composer dev
```

`composer dev` menjalankan `php artisan dev`: server (`php artisan serve`), queue (`queue:listen`), dan Vite sekaligus. Buka `http://localhost:8000`.

Job terjadwal (reservasi dan pembayaran kedaluwarsa, polling tracking, stok menipis, rekonsiliasi, backup) butuh scheduler di terminal lain:

```bash
php artisan schedule:work
```

Alternatif singkat: `composer setup` menjalankan install, membuat `.env`, key, migrate (tanpa seed), `npm install`, dan build. Setelah itu jalankan `php artisan db:seed`.

### Data demo

`php artisan migrate --seed` menjalankan seeder berikut:

| Seeder | Isi |
|---|---|
| `SettingsSeeder` | Nilai kebijakan dev dari PRD §12A: COD, ongkir mock, margin, retur, keamanan, upload |
| `ContentPageSeeder` | 4 halaman konten: tentang kami, kebijakan pengiriman, retur, privasi |
| `AgentLevelSeeder` | Level agen Silver (diskon 15%, min. 6 pcs) dan Gold (diskon 25%, min. 12 pcs) |
| `InternalUsersSeeder` | Akun owner dan admin demo (hanya `APP_ENV` local/testing) |
| `CatalogDemoSeeder` | 4 kategori, 14 produk, 34 varian, gambar, dan stok awal (hanya `APP_ENV=local`) |

Saat `APP_ENV=local`, seeder juga membuat akun demo pelanggan dan agen. Katalog demo bisa diisi ulang dengan `php artisan db:seed --class="Database\Seeders\CatalogDemoSeeder"`.

### Variabel lingkungan penting

| Variabel | Default | Fungsi |
|---|---|---|
| `DB_*` | `mecca_app` di `127.0.0.1:3306` | Koneksi MySQL |
| `SESSION_LIFETIME` | `120` | Batas idle sesi (menit) |
| `SESSION_ABSOLUTE_LIFETIME` | `720` | Batas absolut sesi sejak login (menit) |
| `QUEUE_CONNECTION` | `database` | Queue untuk listener dan job |
| `MAIL_MAILER` | `log` | Email (notifikasi order, reset kata sandi) ditulis ke `storage/logs/laravel.log` |
| `PAYMENT_MOCK_WEBHOOK_SECRET` | kosong | Wajib diisi untuk menerima webhook payment mock bertanda tangan |
| `SHIPPING_DRIVER`, `EVIDENCE_SCANNER_DRIVER` | `mock` | Driver ongkir/tracking dan pemindai bukti retur |
| `SOCIAL_PUBLISHER_TOKEN` | kosong | Publikasi campaign otomatis; kosong berarti publikasi manual |
| `BACKUP_DISK`, `BACKUP_RETENTION_DAYS`, `BACKUP_ENCRYPTION_KEY` | `backups`, `14`, kosong | Backup database terenkripsi (`backup:run`) |
| `TRUSTED_PROXIES` | kosong | IP/CIDR reverse proxy di production |

Secret hanya disimpan di `.env` atau environment server. Repo ini **public**: jangan commit kredensial, data pelanggan, atau email pribadi.

---

## Akun demo (lokal)

Dibuat oleh `php artisan migrate --seed` dengan `APP_ENV=local`.

| Role | Email | Password | Masuk ke |
|---|---|---|---|
| Owner | `owner@meccastore.test` | `password` | `/admin/analytics` |
| Admin | `admin@meccastore.test` | `password` | `/admin/analytics` (atau halaman admin pertama yang diizinkan permission) |
| Pelanggan | `customer.demo@meccastore.test` | `password` | dashboard akun `/account` |
| Agen (aktif, level Silver) | `agent.demo@meccastore.test` | `password` | dashboard akun `/account` |
| Pelanggan lama | `test@example.com` | `password` | dashboard akun `/account` |

- Setelah login, halaman yang diminta sebelumnya (mis. `/orders`) didahulukan; tanpa itu pengguna diarahkan ke landing perannya.
- Owner dan admin wajib TOTP (setting `security.totp_roles`). Login pertama diarahkan ke `/settings/security` untuk aktivasi autentikasi dua faktor sebelum panel admin bisa dibuka.
- Di luar lokal, akun internal dibuat owner di `/admin/users` atau lewat `php artisan identity:create-internal-user`.

---

## Role dan batas akses

| Aktor | Akses utama | Batas |
|---|---|---|
| Pengunjung | Katalog, filter, detail produk, keranjang tamu, checkout, halaman konten | Tidak melihat data pribadi, order orang lain, atau harga agen |
| Pelanggan | Akun, alamat, keranjang, checkout, pembayaran, order, invoice, tracking, retur milik sendiri, pengajuan agen | Tidak melihat order pengguna lain atau fungsi admin |
| Agen | Fungsi pelanggan + harga agen dan minimum order sesuai level saat status aktif | Status selain active tidak memperoleh harga agen; voucher tidak berlaku untuk checkout agen |
| Admin | Modul operasional sesuai permission: `analytics.view`, `order.manage`, `fulfillment.manage`, `payment.manage`, `catalog.manage`, `inventory.manage`, `customer.manage`, `promotion.manage` | Tidak dapat mengubah harga/HPP, keputusan agen dan opname, pengaturan, integrasi, konten, pengguna internal, atau permission |
| Owner | Seluruh fungsi admin + harga & HPP, keputusan agen dan opname, pengaturan, integrasi, konten toko, pengguna internal, permission, activity log, kegagalan job | Aksi tetap tunduk pada validasi dan tercatat di activity log |

Sumber: FSD §2.4, enum `App\Modules\Identity\Domain\Enums\UserRole` (`customer`, `agent`, `admin`, `owner`), dan gate `access-admin` / `owner-only`.

---

## Alur belanja pelanggan

```text
Katalog (cari & filter) → Detail produk → Keranjang → Checkout → Konfirmasi pesanan
   → Bayar online (virtual account mock) / COD → Lacak kiriman → Paket diterima
   → Ajukan retur bila memenuhi syarat
```

1. **Pengunjung** membuka katalog (`/catalog`): cari nama produk, buka panel **Filter** untuk kategori, ukuran, warna, dan rentang harga, lalu atur urutan. Kriteria terakhir tersimpan dan bisa dibuka lagi lewat **Lanjutkan pencarian terakhir**. Detail produk ada di `/products/{slug}`.
2. **Tambah ke Cart** menyimpan SKU dan jumlah ke keranjang di server (`/cart`). Keranjang tamu digabung ke akun saat login atau daftar. Agen aktif melihat harga agen, level, dan minimum order di keranjang.
3. **Checkout** (`/checkout`): alamat → kurir & metode bayar → ringkasan dengan voucher. Semua total dihitung server.
4. **Konfirmasi** (`/orders/{nomor}/confirmation`): pesanan sudah terbentuk. Untuk pembayaran online, pilih **Bayar sekarang** untuk membuka instruksi pembayaran (`/orders/{nomor}/payment`). Gateway mock menghasilkan nomor virtual account; status lunas diperbarui melalui webhook terverifikasi. Pembayaran yang lewat batas waktu kedaluwarsa otomatis. Untuk COD, bayar saat paket diterima.
5. **Dashboard akun** (`/account`) merangkum pesanan berjalan, pesanan terbaru, dan pintasan ke pesanan, retur, alamat, program agen, profil, dan keamanan.
6. **Pesanan** ada di `/orders`. Detail `/orders/{nomor}` memuat status, tombol bayar (bila menunggu pembayaran), lacak pengiriman, invoice (`/orders/{nomor}/invoice`), dan opsi batal.
7. **Tracking** (`/orders/{nomor}/tracking`) menampilkan kurir, resi, dan riwayat perjalanan paket. Tautan **Lacak di situs kurir** muncul bila owner mengisi setting `shipping.tracking_urls`.
8. **Retur**: setelah paket terkirim, ajukan dari detail pesanan (`/orders/{nomor}/returns/create`) dengan bukti foto, lalu pantau di `/returns`. Admin/owner meninjau, menginspeksi, lalu memproses refund atau penggantian.

### Coba alur dengan data demo

1. Masuk sebagai **Pelanggan Demo**, buka [Dress Batik Parang](http://localhost:8000/products/dress-batik-parang), pilih varian yang tersedia, lalu klik **Tambah ke Cart**. Pastikan produk dan jumlahnya tampil di [keranjang](http://localhost:8000/cart).
2. Buka [checkout](http://localhost:8000/checkout), isi alamat contoh dengan kode pos `40115`, pilih kurir **MOCK-REG** dan pembayaran online. Periksa ringkasan sebelum mengonfirmasi pesanan. Untuk mencoba COD, pakai kode pos `60243` (area COD demo); nilai order maksimal Rp1.500.000.
3. Dari konfirmasi, klik **Bayar sekarang** → **Buat instruksi pembayaran**. Ini menampilkan nomor virtual account demo; tidak perlu transfer sungguhan.
4. Untuk melihat tracking dan form retur, lanjutkan pesanan demo mengikuti [panduan status pengiriman](docs/screenshots/README.md#screenshot-setelah-pengiriman), lalu buka kembali pesanan sebagai pelanggan yang membuatnya.

## Alur operasional admin/owner

```text
Katalog & harga → Stok (penerimaan, opname) → Order masuk → Pembayaran/rekonsiliasi
   → Fulfillment (label, resi, serah kurir) → Retur/refund → Promosi → Analytics & audit
```

- Admin mengerjakan modul sesuai permission yang diberikan owner di `/admin/permissions`.
- Aksi kritis (hold/release dan batal order, refund, ubah status akun, perubahan harga, pengaturan, integrasi, konten, pengguna internal) meminta konfirmasi, alasan bila diwajibkan, dan tercatat di activity log.
- Owner memegang harga/HPP, margin guard, keputusan dan level agen, keputusan opname, pengaturan, integrasi, konten toko, pengguna internal, dan permission.

---

## Daftar halaman (route)

### Publik — tanpa login

| Halaman | Route | Screenshot |
|---|---|---|
| Beranda | `/` | `docs/screenshots/beranda.png` |
| Katalog (cari, filter, urutkan) | `/catalog` | `docs/screenshots/katalog.png` |
| Katalog filter kategori | `/catalog?category=dress` | `docs/screenshots/katalog-dress.png` |
| Detail produk | `/products/{slug}` | `docs/screenshots/detail-produk.png` |
| Keranjang (kosong) | `/cart` | `docs/screenshots/keranjang-kosong.png` |
| Keranjang (berisi) | `/cart` | `docs/screenshots/keranjang-berisi.png` |
| Checkout: pengiriman & bayar | `/checkout` | `docs/screenshots/checkout-pengiriman.png` |
| Checkout: ringkasan | `/checkout` | `docs/screenshots/checkout-ringkasan.png` |
| Opsi pembayaran (cek kelayakan COD) | `/checkout/cod` | — |
| Halaman konten toko | `/pages/{slug}` | `docs/screenshots/halaman-konten.png` |
| Masuk | `/login` | `docs/screenshots/masuk.png` |
| Daftar | `/register` | `docs/screenshots/daftar.png` |
| Lupa kata sandi | `/forgot-password` | `docs/screenshots/lupa-kata-sandi.png` |
| Atur ulang kata sandi | `/reset-password/{token}` | — |
| Verifikasi dua langkah | `/two-factor-challenge` | — |

### Pelanggan & agen — login

| Halaman | Route | Akses | Screenshot |
|---|---|---|---|
| Akun saya (dashboard) | `/account` | customer, agent | `docs/screenshots/akun-saya.png` |
| Pesanan saya | `/orders` | login | `docs/screenshots/pesanan-saya.png` |
| Konfirmasi pesanan | `/orders/{nomor}/confirmation` | pemilik order / signed URL | `docs/screenshots/konfirmasi-pesanan.png` |
| Pembayaran | `/orders/{nomor}/payment` | pemilik order / signed URL | `docs/screenshots/pembayaran.png` |
| Detail pesanan | `/orders/{nomor}` | pemilik order | `docs/screenshots/detail-pesanan.png` |
| Invoice | `/orders/{nomor}/invoice` | pemilik order / signed URL | — |
| Lacak pengiriman | `/orders/{nomor}/tracking` | pemilik order / signed URL | `docs/screenshots/tracking.png` |
| Ajukan retur | `/orders/{nomor}/returns/create` | customer, agent | `docs/screenshots/form-retur.png` |
| Retur saya | `/returns` | customer, agent | `docs/screenshots/retur-saya.png` |
| Detail retur | `/returns/{id}` | pemilik retur | — |
| Alamat pengiriman | `/account/addresses` | customer, agent | `docs/screenshots/alamat-pengiriman.png` |
| Program agen / pengajuan | `/account/agent` | customer, agent | `docs/screenshots/program-agen.png` |
| Profil | `/settings/profile` | semua login | `docs/screenshots/profil.png` |
| Keamanan akun (konfirmasi sandi) | `/settings/security` | semua login | `docs/screenshots/keamanan-akun.png` |
| Tampilan (tema) | `/settings/appearance` | semua login | — |

### Admin & owner — `/admin`

| Halaman | Route | Permission | Screenshot |
|---|---|---|---|
| Dashboard analitik | `/admin/analytics` | `analytics.view` | `docs/screenshots/admin-dashboard.png` |
| Sumber campaign | `/admin/analytics/campaign-sources` | `analytics.view` | `docs/screenshots/admin-sumber-campaign.png` |
| Ekspor laporan | `/admin/analytics/exports` | `analytics.view` | `docs/screenshots/admin-ekspor-laporan.png` |
| Order | `/admin/orders` | `order.manage` | `docs/screenshots/admin-pesanan.png` |
| Detail order (hold/release, batal) | `/admin/orders/{nomor}` | `order.manage` | — |
| Retur | `/admin/returns`, `/admin/returns/{id}` | `order.manage` | `docs/screenshots/admin-retur.png` |
| Pengiriman | `/admin/fulfillment` | `fulfillment.manage` | `docs/screenshots/admin-pengiriman.png` |
| Label pengiriman | `/admin/shipping/labels/{awb}` | `fulfillment.manage` | — |
| Pembayaran & rekonsiliasi | `/admin/payments` | `payment.manage` | `docs/screenshots/admin-pembayaran.png` |
| Setoran COD | `/admin/payments/cod-settlements` | `payment.manage` | `docs/screenshots/admin-setoran-cod.png` |
| Refund | `/admin/payments/refunds` | `payment.manage` | `docs/screenshots/admin-refund.png` |
| Produk | `/admin/products` (+ `/create`, `/{id}/edit`, `/{id}/manage`) | `catalog.manage` | `docs/screenshots/admin-produk.png` |
| Kategori | `/admin/categories` (+ `/create`, `/{id}/edit`) | `catalog.manage` | `docs/screenshots/admin-kategori.png` |
| Stok & penerimaan barang | `/admin/inventory` | `inventory.manage` | `docs/screenshots/admin-stok.png` |
| Stok menipis | `/admin/inventory/low-stock` | `inventory.manage` | `docs/screenshots/admin-stok-menipis.png` |
| Mutasi stok | `/admin/inventory/movements` | `inventory.manage` | `docs/screenshots/admin-mutasi-stok.png` |
| Stock opname | `/admin/inventory/opnames` (+ `/create`, `/{id}`) | `inventory.manage`; keputusan owner | `docs/screenshots/admin-stock-opname.png` |
| Pelanggan | `/admin/customers` | `customer.manage` | `docs/screenshots/admin-pelanggan.png` |
| Detail pelanggan (status akun, catatan, ringkasan layanan) | `/admin/customers/{id}` | `customer.manage` | — |
| Agen | `/admin/agents`, `/admin/agents/{id}` | `customer.manage`; keputusan owner | `docs/screenshots/admin-agen.png` |
| Level agen | `/admin/agent-levels` | `customer.manage` + owner | `docs/screenshots/admin-level-agen.png` |
| Campaign | `/admin/campaigns` | `promotion.manage` | `docs/screenshots/admin-campaign.png` |
| Voucher | `/admin/vouchers` (+ `/{id}/edit`) | `promotion.manage` | `docs/screenshots/admin-voucher.png` |
| Harga retail & agen | `/admin/pricing/prices` (+ `/{varian}`) | owner | `docs/screenshots/admin-harga.png` |
| Simulator margin | `/admin/pricing/simulator` | owner | `docs/screenshots/admin-simulator-margin.png` |
| HPP per SKU | `/admin/hpp` (+ `/{varian}`) | owner | `docs/screenshots/admin-hpp.png` |
| Pengaturan toko | `/admin/settings` | owner | `docs/screenshots/admin-pengaturan.png` |
| Integrasi provider | `/admin/integrations` | owner | `docs/screenshots/admin-integrasi.png` |
| Konten toko | `/admin/content` | owner | `docs/screenshots/admin-konten.png` |
| Pengguna internal | `/admin/users` | owner | `docs/screenshots/admin-pengguna-internal.png` |
| Permission admin | `/admin/permissions` | owner | `docs/screenshots/admin-permission.png` |
| Log aktivitas | `/admin/activity-log` | owner | `docs/screenshots/admin-activity-log.png` |
| Kegagalan job | `/admin/job-failures` | owner | `docs/screenshots/admin-job-failures.png` |

`/admin` dan `/dashboard` mengarahkan pengguna ke landing sesuai perannya.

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

**Halaman konten toko** — `/pages/kebijakan-retur`
<img src="docs/screenshots/halaman-konten.png" alt="Halaman konten kebijakan retur" width="820" />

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

**Retur saya** — `/returns`
<img src="docs/screenshots/retur-saya.png" alt="Daftar retur pelanggan" width="820" />

**Alamat pengiriman** — `/account/addresses`
<img src="docs/screenshots/alamat-pengiriman.png" alt="Alamat pengiriman" width="820" />

**Profil** — `/settings/profile`
<img src="docs/screenshots/profil.png" alt="Profil pengguna" width="820" />

**Keamanan akun** — `/settings/security` (meminta konfirmasi sandi)
<img src="docs/screenshots/keamanan-akun.png" alt="Keamanan akun" width="820" />

### Agen

**Program agen** — `/account/agent`
<img src="docs/screenshots/program-agen.png" alt="Program agen" width="820" />

### Admin & Owner

**Dashboard analitik** — `/admin/analytics`
<img src="docs/screenshots/admin-dashboard.png" alt="Dashboard analitik" width="820" />

**Sumber campaign** — `/admin/analytics/campaign-sources`
<img src="docs/screenshots/admin-sumber-campaign.png" alt="Sumber campaign" width="820" />

**Ekspor laporan** — `/admin/analytics/exports`
<img src="docs/screenshots/admin-ekspor-laporan.png" alt="Ekspor laporan" width="820" />

**Order** — `/admin/orders`
<img src="docs/screenshots/admin-pesanan.png" alt="Order admin" width="820" />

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

**Stok & penerimaan barang** — `/admin/inventory`
<img src="docs/screenshots/admin-stok.png" alt="Stok per SKU dan form penerimaan barang" width="820" />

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

**Integrasi provider** — `/admin/integrations`
<img src="docs/screenshots/admin-integrasi.png" alt="Integrasi provider dengan secret termask" width="820" />

**Konten toko** — `/admin/content`
<img src="docs/screenshots/admin-konten.png" alt="Konten toko" width="820" />

**Pengguna internal** — `/admin/users`
<img src="docs/screenshots/admin-pengguna-internal.png" alt="Pengguna internal" width="820" />

**Permission admin** — `/admin/permissions`
<img src="docs/screenshots/admin-permission.png" alt="Permission admin" width="820" />

**Log aktivitas** — `/admin/activity-log`
<img src="docs/screenshots/admin-activity-log.png" alt="Log aktivitas" width="820" />

**Kegagalan job** — `/admin/job-failures`
<img src="docs/screenshots/admin-job-failures.png" alt="Kegagalan job" width="820" />

---

## Struktur kode

```text
app/Modules/
  Administration/  pengaturan toko, konten toko, integrasi provider, activity log, kegagalan job
  Analytics/       dashboard KPI, sumber campaign, ekspor laporan
  Catalog/         kategori, produk, varian/SKU, media, katalog publik & filter
  Checkout/        keranjang (tamu & akun), checkout, ongkir, kelayakan COD, harga agen
  Customer/        alamat, pelanggan, catatan layanan, agen, level & riwayat status agen
  Identity/        auth, role & permission, TOTP, passkey, sesi, status akun, pengguna internal
  Inventory/       saldo stok, reservasi, penerimaan barang, mutasi, opname, stok menipis
  Notification/    email pesanan, status kiriman, peringatan stok menipis
  Order/           state machine order, hold/release, pembatalan, invoice
  Payment/         gateway mock, webhook, rekonsiliasi, setoran COD, refund
  Pricing/         HPP, harga retail & agen, simulator, margin guard, profit snapshot
  Promotion/       voucher, campaign, publikasi sosial, atribusi
  Return/          pengajuan retur, inspeksi, penggantian, kedaluwarsa
  Shipping/        fulfillment, label & resi, serah kurir, tracking
```

Setiap modul memakai pola `{Domain, Actions, Contracts, Infrastructure, Http, Jobs, Listeners}`. Halaman storefront ada di `resources/js/pages/storefront/`, admin di `resources/js/pages/admin/`, tipe props di `resources/js/types/`, layout di `resources/js/layouts/`. Route dipisah per modul di `routes/` (webhook provider di `routes/webhooks.php`).

### Provider dan integrasi

- **Payment**: gateway mock menerbitkan virtual account. Webhook diterima di `POST /webhooks/payments/{provider}`, diverifikasi tanda tangannya dengan `PAYMENT_MOCK_WEBHOOK_SECRET`, dan didedup per event.
- **Ongkir & tracking**: tarif dari setting `shipping.mock_rates`, kurir `MOCK-REG` dan `MOCK-EXPRESS`, tracking diperbarui berkala.
- **Email**: driver `log` di lokal.
- **Publikasi sosial**: tanpa `SOCIAL_PUBLISHER_TOKEN`, campaign dipublikasikan manual.
- **Integrasi** (`/admin/integrations`): owner melihat driver aktif, nama variabel env, dan hint secret termask, lalu mencatat rotasi. Nilai secret tidak pernah disimpan di database.

### Job terjadwal

| Jadwal | Job |
|---|---|
| Tiap menit | Tutup jendela order terkirim, retur pending kedaluwarsa, lepas reservasi stok kedaluwarsa, pembayaran online kedaluwarsa, ekspor laporan kedaluwarsa |
| Tiap 5 menit | Polling tracking pengiriman |
| Tiap jam | Scan stok menipis, rekonsiliasi pembayaran |
| 01.00 WIB | `backup:run` (backup database terenkripsi; pulihkan dengan `backup:restore`) |

### Kebijakan dan keamanan

- Nilai kebijakan (batas COD, ongkir mock, margin minimum, jendela retur, lockout login, peran wajib TOTP, dll.) disimpan di tabel `settings`, dibaca lewat `Settings::get()`, dan diubah owner di `/admin/settings`.
- Akun terkunci sementara setelah gagal login berulang (`security.lockout_attempts`, `security.lockout_minutes`).
- Sesi punya batas idle dan batas absolut; logout, reset kata sandi, serta perubahan role atau status akun mencabut sesi.
- Akses dibatasi gate `access-admin`, `owner-only`, dan permission per modul. Aksi kritis tercatat di activity log append-only tanpa secret atau PII.

---

## Testing dan kualitas

```bash
composer test              # Pint (cek format), PHPStan, lalu php artisan test
composer ci:check          # npm run check + npm run types:check + composer test (sama dengan CI)
php artisan test --parallel
composer lint              # rapikan format PHP dengan Pint
npm run check:fix          # format + lint frontend (Vite+)
```

- Jalankan `npm run build` sekali sebelum test: halaman Inertia butuh manifest Vite, dan `types:check` butuh route Wayfinder hasil build.
- Provider selalu lewat driver `mock` atau `Http::fake()`; tidak ada panggilan jaringan nyata di test.
- CI GitHub Actions (`.github/workflows/ci.yml`) menjalankan migrate + seed dari nol di MySQL 8.4, audit dependency composer dan npm, build frontend, lalu `composer ci:check`. Commit atau merge berlabel `[skip ci]` tidak menjalankan workflow, jadi jalankan `composer ci:check` lokal sebelum membuka PR.

## Alur kerja Git

- `main` diproteksi: tidak ada push langsung atau force push. Semua perubahan lewat PR yang disetujui code owner (`.github/CODEOWNERS`).
- Satu branch per story `story/<key>` (mis. `story/1-1`); perbaikan `fix/<topik>`; dokumen `docs/<topik>`.
- Saat status story berubah, perbarui `sprint-status.yaml`, lalu jalankan `python .sharrowkin/scripts/verify_bmad_readiness.py` dan `python -m unittest test_bmad_artifacts` (dari `.sharrowkin/scripts`).
- Pedoman lengkap untuk developer dan agen AI ada di [`AGENTS.md`](AGENTS.md).

## Dokumen perencanaan

- `FSD_Kelompok4.pdf` — requirement bisnis (sumber kebenaran)
- `_bmad-output/planning-artifacts/prds/.../prd.md` — PRD + nilai kebijakan (§12A)
- `_bmad-output/planning-artifacts/architecture/.../ARCHITECTURE-SPINE.md` — aturan AD-1..AD-14; kontrak dan katalog event di `architecture.md`
- `_bmad-output/implementation-artifacts/stories/` — AC, tasks, DoD per story
- [`docs/README.md`](docs/README.md) — indeks dokumen tim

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

Galeri dibuat dengan Playwright memakai data demo. Lihat `docs/screenshots/README.md` untuk prasyarat, perintah, dan daftar halaman.
