---
id: "11-1"
title: "Admin Pelanggan"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "10"
assignee: "Vito — Catalog & Inventory"
depends_on: ["7.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/11-1-customer-and-agent.md
---

# Story 11.1 — Admin Pelanggan

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-11 — Customer and Agent |
| Sprint | 10 |
| Estimasi | 2 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Faza (FR-032) |
| Bergantung pada | 7.2 |

## Story

As a admin,
I want melihat daftar pelanggan, riwayat order, dan mencatat catatan layanan,
So that layanan pelanggan konsisten.

## Acceptance Criteria

1. **AC-11.1** Admin dapat melihat daftar pelanggan, riwayat order, dan mencatat catatan layanan (FR-032, UC-017).
2. **AC-11.7** Pelanggan hanya melihat data miliknya; agen tidak melihat data agen lain (FSD 2.4).

## Tasks

- [x] Halaman daftar/detail pelanggan + catatan
- [x] Scope data: pelanggan hanya data sendiri; agen tidak lihat agen lain
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/11-1-customer-and-agent.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [ ] Semua AC lolos; test Pest hijau di CI.
- [x] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17). Tidak ada transisi status pada story ini.
- [x] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [x] Perubahan kritis masuk activity log (BRULE-26).
- [x] Migration + seed bersih dari nol; code review oleh anggota lain lolos.
