---
id: "9-2"
title: "Stock Opname dengan Approval"
status: review
readiness: ready
priority: Must
estimate: 4 SP
sprint: "9"
assignee: "Vito — Catalog & Inventory"
depends_on: ["9.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/9-1-inventory-movement-opname-low-stock.md
---

# Story 9.2 — Stock Opname dengan Approval

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-09 — Inventory Movement Opname Low Stock |
| Sprint | 9 |
| Estimasi | 4 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Sukma (FR-024) |
| Bergantung pada | 9.1 |

## Story

As a admin,
I want melakukan stock opname dan mengajukan variance,
So that selisih stok dikoreksi secara terkendali.

## Acceptance Criteria

1. **AC-9.3** Stock opname berjalan: buat opname → input stok fisik → variance dihitung ulang oleh job (ARC-03) → pending_approval bila melewati threshold → keputusan owner → applied/rejected; applied saja menghasilkan movement ADJUST dan saldo berubah. Jalur cancelled tanpa mutasi saldo (FR-024, FSD 5.3.6, AKS-03).
2. **AC-9.4** Penyesuaian saldo hanya melalui movement dengan reason dan approval sesuai threshold (BRULE-23).
3. **AC-9.7** Opname yang ditolak tidak mengubah saldo (FR-024).

## Tasks

- [x] Status opname draft → submitted → pending_approval → applied/rejected
- [x] Job hitung variance; ambang `inventory.variance_approval_*`
- [x] Applied → movement ADJUST; rejected tidak mengubah saldo; audit
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/9-1-inventory-movement-opname-low-stock.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [x] Semua AC lolos; test Pest hijau di CI.
- [ ] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17).
- [x] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [x] Perubahan kritis masuk activity log (BRULE-26).
- [ ] Migration + seed bersih dari nol; code review oleh anggota lain lolos.
