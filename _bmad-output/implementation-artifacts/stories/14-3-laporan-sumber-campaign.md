---
id: "14-3"
title: "Laporan Sumber Campaign"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "11"
assignee: "Faza — Cart, Checkout & Promo"
depends_on: ["14.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/14-1-analytics-and-report.md
---

# Story 14.3 — Laporan Sumber Campaign

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-14 — Analytics and Report |
| Sprint | 11 |
| Estimasi | 2 SP |
| PIC | Faza — Cart, Checkout & Promo |
| Desainer Figma (reviewer UI) | Faza (FR-040) |
| Bergantung pada | 14.1 |

## Story

As a owner,
I want melihat performa per sumber campaign termasuk Direct/Unknown,
So that saya tahu kanal mana yang efektif.

## Acceptance Criteria

1. **AC-14.4** Sumber campaign menampilkan kelompok termasuk Direct/Unknown untuk order tanpa parameter (BRULE-24).

## Tasks

- [x] Tabel/ grafik sumber campaign dari read model
- [x] Test pengelompokan Direct/Unknown
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/14-1-analytics-and-report.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
