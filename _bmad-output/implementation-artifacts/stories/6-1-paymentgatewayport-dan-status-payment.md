---
id: "6-1"
title: "PaymentGatewayPort dan Status Payment"
status: done
readiness: ready
priority: Must
estimate: 3 SP
sprint: "8"
assignee: "Sukma — Auth, Payment & Fulfillment"
depends_on: ["7.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/6-1-payment-webhook-reconciliation.md
---

# Story 6.1 — PaymentGatewayPort dan Status Payment

| Meta | Nilai |
|---|---|
| Status | Done |
| Epic | PBI-06 — Payment Webhook Reconciliation |
| Sprint | 8 |
| Estimasi | 3 SP |
| PIC | Sukma — Auth, Payment & Fulfillment |
| Desainer Figma (reviewer UI) | Alan (FR-014) |
| Bergantung pada | 7.1 |

## Story

As a pelanggan,
I want mendapat instruksi bayar online untuk order saya,
So that saya bisa membayar dengan aman.

## Acceptance Criteria

1. **AC-6.1** Payment mengikuti initiated/pending/paid/failed/expired/cancelled/under_review/partially_refunded/refunded serta seluruh transisi FSD 5.3.3; browser redirect tidak menentukan paid.
2. **AC-6.9** Mock gateway menguji sukses/gagal/expired/duplikat, signature/replay invalid, mismatch, late payment, COD collected/settled/discrepancy; tanpa panggilan provider asli.

## Tasks

- [ ] `PaymentGatewayPort` + `MockPaymentGateway` (skenario dari nominal) (AD-11)
- [ ] Tabel payments + enum status FSD 5.3.3
- [ ] `createCharge` dipanggil di luar transaksi DB
- [ ] Test seluruh transisi valid/invalid
- [ ] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/6-1-payment-webhook-reconciliation.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
