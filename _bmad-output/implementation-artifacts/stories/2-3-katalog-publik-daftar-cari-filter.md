---
id: "2-3"
title: "Katalog Publik: Daftar, Cari, Filter"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "7"
assignee: "Faza — Cart, Checkout & Promo"
depends_on: ["2.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/2-1-catalog-product-sku.md
---

# Story 2.3 — Katalog Publik: Daftar, Cari, Filter

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-02 — Catalog Product SKU |
| Sprint | 7 |
| Estimasi | 3 SP |
| PIC | Faza — Cart, Checkout & Promo |
| Desainer Figma (reviewer UI) | Faza (FR-007) |
| Bergantung pada | 2.1 |

## Story

As a pengunjung,
I want menelusuri, mencari, memfilter, dan mengurutkan produk tanpa login,
So that saya cepat menemukan produk yang relevan.

## Acceptance Criteria

1. **AC-2.1** Katalog menampilkan kategori dan daftar produk aktif; pencarian, filter, dan urutan diterapkan pada produk aktif (UC-002).
2. **AC-2.2** Hasil pencarian kosong menampilkan saran mengubah filter (UC-002 alternatif).
3. **AC-2.3** Produk nonaktif tidak ditampilkan (UC-002).
4. **AC-2.7** Pengunjung dapat melakukan semua di atas tanpa login (AC-02).

## Tasks

- [x] Inertia page storefront katalog + `Http/Resources` Catalog
- [x] Query produk aktif dengan pagination
- [x] Empty state dengan saran ubah filter
- [x] Test produk nonaktif tidak tampil; akses tanpa login
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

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
