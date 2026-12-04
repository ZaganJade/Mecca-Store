---
id: "7-1"
title: "Model Order dan State Machine"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "8"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["18.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/7-1-order-invoice-cancellation-notification.md
---

# Story 7.1 — Model Order dan State Machine

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-07 — Order Invoice Cancellation Notification |
| Sprint | 8 |
| Estimasi | 2 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Fernandito (FR-017) |
| Bergantung pada | 18.2 |

## Story

As a admin,
I want setiap order punya nomor unik dan status yang hanya berpindah sesuai aturan,
So that transaksi dapat ditelusuri tanpa status liar.

## Acceptance Criteria

1. **AC-7.1** Order memiliki nomor referensi unik dan dapat ditelusuri end-to-end (BRULE-01).
2. **AC-7.8** Transisi status tidak valid ditolak server-side dengan pesan jelas (BRULE-28, AC-17).
3. **AC-7.9** Tidak ada status atau jalur untuk pre-order maupun Purchase Order (AC-16).

## Tasks

- [x] Tabel orders/order_items/order_status_histories modul Order
- [x] `order_number` unik (AD-10); `OrderTransitions::apply` sesuai FSD 5.3.2
- [x] Tanpa status pre-order/PO; test transisi invalid ditolak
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
