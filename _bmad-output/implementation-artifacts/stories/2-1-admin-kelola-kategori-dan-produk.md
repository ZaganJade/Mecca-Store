---
id: "2-1"
title: "Admin Kelola Kategori dan Produk"
<<<<<<< HEAD
status: in-progress
=======
status: review
>>>>>>> origin/main
readiness: ready
priority: Must
estimate: 3 SP
sprint: "7"
assignee: "Vito — Catalog & Inventory"
depends_on: ["0.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/2-1-catalog-product-sku.md
---

# Story 2.1 — Admin Kelola Kategori dan Produk

| Meta | Nilai |
|---|---|
<<<<<<< HEAD
| Status | In Progress |
=======
| Status | Review |
>>>>>>> origin/main
| Epic | PBI-02 — Catalog Product SKU |
| Sprint | 7 |
| Estimasi | 3 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Faza (FR-004), Alan (FR-005) |
| Bergantung pada | 0.1 |

## Story

As a admin,
I want membuat dan mengubah kategori serta produk (nama, deskripsi, status),
So that katalog dapat disiapkan sebelum toko dibuka.

## Acceptance Criteria

1. **AC-2.8a** Admin dapat membuat, mengubah, dan menonaktifkan kategori dan produk (nama, deskripsi, status) dengan validasi server-side dan activity log (FR-004..FR-005, bagian kategori/produk dari AC-2.8; SKU dan media di Story 2.2).

## Tasks

- [x] Migrasi kategori/produk modul Catalog
- [x] Halaman admin list (pola tabel <768 px) + form produk/kategori
- [x] Audit perubahan produk via `AuditLog`
- [x] Test validasi + permission admin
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
