---
id: "10-2"
title: "Pricing Simulator dan Margin Guard"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "9"
assignee: "Faza — Cart, Checkout & Promo"
depends_on: ["10.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/10-1-hpp-and-pricing.md
---

# Story 10.2 — Pricing Simulator dan Margin Guard

| Meta | Nilai |
|---|---|
| Status | Ready for Dev |
| Epic | PBI-10 — HPP and Pricing |
| Sprint | 9 |
| Estimasi | 3 SP |
| PIC | Faza — Cart, Checkout & Promo |
| Desainer Figma (reviewer UI) | Vito (FR-028), Fernandito (FR-030) |
| Bergantung pada | 10.1 |

## Story

As a owner,
I want mensimulasikan harga dan margin, dengan peringatan di bawah floor,
So that harga jual selalu menutup biaya.

## Acceptance Criteria

1. **AC-10.3** Pricing simulator menghitung margin dan profit untuk harga/markup yang dicoba, berdasarkan versi HPP aktif (FR-028).
2. **AC-10.5** Harga yang berada di bawah floor / margin minimum memicu warning atau approval owner (BRULE-13, FR-030).

## Tasks

- [x] Simulator margin bps dari versi HPP aktif
- [x] Floor `pricing.floor_margin_*`; di bawah floor → approval `price_below_floor`
- [x] Test pembulatan bps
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
