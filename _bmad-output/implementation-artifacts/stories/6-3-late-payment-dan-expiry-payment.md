---
id: "6-3"
title: "Late Payment dan Expiry Payment"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "8"
assignee: "Alan — Tech Lead & Platform"
depends_on: ["6.2", "4.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/6-1-payment-webhook-reconciliation.md
---

# Story 6.3 — Late Payment dan Expiry Payment

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-06 — Payment Webhook Reconciliation |
| Sprint | 8 |
| Estimasi | 2 SP |
| PIC | Alan — Tech Lead & Platform |
| Desainer Figma (reviewer UI) | Alan (FR-014) |
| Bergantung pada | 6.2, 4.2 |

## Story

As a sistem pembayaran,
I want menangani pembayaran terlambat dan order kedaluwarsa,
So that order mati tidak hidup lagi dan stok kembali.

## Acceptance Criteria

1. **AC-6.4** Payment datang setelah order expired/cancelled → under_review; tidak menghidupkan ulang order atau memakai reservation yang sudah dilepas (FSD 5.3.3/5.3.7).
2. **AC-6.6** Expiry order yang belum paid melepaskan reservation secara idempotent (T-O04, PBI-04).

## Tasks

- [x] Payment untuk order expired/cancelled → under_review
- [x] Event `PaymentExpired` → release reservasi idempotent
- [x] Test late payment tidak memakai reservasi yang sudah dilepas
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- `ExpireOverduePayments` (tiap menit): payment initiated/pending yang lewat `expires_at` → expired + audit `payment.expired` + `PaymentExpired`. Webhook `expired` juga mendispatch `PaymentExpired`. Payment COD (tanpa `expires_at`) tidak tersentuh.
- `ExpireOrderOnPaymentExpired` (Order): T-O04 dan `StockReservations::release(order, 'expired')` dalam satu transaksi (AD-12). Event ulang atau order yang sudah ditutup tidak berdampak.
- `ProcessPaymentEvent`: webhook paid untuk order cancelled/expired → under_review + reconciliation `late_payment`, tanpa `PaymentPaid`, sehingga order tidak hidup lagi dan reservasi yang dilepas tidak dipakai.
- Batas yang diketahui: jika provider asli memberi expiry lebih pendek dari order, order ikut expired saat attempt kedaluwarsa (tidak ada retry attempt baru). Pembatalan order unpaid (7.3) belum melepas reservasi secara langsung; reservasi dilepas oleh job expiry reservasi.
- Bukti: `tests/Feature/Payment/Story63LatePaymentTest.php`.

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
