---
id: "12-3"
title: "Inspeksi dan Restock"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "10"
assignee: "Vito — Catalog & Inventory"
depends_on: ["12.2", "9.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/12-1-return-refund-replacement.md
---

# Story 12.3 — Inspeksi dan Restock

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-12 — Return Refund Replacement |
| Sprint | 10 |
| Estimasi | 2 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Fernandito (FR-036) |
| Bergantung pada | 12.2, 9.1 |

## Story

As a admin gudang,
I want menginspeksi barang retur sebelum restock,
So that stok hanya bertambah dari barang layak.

## Acceptance Criteria

1. **AC-12.4** Inspeksi menentukan layak/tidak; restock hanya terjadi setelah inspeksi menetapkan layak (BRULE-21, FR-036).

## Tasks

- [x] Aksi inspeksi layak/tidak; event `ReturnInspected`
- [x] Listener Inventory: movement restock hanya bila layak
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/12-1-return-refund-replacement.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [x] Semua AC lolos; test Pest hijau di CI.
- [x] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17).
- [ ] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [x] Perubahan kritis masuk activity log (BRULE-26).
- [x] Migration + seed bersih dari nol.
