---
id: "10-1"
title: "Komponen dan Versi HPP"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "9"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["2.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/10-1-hpp-and-pricing.md
---

# Story 10.1 — Komponen dan Versi HPP

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-10 — HPP and Pricing |
| Sprint | 9 |
| Estimasi | 3 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Faza (FR-026), Sukma (FR-027) |
| Bergantung pada | 2.2 |

## Story

As a owner,
I want mengisi komponen HPP per SKU dengan versi berlaku tanggal,
So that biaya produk tercatat dan riwayatnya tidak hilang.

## Acceptance Criteria

1. **AC-10.1** Komponen biaya per SKU dapat dikelola (bahan, operasional, komponen lain) (FR-026).
2. **AC-10.2** Versi HPP berlaku efektif tanggal dan tidak mengubah snapshot order lama (BRULE-14, FR-027, AC-04).
3. **AC-10.9** Semua perubahan harga dan HPP masuk activity log (BRULE-26).

## Tasks

- [x] Tabel HPP versions + komponen (4 minimum `hpp.required_components`)
- [x] Versi lama immutable; event `HppVersionPublished`
- [x] Audit perubahan HPP
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/10-1-hpp-and-pricing.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
