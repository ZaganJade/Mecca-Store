---
id: "15-3"
title: "Viewer Activity Log"
status: review
readiness: ready
priority: Must
estimate: 1 SP
sprint: "11"
assignee: "Vito — Catalog & Inventory"
depends_on: ["1.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/15-1-settings-permission-audit-security.md
---

# Story 15.3 — Viewer Activity Log

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-15 — Settings Permission Audit Security |
| Sprint | 11 |
| Estimasi | 1 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Fernandito (FR-042) |
| Bergantung pada | 1.2 |

## Story

As a owner,
I want melihat activity log dengan filter,
So that semua perubahan kritis dapat diaudit.

## Acceptance Criteria

1. **AC-15.3** Activity log menampilkan perubahan kritis (produk, harga, order, inventory, konfigurasi, permission) dengan filter objek/pengguna/waktu (BRULE-26, FR-042).

## Tasks

- [x] Halaman log (owner saja) filter objek/pengguna/waktu, data termasking
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/15-1-settings-permission-audit-security.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [ ] Semua AC lolos; test Pest hijau di CI.
- [x] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17). Halaman ini read-only; log append-only.
- [x] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [x] Perubahan kritis masuk activity log (BRULE-26).
- [x] Migration + seed bersih dari nol.
