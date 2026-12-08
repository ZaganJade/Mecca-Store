---
id: "5-3"
title: "Kelayakan COD"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "8"
assignee: "Vito — Catalog & Inventory"
depends_on: ["18.2", "2.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/5-1-checkout-shipping-cod.md
---

# Story 5.3 — Kelayakan COD

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-05 — Checkout Shipping COD |
| Sprint | 8 |
| Estimasi | 2 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Faza (FR-013) |
| Bergantung pada | 18.2, 2.2 |

## Story

As a pelanggan,
I want melihat opsi COD hanya bila memenuhi aturan,
So that COD tidak dipakai di luar kebijakan toko.

## Acceptance Criteria

1. **AC-5.5** COD hanya dapat dipilih bila memenuhi aturan: coverage wilayah, nilai maksimum, kelayakan produk, dan profil pengguna (FR-013, BRULE-09, UC-007).

## Tasks

- [x] Rule COD: `cod.areas`, `cod.max_order_value`, `cod_eligible`, histori gagal
- [x] Flag `cod_eligible` pada produk
- [x] Test tiap rule menolak COD
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/5-1-checkout-shipping-cod.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [ ] Semua AC lolos; test Pest hijau di CI.
- [x] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17). Story ini tidak mengubah status order; evaluasi COD read-only di server.
- [x] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [x] Perubahan kritis masuk activity log (BRULE-26). Tidak ada mutasi status/data pada evaluasi COD.
- [x] Migration + seed bersih dari nol; code review oleh anggota lain lolos.
