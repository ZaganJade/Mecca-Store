---
id: "13-3"
title: "Atribusi Campaign"
status: in-progress
readiness: ready
priority: Must
estimate: 2 SP
sprint: "10"
assignee: "Vito — Catalog & Inventory"
depends_on: ["5.4"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/13-1-promo-and-attribution.md
---

# Story 13.3 — Atribusi Campaign

| Meta | Nilai |
|---|---|
| Status | In Progress |
| Epic | PBI-13 — Promo and Attribution |
| Sprint | 10 |
| Estimasi | 2 SP |
| PIC | Vito — mengambil alih dari Alan (2026-12-06) |
| Desainer Figma (reviewer UI) | Alan (FR-038) |
| Bergantung pada | 5.4 |

## Story

As a owner,
I want sumber campaign tersimpan di session dan order,
So that efektivitas promosi terukur.

## Acceptance Criteria

1. **AC-13.4** Parameter campaign tersimpan pada session dan ditulis ke order saat checkout bila ada (FR-038, UC-020, AC-11).
2. **AC-13.5** Order tanpa parameter dikelompokkan Direct/Unknown (BRULE-24).
3. **AC-13.6** Rekap voucher dan sumber per order tersedia untuk konsumsi analytics (PBI-14) (AC-11).

## Tasks

- [x] Middleware simpan UTM tersanitasi (SEC-05) ke session
- [x] Tulis ke order saat checkout; tanpa parameter → Direct/Unknown
- [x] Rekap per order untuk dibaca Analytics
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- PIC baseline Alan; diambil alih Vito atas permintaan 2026-12-06.
  Snapshot dipasang pada `Order/Actions/OpenOrder` via kontrak Promotion.
  Integrasi HTTP checkout 5.4 telah diuji: campaign → sesi → konfirmasi →
  snapshot order/rekap atribusi; 12 regression test placement termasuk rollback.
  Full quality gate dan review manusia belum diklaim selesai.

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
