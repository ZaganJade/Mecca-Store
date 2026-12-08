---
id: "13-2"
title: "Validasi Voucher di Checkout"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "10"
assignee: "Faza — Cart, Checkout & Promo"
depends_on: ["13.1", "5.4"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/13-1-promo-and-attribution.md
---

# Story 13.2 — Validasi Voucher di Checkout

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-13 — Promo and Attribution |
| Sprint | 10 |
| Estimasi | 3 SP |
| PIC | Faza — Cart, Checkout & Promo |
| Desainer Figma (reviewer UI) | Vito (FR-011) |
| Bergantung pada | 13.1, 5.4 |

## Story

As a pelanggan,
I want memakai voucher yang sah saat checkout,
So that diskon saya benar dan kuota tidak jebol.

## Acceptance Criteria

1. **AC-13.2** Kebijakan stacking dari setting `promo.max_vouchers` (fixture PRD §12A: maks. 1 voucher diskon item + 1 voucher `free_shipping`) ditegakkan; uji kombinasi yang diizinkan dan ditolak (BRULE-18, UC-019).
2. **AC-13.3** Voucher divalidasi penuh saat checkout; pengurangan kuota bersifat atomic sehingga tidak oversubscribed saat banyak checkout bersamaan (FR-011, AC-17, BRULE-29).

## Tasks

- [x] Ganti implementasi `PromotionEvaluator` (AD-14); alokasi diskon proporsional
- [x] Stacking `promo.max_vouchers`; kuota atomic (lockForUpdate)
- [x] Isi indikasi promo di cart (3.2); test konkuren kuota
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/13-1-promo-and-attribution.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
