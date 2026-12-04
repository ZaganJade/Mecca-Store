---
id: "2-2"
title: "Admin SKU Varian dan Media"
status: in-progress
readiness: ready
priority: Must
estimate: 3 SP
sprint: "7"
assignee: "Vito — Catalog & Inventory"
depends_on: ["2.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/2-1-catalog-product-sku.md
---

# Story 2.2 — Admin SKU Varian dan Media

| Meta | Nilai |
|---|---|
| Status | In Progress |
| Epic | PBI-02 — Catalog Product SKU |
| Sprint | 7 |
| Estimasi | 3 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Sukma (FR-006) |
| Bergantung pada | 2.1 |

## Story

As a admin,
I want mengelola SKU (ukuran/warna, berat, harga retail awal) dan media produk,
So that setiap varian dapat dijual dan tampil dengan foto.

## Acceptance Criteria

1. **AC-2.8** Admin dapat mengelola kategori, produk (nama, deskripsi, status), SKU (varian, berat), dan media (FR-004..FR-006); upload media divalidasi (SEC-08).

## Tasks

- [ ] Migrasi SKU + media; upload ke disk `public` dengan allowlist, batas `upload.*`, nama acak, hapus EXIF (SEC-08)
- [x] Form SKU per produk + reorder media
- [x] Factory SKU untuk dipakai tim lain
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
