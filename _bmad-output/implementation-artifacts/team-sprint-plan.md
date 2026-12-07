# Sprint Plan dan Penugasan Tim — Mecca Store Marketplace

Dibuat 2026-11-28 dari `../planning-artifacts/epics.md` (57 story). Baseline sprint: FSD 4.5.

Penomoran sprint melanjutkan papan Notion "Papan Proyek Mecca Store": Sprint 1–4 riset & prototipe, Sprint 5 dokumentasi, Sprint 6 UI/UX Figma. Implementasi = Sprint 7–11 (= FSD 4.5 Sprint 1–5) + Sprint 12 Stabilisasi. Implementasi Sprint 7 dimulai setelah paket Figma Auth, Katalog, dan Cart selesai. Tracking status: `sprint-status.yaml`.

## Peran

| Kode | Nama | Domain utama (pemilik modul, AD-9) |
|---|---|---|
| A1 | Alan | Platform (queue, settings, CI), shipping/payment support, security, deployment |
| A2 | Vito | Catalog admin, Inventory, opname, retur fisik, ekspor |
| A3 | Faza | Storefront katalog, Cart, Checkout, Pricing UI, Promo |
| A4 | Sukma | Auth, Payment, Fulfillment, retur & refund, read model analytics |
| A5 | Fernandito | Profil, detail produk, Order, HPP & profit, Agen, dashboard |

## Cara kerja paralel

