---
id: "12-4"
title: "Refund Terkendali"
status: done
readiness: ready
priority: Must
estimate: 3 SP
sprint: "10"
assignee: "Sukma — Auth, Payment & Fulfillment"
depends_on: ["12.2", "6.5"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/12-1-return-refund-replacement.md
---

# Story 12.4 — Refund Terkendali

| Meta | Nilai |
|---|---|
| Status | Done |
| Epic | PBI-12 — Return Refund Replacement |
| Sprint | 10 |
| Estimasi | 3 SP |
| PIC | Sukma — Auth, Payment & Fulfillment |
| Desainer Figma (reviewer UI) | Sukma (FR-037) |
| Bergantung pada | 12.2, 6.5 |

## Story

As a owner,
I want memproses refund parsial/penuh tanpa melebihi nominal terbayar,
So that uang keluar tidak berlebih.

## Acceptance Criteria

1. **AC-12.5** Total refunds processing + succeeded per payment tidak melebihi eligible paid amount, termasuk refund parsial/concurrent. Refund meminta reason/konfirmasi dan approval owner di atas threshold (AKS-04). Provider dipanggil di luar transaksi DB; guard/ledger atomic. failed masuk rekonsiliasi lalu retry idempotent ke processing (FSD 5.3.3, BRULE-07, AC-05).

## Tasks

- [ ] `Refunds::request` + `PaymentGatewayPort::refund` di luar transaksi
- [ ] Guard processing+succeeded ≤ eligible paid; idempotency_key = return_number
- [ ] Approval di atas `refund.approval_threshold`; COD transfer manual
- [ ] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/12-1-return-refund-replacement.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
