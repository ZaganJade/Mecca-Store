---
id: "4-2"
title: "Reservasi Stok dengan Expiry"
status: in-progress
readiness: ready
priority: Must
estimate: 3 SP
sprint: "8"
assignee: "Vito — Catalog & Inventory"
depends_on: ["4.1", "18.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/4-1-stock-balance-and-reservation.md
---

# Story 4.2 — Reservasi Stok dengan Expiry

| Meta | Nilai |
|---|---|
| Status | In Progress |
| Epic | PBI-04 — Stock Balance and Reservation |
| Sprint | 8 |
| Estimasi | 3 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Alan (FR-022) |
| Bergantung pada | 4.1, 18.2 |

## Story

As a sistem toko,
I want mereservasi stok saat checkout dan melepasnya saat expired/batal,
So that tidak terjadi overselling.

## Acceptance Criteria

1. **AC-4.2** Checkout membuat reservation per SKU; reservation yang tidak dibayar kedaluwarsa dan dilepas otomatis secara idempotent (BRULE-04, T-O04).
2. **AC-4.3** Pembatalan atau kedaluwarsa order melepaskan reservation dan mengembalikan saldo (T-O04).
3. **AC-4.6** Operasi bersamaan (dua checkout SKU sama) menghasilkan saldo benar tanpa overselling (locking/transaksi, NFR-03, BRULE-29).

## Tasks

- [ ] `StockReservations::reserve/release/commit` idempotent per order
- [ ] Job expiry memakai `checkout.online_payment_expiry_minutes` / `checkout.cod_confirm_expiry_hours`
- [ ] Test konkuren dua checkout SKU sama (lockForUpdate)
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
