---
id: "10-3"
title: "Harga Retail dan Price List Agen"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "9"
assignee: "Faza — Cart, Checkout & Promo"
depends_on: ["10.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/10-1-hpp-and-pricing.md
---

# Story 10.3 — Harga Retail dan Price List Agen

| Meta | Nilai |
|---|---|
| Status | Ready for Dev |
| Epic | PBI-10 — HPP and Pricing |
| Sprint | 9 |
| Estimasi | 3 SP |
| PIC | Faza — Cart, Checkout & Promo |
| Desainer Figma (reviewer UI) | Alan (FR-029) |
| Bergantung pada | 10.2 |

## Story

As a owner,
I want menetapkan harga retail dan harga agen berreferensi versi HPP,
So that checkout memakai harga resmi.

## Acceptance Criteria

1. **AC-10.4** Harga retail dan harga agen terdefinisi dengan referensi versi HPP (FR-029); harga agen baru efektif untuk checkout saat modul agen aktif (PBI-11, BRULE-11).

## Tasks

- [x] Tabel price lists retail/agen + tanggal efektif
- [x] Ganti implementasi `PriceQuote` (signature tetap, AD-14)
- [x] Audit perubahan harga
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
