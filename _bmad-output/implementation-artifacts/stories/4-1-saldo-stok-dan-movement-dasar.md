---
id: "4-1"
title: "Saldo Stok dan Movement Dasar"
status: ready-for-dev
readiness: ready
priority: Must
estimate: 2 SP
sprint: "8"
assignee: "Vito — Catalog & Inventory"
depends_on: ["2.4"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/4-1-stock-balance-and-reservation.md
---

# Story 4.1 — Saldo Stok dan Movement Dasar

| Meta | Nilai |
|---|---|
| Status | Ready for Dev |
| Epic | PBI-04 — Stock Balance and Reservation |
| Sprint | 8 |
| Estimasi | 2 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Alan (FR-022) |
| Bergantung pada | 2.4 |

## Story

As a admin,
I want melihat saldo on hand, reserved, available per SKU,
So that stok yang ditampilkan ke pelanggan akurat.

## Acceptance Criteria

1. **AC-4.1** Saldo per SKU menyimpan on hand, reserved, dan available dengan aturan available = on hand − reserved dan tidak boleh negatif (BRULE-03, AC-07).
2. **AC-4.4** Setiap perubahan saldo melalui movement yang tercatat (FR-022; UI movement penuh di PBI-09).
3. **AC-4.5** Availability pada katalog/detail (PBI-02) terhubung ke kolom available riil (FR-008).
4. **AC-4.7** Admin dapat melihat dan mencari saldo per SKU (ARC-M04).

## Tasks

- [ ] Tambah kolom reserved + tabel `stock_movements` append-only
- [ ] Ganti implementasi `StockAvailability` ke saldo riil (tanpa ubah signature)
- [ ] Halaman admin saldo per SKU + pencarian
- [ ] Test available = on_hand − reserved ≥ 0
- [ ] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/4-1-stock-balance-and-reservation.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
