---
id: "7-4"
title: "Notifikasi Email Order"
status: review
readiness: ready
priority: Must
estimate: 1 SP
sprint: "8"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["7.1", "1.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/7-1-order-invoice-cancellation-notification.md
---

# Story 7.4 — Notifikasi Email Order

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-07 — Order Invoice Cancellation Notification |
| Sprint | 8 |
| Estimasi | 1 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Sukma (FR-021) |
| Bergantung pada | 7.1, 1.2 |

## Story

As a pelanggan,
I want mendapat email saat order dibuat, dibayar, dibatalkan,
So that saya tahu status order tanpa membuka web.

## Acceptance Criteria

1. **AC-7.7** Notifikasi email dikirim pada peristiwa order utama (order dibuat, dibayar, dibatalkan) melalui EmailPort dengan mock (FR-021, FSD 1.5).

## Tasks

- [x] Listener queued `OrderPlaced`/`PaymentPaid`/order cancelled → `EmailPort`
- [x] Template email; idempotent per event_id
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
