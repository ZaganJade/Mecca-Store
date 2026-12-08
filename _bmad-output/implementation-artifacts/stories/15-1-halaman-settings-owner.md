---
id: "15-1"
title: "Halaman Settings Owner"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "11"
assignee: "Faza — Cart, Checkout & Promo"
depends_on: ["18.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/15-1-settings-permission-audit-security.md
---

# Story 15.1 — Halaman Settings Owner

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-15 — Settings Permission Audit Security |
| Sprint | 11 |
| Estimasi | 3 SP |
| PIC | Faza — Cart, Checkout & Promo |
| Desainer Figma (reviewer UI) | Fernandito (FR-042) |
| Bergantung pada | 18.2 |

## Story

As a owner,
I want mengubah setting kebijakan toko,
So that kebijakan dapat diganti tanpa ubah kode.

## Acceptance Criteria

1. **AC-15.1** Owner mengelola setting PRD §12A (COD, threshold opname, return window, floor margin, stacking, nilai keamanan) melalui halaman Settings; nilai seed adalah fixture dev, bukan nilai produksi (UC-023, FR-042).
2. **AC-15.7** Semua perubahan konfigurasi dan permission masuk activity log (BRULE-26).
3. **AC-15.8** Error tetap jelas; operasi konfigurasi kritis atomic (AC-17).

## Tasks

- [x] UI edit setting PRD §12A (validasi tipe)
- [x] Perubahan atomic + audit
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/15-1-settings-permission-audit-security.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [x] Semua AC lolos; test Pest hijau di CI.
- [x] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17).
- [x] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [x] Perubahan kritis masuk activity log (BRULE-26).
- [ ] Migration + seed bersih dari nol; code review oleh anggota lain lolos.