- Setiap PIC mulai dari antrian di bawah. Panah menunjukkan prioritas kerja PIC. Nomor pada tabel detail adalah indeks. Kolom **Bergantung pada** menunjukkan syarat saat menggabungkan perubahan dan menguji alur lengkap. PIC dapat lebih dulu mengerjakan bagian yang mandiri, seperti tampilan dengan fixture props Inertia, aturan domain dengan unit test, atau listener dengan fixture event.
- Di awal sprint, PIC penyedia membagikan kontrak yang sudah ditetapkan, bentuk data atau contoh payload, serta tautan draft PR jika tersedia. PIC konsumen memakai fixture, test double, atau implementasi default yang tercatat dalam [arsitektur proyek](../planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/architecture.md#implementasi-default-ad-14). PIC penyedia dan konsumen menyepakati satu penulis untuk setiap migrasi, kontrak, event dan entri bersama, misalnya route atau service provider. Ikuti kepemilikan modul pada AD-9.
- Jika ada hambatan, catat ID story, bagian yang masih tertahan, hasil yang dibutuhkan, dan PIC penyedianya pada draft PR atau kartu story yang sudah dipakai tim. Kerjakan bagian mandiri dari story itu atau lanjutkan ke item berikutnya di antrian. Integrasikan begitu hasil dari penyedia siap.
- Saat integrasi, jalankan Feature test dengan wiring dan database aplikasi serta driver `mock` resmi untuk provider eksternal. Satu branch per story (`story/<key>`), minimal satu reviewer dari anggota lain, dan review desainer Figma untuk PR UI sesuai kolom **Reviewer UI**. Jika desainer juga PIC, libatkan reviewer lain. Merge setelah dependensi integrasi tersedia di branch target dan CI hijau.

## Antrian kerja per PIC

### Pengambilalihan dependency oleh Vito — 2026-12-06

Atas permintaan Vito, dependency di bawah boleh dikerjakan Vito untuk menuntaskan
story miliknya. PIC baseline di tabel tetap dipertahankan sebagai riwayat; tabel
ini menunjukkan pelaksana aktual. AC, SP, dan nomor sprint **tidak berubah**.
Pemeriksaan `origin/main` pada `da0c52f` dan PR #39–#42: 3.2, 6.1, 6.2, dan 6.4
sudah digabung; belum ada PR terbuka untuk dependency di bawah.

| Story | PIC baseline | Pelaksana aktual | Alasan / handoff |
|---|---|---|---|
| 13.3 | Alan | **Vito (ambil alih)** | Atribusi campaign untuk 16.1; snapshot order dan integrasi analytics |
| 16.1 | Vito | Vito | Link campaign manual dan port social; API tetap disabled tanpa persetujuan |
| 5.1 / 5.2 / 5.4 | Faza / Alan / Faza | **Vito (dependency checkout)** | Dikerjakan bila belum tersedia saat integrasi 13.3/5.3; jangan menduplikasi PR teman |
| 8.1 / 8.2 | Sukma | **Vito (ambil alih)** | Shipment dan bukti delivered diperlukan retur dan replacement |
| 12.1 | Alan | **Vito (ambil alih)** | Pengajuan + evidence retur sebagai sumber inspeksi |
| 12.2 | Sukma | **Vito (ambil alih)** | Review dan status retur untuk 12.3/12.5 |
| 12.3 / 12.5 | Vito | Vito | Lengkapi integrasi nyata dan UI; fondasi yang merged belum berarti alur selesai |

Progress, bukti uji, PR, dan sisa integrasi dicatat di
[handoff-vito-2026-12-06.md](handoff-vito-2026-12-06.md).
`review` bukan `done`: merge/review manusia dan dependency yang belum terpenuhi
tidak boleh dicentang otomatis.

**Pembaruan setelah pemeriksaan ulang 2026-12-06:** #43/#46/#47 sudah merged.
Sukma/tim meneruskan 8.1 (#48 merged) dan 8.2 (#49 terbuka). Pengambilalihan
8.1/8.2 di atas adalah izin cadangan, **bukan klaim implementasi Vito**;
Vito memakai hasil tim dan menguji integrasinya, tidak membuat versi tandingan.
Pada 2026-12-07, #49 juga sudah merged (`main` `9fc92c2`).

| Sprint | Alan | Vito | Faza | Sukma | Fernandito |
|---|---|---|---|---|---|
| 7 | 0.1 → 18.1 → 18.2 | 2.1 → 2.2 | 2.3 → 3.1 → 3.2 | 1.1 → 1.2 | 1.3 → 2.4 |
| 8 | 5.2 → 6.3 → 6.5 | 4.1 → 4.2 → 5.3 | 5.1 → 5.4 | 6.1 → 6.2 → 6.4 | 7.1 → 7.2 → 7.4 → 7.3 |
| 9 | 9.3 | 9.1 → 9.2 | 10.2 → 10.3 | 8.1 → 8.2 | 10.1 → 10.4 |
| 10 | 12.1 → 13.3 | 11.1 → 12.3 → 12.5 | 13.1 → 13.2 | 12.2 → 12.4 | 11.2 → 11.3 |
| 11 | 15.2 → 15.4 | 15.3 → 14.4 | 15.1 → 14.3 | 14.1 | 14.2 |
| 12 | Deployment staging dan uji restore, lalu 16.2 jika ada kapasitas | Data awal stok/HPP, lalu 16.1 jika ada kapasitas | Skrip UAT | Checklist OWASP bersama Alan | Materi training admin |

## Ringkasan beban (SP)

| Sprint | Alan | Vito | Faza | Sukma | Fernandito | Total |
|---|---|---|---|---|---|---|
| 7 | 8 | 6 | 8 | 6 | 6 | 34 |
| 8 | 8 | 7 | 8 | 8 | 8 | 39 |
| 9 | 2 | 6 | 6 | 5 | 7 | 26 |
| 10 | 5 | 6 | 6 | 6 | 6 | 29 |
| 11 | 4 | 4 | 5 | 4 | 4 | 21 |
| 12 Stabilisasi | 2 | 3 | 0 | 0 | 0 | 5 |
| **Total** | **29** | **32** | **33** | **29** | **31** | **154** |

## Sprint 7 (Minggu 1–2) — Pengguna dapat menemukan produk dan menyiapkan pembelian

| No. | Story | SP | PIC | Reviewer UI | Bergantung pada |
|---|---|---|---|---|---|
| 1 | [0.1 Scaffold Proyek dan CI](stories/0-1-scaffold-proyek-dan-ci.md) | 2 | Alan | Sukma (design system T-06, komponen T-07) | — |
| 2 | [18.1 Queue, Worker, dan Log Kegagalan Job](stories/18-1-queue-worker-dan-log-kegagalan-job.md) | 3 | Alan | — | 0.1 |
| 3 | [18.2 Idempotensi Job, Scheduler, dan Settings](stories/18-2-idempotensi-job-scheduler-dan-settings.md) | 3 | Alan | — | 18.1 |
| 4 | [1.1 Registrasi, Login, dan Logout](stories/1-1-registrasi-login-dan-logout.md) | 3 | Sukma | Sukma (FR-001) | 0.1 |
| 5 | [1.2 Reset Password, TOTP, dan Akun Internal](stories/1-2-reset-password-totp-dan-akun-internal.md) | 3 | Sukma | Sukma (FR-001) | 1.1 |
| 6 | [1.3 Role Dasar, Profil, dan Alamat](stories/1-3-role-dasar-profil-dan-alamat.md) | 2 | Fernandito | Faza (FR-002), Vito (FR-003) | 1.1 |
| 7 | [2.1 Admin Kelola Kategori dan Produk](stories/2-1-admin-kelola-kategori-dan-produk.md) | 3 | Vito | Faza (FR-004), Alan (FR-005) | 0.1 |
| 8 | [2.2 Admin SKU Varian dan Media](stories/2-2-admin-sku-varian-dan-media.md) | 3 | Vito | Sukma (FR-006) | 2.1 |
| 9 | [2.3 Katalog Publik: Daftar, Cari, Filter](stories/2-3-katalog-publik-daftar-cari-filter.md) | 3 | Faza | Faza (FR-007) | 2.1 |
| 10 | [2.4 Detail Produk, Varian, dan Ketersediaan](stories/2-4-detail-produk-varian-dan-ketersediaan.md) | 4 | Fernandito | Vito (FR-008) | 2.2 |
| 11 | [3.1 Cart Tamu dan Akun](stories/3-1-cart-tamu-dan-akun.md) | 3 | Faza | Alan (FR-009) | 2.2 |
| 12 | [3.2 Validasi Cart terhadap Stok dan Harga](stories/3-2-validasi-cart-terhadap-stok-dan-harga.md) | 2 | Faza | Alan (FR-009), Sukma (FR-010) | 3.1, 2.4 |

**Mulai dan integrasi**

- Tim mulai dari `main` yang sudah memuat scaffold 0.1 (PR #3). Alan dan Sukma menyelesaikan token Figma dan layout bersama. PIC lain dapat mengerjakan alur dan pengujian dengan fixture sambil menunggu token final. Jika branch story sudah dimulai dari `9956e8c`, sinkronkan dengan `main` terbaru dan uji UI dengan token final saat integrasi.
- Sukma (1.1) dan Fernandito (1.3) cocokkan role dan redirect sebelum keduanya mengubah auth dan akses. Sejak awal, Sukma bagikan kontrak audit dari 1.2 ke Vito, dan Alan bagikan key serta fixture Settings dari 18.2 ke Sukma dan Vito. Auth dan katalog admin dapat dikerjakan dengan fixture, lalu diuji dengan Settings dan audit persisten saat integrasi.
- Vito bagikan skema produk dari 2.1 ke Faza (2.3) serta skema dan contoh SKU dari 2.2 ke Faza (3.1) dan Fernandito (2.4). Fernandito bagikan kontrak `StockAvailability` dari 2.4 ke Faza (3.2). Faza bisa menyiapkan cart dengan SKU fixture dan menguji penggabungan cart dengan login 1.1 serta validasi dengan ketersediaan 2.4 ketika keduanya siap.

## Sprint 8 (Minggu 3) — Pengguna dapat bertransaksi end-to-end

| No. | Story | SP | PIC | Reviewer UI | Bergantung pada |
|---|---|---|---|---|---|
| 1 | [4.1 Saldo Stok dan Movement Dasar](stories/4-1-saldo-stok-dan-movement-dasar.md) | 2 | Vito | Alan (FR-022) | 2.4 |
| 2 | [4.2 Reservasi Stok dengan Expiry](stories/4-2-reservasi-stok-dengan-expiry.md) | 3 | Vito | Alan (FR-022) | 4.1, 18.2 |
| 3 | [5.1 Checkout: Identitas, Alamat, dan Ringkasan](stories/5-1-checkout-identitas-alamat-dan-ringkasan.md) | 3 | Faza | Sukma (FR-010), Faza (FR-002) | 3.2, 1.3 |
| 4 | [5.2 Ongkir via ShippingPort Mock](stories/5-2-ongkir-via-shippingport-mock.md) | 3 | Alan | Faza (FR-012) | 18.2 |
| 5 | [5.3 Kelayakan COD](stories/5-3-kelayakan-cod.md) | 2 | Vito | Faza (FR-013) | 18.2, 2.2 |
| 6 | [7.1 Model Order dan State Machine](stories/7-1-model-order-dan-state-machine.md) | 2 | Fernandito | Fernandito (FR-017) | 18.2 |
| 7 | [5.4 Pembentukan Order Atomic](stories/5-4-pembentukan-order-atomic.md) | 5 | Faza | Sukma (FR-010) | 5.1, 5.2, 5.3, 4.2, 7.1 |
| 8 | [6.1 PaymentGatewayPort dan Status Payment](stories/6-1-paymentgatewayport-dan-status-payment.md) | 3 | Sukma | Alan (FR-014) | 7.1 |
| 9 | [6.2 Webhook Terverifikasi dan Dedup](stories/6-2-webhook-terverifikasi-dan-dedup.md) | 3 | Sukma | Sukma (FR-015) | 6.1 |
| 10 | [6.3 Late Payment dan Expiry Payment](stories/6-3-late-payment-dan-expiry-payment.md) | 2 | Alan | Alan (FR-014) | 6.2, 4.2 |
| 11 | [6.4 Settlement dan Discrepancy COD](stories/6-4-settlement-dan-discrepancy-cod.md) | 2 | Sukma | Faza (FR-013), Sukma (FR-015) | 6.1 |
| 12 | [6.5 Rekonsiliasi Periodik dan Halaman Payment](stories/6-5-rekonsiliasi-periodik-dan-halaman-payment.md) | 3 | Alan | Sukma (FR-015) | 6.2, 6.4 |
| 13 | [7.2 Konfirmasi, Invoice, dan Riwayat Order](stories/7-2-konfirmasi-invoice-dan-riwayat-order.md) | 3 | Fernandito | Fernandito (FR-017), Vito (FR-016) | 7.1 |
| 14 | [7.3 Pembatalan Order](stories/7-3-pembatalan-order.md) | 2 | Fernandito | Vito (FR-018) | 7.1, 4.2 |
| 15 | [7.4 Notifikasi Email Order](stories/7-4-notifikasi-email-order.md) | 1 | Fernandito | Sukma (FR-021) | 7.1, 1.2 |

**Mulai dan integrasi**

- Fernandito bagikan skema, enum, dan event Order dari 7.1 ke Faza dan Sukma lebih dulu. Sukma bisa mengerjakan port, mock, dan test transisi Payment 6.1 sejak awal dengan fixture Order. Alan mulai 5.2, lalu menyiapkan pengujian late payment dan halaman rekonsiliasi dengan contoh payment event/settlement dari Sukma (6.2, 6.4). Alan dan Sukma sepakati satu pemilik migrasi `reconciliation_items`.
- Vito bagikan bentuk `StockReservations` dari 4.2 dan hasil evaluasi COD dari 5.3 ke Faza sebelum implementasi lengkap. Faza mulai 5.1 dan bisa menyiapkan validasi, snapshot, serta skenario rollback 5.4 dengan test double. Gabungkan Checkout dengan ongkir 5.2, COD 5.3, reservasi 4.2, dan Order 7.1 sebelum menguji submit atomic dengan database.
- Fernandito bisa mengerjakan invoice 7.2 dengan snapshot fixture dan listener 7.4 dengan fixture event saat Vito melanjutkan 4.2. Uji rilis reservasi dari 6.3 dan 7.3, serta pengiriman notifikasi dari event Checkout dan Payment setelah wiring siap. Demo akhir sprint dari checkout hingga invoice di smartphone (AC-01).

## Sprint 9 (Minggu 4) — Operasional inti siap: fulfillment, stok, harga

| No. | Story | SP | PIC | Reviewer UI | Bergantung pada |
|---|---|---|---|---|---|
| 1 | [8.1 Fulfillment Berurutan](stories/8-1-fulfillment-berurutan.md) | 3 | Sukma | Faza (FR-019) | 7.1, 6.4 |
| 2 | [8.2 Tracking dan Timeline Pengiriman](stories/8-2-tracking-dan-timeline-pengiriman.md) | 2 | Sukma | Alan (FR-020), Sukma (FR-021) | 8.1 |
| 3 | [9.1 Riwayat Movement Stok](stories/9-1-riwayat-movement-stok.md) | 2 | Vito | Fernandito (FR-023) | 4.1 |
| 4 | [9.2 Stock Opname dengan Approval](stories/9-2-stock-opname-dengan-approval.md) | 4 | Vito | Sukma (FR-024) | 9.1 |
| 5 | [9.3 Low Stock Alert](stories/9-3-low-stock-alert.md) | 2 | Alan | Vito (FR-025) | 4.1, 18.2 |
| 6 | [10.1 Komponen dan Versi HPP](stories/10-1-komponen-dan-versi-hpp.md) | 3 | Fernandito | Faza (FR-026), Sukma (FR-027) | 2.2 |
| 7 | [10.2 Pricing Simulator dan Margin Guard](stories/10-2-pricing-simulator-dan-margin-guard.md) | 3 | Faza | Vito (FR-028), Fernandito (FR-030) | 10.1 |
| 8 | [10.3 Harga Retail dan Price List Agen](stories/10-3-harga-retail-dan-price-list-agen.md) | 3 | Faza | Alan (FR-029) | 10.2 |
| 9 | [10.4 Profit Snapshot Order](stories/10-4-profit-snapshot-order.md) | 4 | Fernandito | Sukma (FR-031) | 10.1, 7.1 |

**Mulai dan integrasi**

- Fernandito bagikan contoh versi HPP aktif dari 10.1 ke Faza. Faza mulai simulator, test pembulatan, dan UI dengan fixture HPP, lalu memakai data 10.1 untuk uji 10.2 dan memakai hasil margin guard untuk uji 10.3. Fernandito memakai fixture PRD §12A untuk profit snapshot 10.4.
- Vito mulai riwayat movement 9.1 dan Alan mulai low stock 9.3 dari saldo 4.1. Vito memakai hasil 9.1 untuk uji movement opname 9.2. Sukma mulai alur fulfillment 8.1 dan dapat menyiapkan timeline 8.2 dari fixture event pengiriman sebelum uji dengan status pengiriman yang tersimpan.

## Sprint 10 (Minggu 5) — Kontrol bisnis: agen, retur, promosi

| No. | Story | SP | PIC | Reviewer UI | Bergantung pada |
|---|---|---|---|---|---|
| 1 | [11.1 Admin Pelanggan](stories/11-1-admin-pelanggan.md) | 2 | Vito | Faza (FR-032) | 7.2 |
| 2 | [11.2 Pengajuan dan Status Agen](stories/11-2-pengajuan-dan-status-agen.md) | 3 | Fernandito | Alan (FR-033) | 1.3 |
| 3 | [11.3 Level Agen dan Checkout Agen](stories/11-3-level-agen-dan-checkout-agen.md) | 3 | Fernandito | Alan (FR-033), Vito (FR-034) | 11.2, 10.3 |
| 4 | [12.1 Pengajuan Retur dengan Bukti](stories/12-1-pengajuan-retur-dengan-bukti.md) | 3 | Alan | Faza (FR-035) | 8.2 |
| 5 | [12.2 Review Retur dan Status](stories/12-2-review-retur-dan-status.md) | 3 | Sukma | Fernandito (FR-036) | 12.1 |
| 6 | [12.3 Inspeksi dan Restock](stories/12-3-inspeksi-dan-restock.md) | 2 | Vito | Fernandito (FR-036) | 12.2, 9.1 |
| 7 | [12.4 Refund Terkendali](stories/12-4-refund-terkendali.md) | 3 | Sukma | Sukma (FR-037) | 12.2, 6.5 |
| 8 | [12.5 Replacement](stories/12-5-replacement.md) | 2 | Vito | Sukma (FR-037) | 12.3, 8.1 |
| 9 | [13.1 Kelola Voucher](stories/13-1-kelola-voucher.md) | 3 | Faza | Vito (FR-011) | 2.1 |
| 10 | [13.2 Validasi Voucher di Checkout](stories/13-2-validasi-voucher-di-checkout.md) | 3 | Faza | Vito (FR-011) | 13.1, 5.4 |
| 11 | [13.3 Atribusi Campaign](stories/13-3-atribusi-campaign.md) | 2 | Alan | Alan (FR-038) | 5.4 |

**Mulai dan integrasi**

- Alan bagikan skema pengajuan dan contoh evidence dari 12.1 ke Sukma. Sukma mulai guard dan UI 12.2 dengan fixture pengajuan serta membagikan contoh `ReturnApproved` ke Vito. Vito mulai 11.1 sambil menyiapkan pengujian listener restock 12.3 dari fixture inspeksi. Sukma dapat menyiapkan guard refund 12.4 dari fixture Payment 6.5, lalu uji refund dan restock pada alur retur yang sudah terhubung. Uji replacement 12.5 setelah hasil inspeksi 12.3 dan alur pengiriman tersedia.
- Fernandito mulai pengajuan agen 11.2, Faza mulai voucher 13.1, dan Alan dapat beralih ke middleware UTM 13.3 saat menunggu review retur. Faza, Fernandito, dan Alan sepakati perubahan pada titik integrasi Checkout. Uji aturan agen 11.3, validasi voucher 13.2, dan attribution 13.3 dalam checkout yang sama.

## Sprint 11 (Minggu 6) — Analytics dan hardening menuju Release Candidate

| No. | Story | SP | PIC | Reviewer UI | Bergantung pada |
|---|---|---|---|---|---|
| 1 | [14.1 Read Model Metrik dan Uji Metric Dictionary](stories/14-1-read-model-metrik-dan-uji-metric-dictionary.md) | 4 | Sukma | — | 10.4, 12.4, 13.3 |
| 2 | [14.2 Dashboard KPI dan Drill Down](stories/14-2-dashboard-kpi-dan-drill-down.md) | 4 | Fernandito | Faza (FR-040) | 14.1 |
| 3 | [14.3 Laporan Sumber Campaign](stories/14-3-laporan-sumber-campaign.md) | 2 | Faza | Faza (FR-040) | 14.1 |
| 4 | [14.4 Ekspor Laporan CSV](stories/14-4-ekspor-laporan-csv.md) | 3 | Vito | Alan (FR-041) | 14.1 |
| 5 | [15.1 Halaman Settings Owner](stories/15-1-halaman-settings-owner.md) | 3 | Faza | Fernandito (FR-042) | 18.2 |
| 6 | [15.2 Permission Granular](stories/15-2-permission-granular.md) | 2 | Alan | Vito (FR-003) | 1.3 |
| 7 | [15.3 Viewer Activity Log](stories/15-3-viewer-activity-log.md) | 1 | Vito | Fernandito (FR-042) | 1.2 |
| 8 | [15.4 Verifikasi Security Baseline dan Backup](stories/15-4-verifikasi-security-baseline-dan-backup.md) | 2 | Alan | — | 15.2 |

**Mulai dan integrasi**

- Sukma bagikan bentuk keluaran read model dan contoh hasil dari metric dictionary PRD §12A pada awal sprint. Fernandito langsung mengerjakan dashboard 14.2 dengan fixture. Faza mulai Settings 15.1 dan bisa memakai fixture yang sama untuk laporan campaign 14.3. Vito mulai viewer 15.3 dan dapat menyiapkan job, format CSV, serta pengujian 14.4 dengan fixture. Fernandito dan Vito koordinasikan pemasangan tombol ekspor di dashboard.
- Setelah 14.1 siap, cocokkan angka dashboard, laporan campaign, dan CSV untuk periode serta dataset yang sama. Alan kerjakan 15.2 bersamaan dengan jalur Analytics, lalu gunakan permission hasilnya pada verifikasi 15.4. Uji akses halaman dan ekspor sesuai permission pada Release Candidate.

## Sprint 12 — Stabilisasi (Minggu 7–8) — UAT, hardening, deployment; PBI-16 bila kapasitas

| No. | Story | SP | PIC | Reviewer UI | Bergantung pada |
|---|---|---|---|---|---|
| 1 | [16.1 Campaign Link Manual dan SocialPublisherPort](stories/16-1-campaign-link-manual-dan-socialpublisherport.md) | 3 | Vito | Vito (FR-039) | 13.3 |
| 2 | [16.2 Publikasi Asinkron dan Riwayat](stories/16-2-publikasi-asinkron-dan-riwayat.md) | 2 | Alan | Vito (FR-039) | 16.1 |

**Mulai dan integrasi**

- Alan siapkan staging dan uji restore, Vito siapkan data awal stok/HPP (R-07), Faza siapkan skrip UAT, Sukma jalankan checklist OWASP bersama Alan, dan Fernandito siapkan materi training admin (R-06). Gunakan staging bersama untuk UAT dan verifikasi perbaikan, lalu lanjutkan deployment produksi sesuai hasil UAT. Semua anggota menangani bug UAT.
- Jika ada kapasitas untuk PBI-16, Vito bagikan `SocialPublisherPort` dan contoh hasil mode manual/mock dari 16.1. Alan bisa menyiapkan job dan pengujian riwayat 16.2 dengan mock sambil Vito menuntaskan alur manual. Uji keduanya bersama setelah 16.1 siap.

## Definisi sprint selesai

Semua story sprint memenuhi DoD, demo sprint goal berjalan dari smartphone, migration + seed bersih dari nol, tidak ada regresi sprint sebelumnya.
