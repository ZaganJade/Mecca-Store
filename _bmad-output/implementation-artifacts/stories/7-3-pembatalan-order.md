---
id: "7-3"
title: "Pembatalan Order"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "8"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["7.1", "4.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/7-1-order-invoice-cancellation-notification.md
---

# Story 7.3 — Pembatalan Order

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-07 — Order Invoice Cancellation Notification |
| Sprint | 8 |
| Estimasi | 2 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Vito (FR-018) |
| Bergantung pada | 7.1, 4.2 |

## Story

As a pelanggan atau admin,
I want membatalkan order pada status yang diizinkan,
So that pembatalan tidak merusak stok dan pembayaran.

## Acceptance Criteria

1. **AC-7.5** Pembatalan hanya diizinkan pada status yang diizinkan matriks; reservation dilepas; bila sudah dibayar, pembatalan menghasilkan jalur refund (FSD 5.3.2, FR-018).
2. **AC-7.6** Pembatalan setelah shipped mengikuti kebijakan retur kecuali owner memberi exception (BRULE-08).

## Tasks

- [x] Aksi cancel + reason; release reservasi via event
- [x] Sudah dibayar → jalur refund (disambung 12.4)
- [x] Setelah shipped hanya exception owner (approval)
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/7-1-order-invoice-cancellation-notification.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
