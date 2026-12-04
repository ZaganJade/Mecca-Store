---
id: "2-4"
title: "Detail Produk, Varian, dan Ketersediaan"
status: ready-for-dev
readiness: ready
priority: Must
estimate: 4 SP
sprint: "7"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["2.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/2-1-catalog-product-sku.md
---

# Story 2.4 — Detail Produk, Varian, dan Ketersediaan

| Meta | Nilai |
|---|---|
| Status | Ready for Dev |
| Epic | PBI-02 — Catalog Product SKU |
| Sprint | 7 |
| Estimasi | 4 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Vito (FR-008) |
| Bergantung pada | 2.2 |

## Story

As a pengunjung,
I want melihat detail produk dan memilih varian dengan harga, berat, dan ketersediaan yang benar,
So that saya tahu varian mana yang bisa dibeli.

## Acceptance Criteria

1. **AC-2.4** Halaman detail menampilkan nama, media, deskripsi, harga, dan pilihan varian (ukuran/warna); memilih varian memperbarui harga, berat, dan ketersediaan SKU terpilih (UC-003).
2. **AC-2.5** Varian habis bertanda sold out dan tidak dapat ditambahkan ke cart (UC-003 alternatif, FR-008).
3. **AC-2.6** Harga agen hanya terlihat setelah akun agen berstatus active terverifikasi (UC-003 alternatif, FR-029, FR-033); pengunjung/pelanggan biasa tidak melihat harga agen (FSD 2.4).

## Tasks

- [ ] `StockAvailability::available()` + tabel `stock_balances` seed (AD-14)
- [ ] Halaman detail + pemilih varian; sold out tidak bisa ditambah
- [ ] Harga agen disembunyikan kecuali agen active (placeholder sampai 11.3)
- [ ] Test varian habis, harga per varian
- [ ] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/2-1-catalog-product-sku.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [ ] Semua AC lolos; test Pest hijau di CI.
- [ ] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17).
- [ ] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [ ] Perubahan kritis masuk activity log (BRULE-26).
- [ ] Migration + seed bersih dari nol; code review oleh anggota lain lolos.
