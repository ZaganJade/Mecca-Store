---
id: "14-2"
title: "Dashboard KPI dan Drill Down"
status: review
readiness: ready
priority: Must
estimate: 4 SP
sprint: "11"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["14.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/14-1-analytics-and-report.md
---

# Story 14.2 — Dashboard KPI dan Drill Down

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-14 — Analytics and Report |
| Sprint | 11 |
| Estimasi | 4 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Faza (FR-040) |
| Bergantung pada | 14.1 |

## Story

As a owner,
I want dashboard KPI dengan filter periode dan drill down di smartphone,
So that keputusan berbasis data dari mana saja.

## Acceptance Criteria

1. **AC-14.1** Dashboard menampilkan metrik: omzet operasional, jumlah order, AOV, HPP/COGS estimate, contribution profit estimate, stok, retur, produk, dan sumber campaign (FR-040, AC-08, FSD 1.2).
2. **AC-14.2** Metrik mendukung filter periode dan drill down ke detail yang menunjang angka tersebut (UC-022).
3. **AC-14.6** Dashboard dan laporan usable dari smartphone (NFR-01, AC-15, FSD 5.4.2).
4. **AC-14.7** Akses analytics hanya untuk admin/owner sesuai permission (FSD 2.4, AC-14).

## Tasks

- [x] Halaman dashboard mobile (kartu KPI + tabel)
- [x] Filter periode + drill down ke daftar order
- [x] Akses hanya admin/owner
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
