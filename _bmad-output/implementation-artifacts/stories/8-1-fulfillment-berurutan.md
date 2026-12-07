---
id: "8-1"
title: "Fulfillment Berurutan"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "9"
assignee: "Sukma — Auth, Payment & Fulfillment"
depends_on: ["7.1", "6.4"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/8-1-fulfillment-and-tracking.md
---

# Story 8.1 — Fulfillment Berurutan

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-08 — Fulfillment and Tracking |
| Sprint | 9 |
| Estimasi | 3 SP |
| PIC | Sukma — Auth, Payment & Fulfillment |
| Desainer Figma (reviewer UI) | Faza (FR-019) |
| Bergantung pada | 7.1, 6.4 |

## Story

As a admin operasional,
I want memproses order confirmed sampai shipped secara berurutan,
So that pengiriman terkendali.

## Acceptance Criteria

1. **AC-8.1** Admin memproses order confirmed (online sudah paid atau COD eligible dengan payment pending): confirmed → processing → packed → shipped → delivered; kegagalan memakai order_status delivery_failed dan shipment_status failed. COD tidak harus paid sebelum fulfillment. Guard/RTS mengikuti FSD 5.3.2–5.3.4; lompatan ditolak server-side (BRULE-28, AC-06, UC-012).
2. **AC-8.2** Langkah packing, pembuatan label, dan handover tercatat pada order (FR-019).
3. **AC-8.7** Fulfilled order tidak dapat dibatalkan jalur biasa; mengikuti kebijakan retur (BRULE-08, FSD 5.3.2).

## Tasks

- [x] Aksi processing → packed → shipped; COD boleh tanpa paid
- [x] `ShippingPort::createShipment` + label; event `ShipmentCreated` (commit stok COD)
- [x] Order fulfilled tidak bisa cancel biasa
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/8-1-fulfillment-and-tracking.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
