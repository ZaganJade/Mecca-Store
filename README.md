# Mecca Store Marketplace

Website penjualan langsung **Mecca Store** (sebelumnya Danis Boutique). Website ini menggantikan ketergantungan pada Shopee, TikTok, dan Facebook supaya toko memegang sendiri margin dan data pelanggannya. Proyek mata kuliah Design Thinking, Kelompok 4.

> **Status:** perencanaan selesai (readiness gate **PASS**, 2026-11-28). Kode aplikasi belum ada dan dimulai dari story **0.1 Scaffold Proyek dan CI** di Sprint 7.

## Fitur

Storefront dan dashboard operasional dibuat **mobile-first** dengan identitas warna maroon.

| Modul | Cakupan |
|---|---|
| Identitas & Akses | Registrasi, login, reset password, TOTP owner/admin, profil dan alamat, role dan permission |
| Katalog | Kategori, produk, SKU varian, media, pencarian, filter, ketersediaan per SKU |
| Transaksi | Cart, checkout, ongkir, COD, pembayaran online, webhook, rekonsiliasi |
| Pesanan | State machine order, invoice, pembatalan, notifikasi email, fulfillment, tracking |
| Stok | Saldo dan reservasi stok, movement, stock opname, low stock alert |
| HPP & Harga | Komponen dan versi HPP, pricing simulator, margin guard, price list retail dan agen, profit per order |
| Pelanggan & Agen | Admin pelanggan, pengajuan dan level agen, aturan order agen |
| Retur | Pengajuan dengan bukti, review, inspeksi, refund, replacement |
| Promosi & Laporan | Voucher, atribusi campaign (UTM), dashboard KPI, laporan, ekspor CSV, publikasi sosial |
| Platform | Queue dan scheduler, settings kebijakan, activity log, security baseline dan backup |

## Stack

Laravel 13 dengan starter kit React (Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/ui), PHP 8.4, MySQL 8.4 LTS. Queue dan scheduler memakai driver database, testing memakai Pest. Payment, ongkir, dan tracking memakai **adapter mock** dulu (AD-11), jadi tidak butuh akun provider untuk development.

Semua aturan arsitektur ada di [ARCHITECTURE-SPINE.md](_bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md). Yang paling sering dipakai:
- satu folder per modul di `app/Modules/<Modul>/` (AD-9);
- uang disimpan sebagai rupiah integer dan waktu dalam UTC (AD-10);
- antar-modul berkomunikasi lewat event (AD-12);
- minimal satu Feature test untuk setiap AC (AD-13).

## Tim

| Nama | Domain implementasi |
|---|---|
| Alan | Tech lead & platform: scaffold, CI, queue, settings, ongkir, rekonsiliasi payment, security, deployment |
| Vito | Catalog & inventory: admin produk/SKU, stok dan reservasi, COD, opname, inspeksi retur, ekspor |
| Faza | Cart, checkout & promo: katalog publik, cart, checkout, pricing, voucher, settings |
| Sukma | Auth, payment & fulfillment: login, TOTP, payment, webhook, fulfillment, tracking, refund, read model metrik |
| Fernandito | Order, pricing & agen: profil, detail produk, order, invoice, HPP, profit, agen, dashboard |

PR yang menyentuh UI direview oleh **desainer Figma** FR terkait. Namanya tercantum di setiap story pada baris "Desainer Figma (reviewer UI)".

## Jadwal

Nomor sprint melanjutkan papan proyek Notion tim. Sprint 1–4 berisi riset dan prototipe, Sprint 5 dokumentasi, dan Sprint 6 desain UI/UX Figma. Implementasi berjalan di Sprint 7–12:

| Sprint | Fokus | SP |
|---|---|---|
| 7 | Fondasi, katalog & cart | 34 |
| 8 | Checkout, payment & order | 39 |
| 9 | Fulfillment, stok & HPP | 26 |
| 10 | Agen, retur & promo | 29 |
| 11 | Analytics, settings & keamanan | 21 |
| 12 | Stabilisasi, UAT & rilis (+ PBI-16 bila kapasitas) | 5 |

Urutan kerja dan PIC tiap story ada di [team-sprint-plan.md](_bmad-output/implementation-artifacts/team-sprint-plan.md).

## Struktur repo

```
FSD_Kelompok4.pdf                    sumber requirement (acuan bisnis)
docs/README.md                       indeks dokumen: buka apa untuk kebutuhan apa
_bmad-output/
  planning-artifacts/
    prds/.../prd.md                  PRD + nilai kebijakan dev (§12A)
    architecture/.../                spine (aturan AD-1..14) + kontrak modul dan event
    epics.md                         daftar epic, story, dan semua AC
    implementation-readiness.md      hasil gate kesiapan
  implementation-artifacts/
    stories/                         57 story (AC, tasks, DoR, DoD, PIC, reviewer UI)
    team-sprint-plan.md              penugasan per sprint dan urutan kerja
    sprint-status.yaml               status story (backlog → done)
    pbi-source/                      detail PBI asli dari FSD (referensi)
.sharrowkin/scripts/                 verifier konsistensi dokumen + test-nya
```

## Alur kerja

1. Ambil story milik Anda sesuai urutan di `team-sprint-plan.md`. Pastikan story yang menjadi dependensinya sudah merge.
2. Buka file story dan frame Figma FR terkait, lalu ubah status di `sprint-status.yaml` (dan board Notion) ke `in-progress`.
3. Kerjakan di branch `story/<key>`, misalnya `story/1-1`. Untuk setiap AC, tulis Feature test Pest.
4. Buka PR, minta review dari satu anggota lain (dan reviewer UI kalau ada tampilan), tunggu CI hijau, lalu merge dan ubah status ke `done`.

Setup lokal Laravel (`composer install`, `.env`, `php artisan migrate --seed`) akan ditambahkan di bagian ini setelah story 0.1 merge.

## Verifikasi dokumen

Setiap kali story atau `sprint-status.yaml` berubah, jalankan:

```bash
python .sharrowkin/scripts/verify_bmad_readiness.py
cd .sharrowkin/scripts && python -m unittest test_bmad_artifacts
```

Verifier mengecek bahwa:
- file story, `epics.md`, dan `sprint-status.yaml` sinkron;
- teks AC sama persis dengan yang di `epics.md`;
- 133 AC dari FSD tercakup masing-masing tepat satu kali;
- SP per sprint sesuai baseline FSD;
- kelima anggota mendapat tugas.
