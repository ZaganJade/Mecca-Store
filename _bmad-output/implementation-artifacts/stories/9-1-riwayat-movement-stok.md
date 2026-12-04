---
id: "9-1"
title: "Riwayat Movement Stok"
status: in-progress
readiness: ready
priority: Must
estimate: 2 SP
sprint: "9"
assignee: "Vito — Catalog & Inventory"
depends_on: ["4.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/9-1-inventory-movement-opname-low-stock.md
---

# Story 9.1 — Riwayat Movement Stok

| Meta | Nilai |
|---|---|
| Status | In Progress |
| Epic | PBI-09 — Inventory Movement Opname Low Stock |
| Sprint | 9 |
| Estimasi | 2 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Fernandito (FR-023) |
| Bergantung pada | 4.1 |

## Story

As a admin,
I want melihat dan memfilter riwayat movement per SKU,
So that setiap perubahan stok dapat dijelaskan.

## Acceptance Criteria

1. **AC-9.1** Semua perubahan stok terjadi melalui movement append-only dengan reason (FR-023); baris movement tidak dapat diedit atau dihapus.
2. **AC-9.2** Riwayat movement per SKU dapat dilihat dan difilter (UC-011).
3. **AC-9.6** Saldo tetap tidak negatif pada seluruh jalur (BRULE-03, AC-07).

## Tasks

- [ ] Movement wajib reason; tidak bisa edit/hapus (DB tanpa UPDATE)
- [ ] Halaman riwayat + filter
- [ ] Test saldo tidak negatif di semua jalur
- [ ] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/9-1-inventory-movement-opname-low-stock.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
