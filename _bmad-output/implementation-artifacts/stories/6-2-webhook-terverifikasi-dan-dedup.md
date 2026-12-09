---
id: "6-2"
title: "Webhook Terverifikasi dan Dedup"
status: done
readiness: ready
priority: Must
estimate: 3 SP
sprint: "8"
assignee: "Sukma — Auth, Payment & Fulfillment"
depends_on: ["6.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/6-1-payment-webhook-reconciliation.md
---

# Story 6.2 — Webhook Terverifikasi dan Dedup

| Meta | Nilai |
|---|---|
| Status | Done |
| Epic | PBI-06 — Payment Webhook Reconciliation |
| Sprint | 8 |
| Estimasi | 3 SP |
| PIC | Sukma — Auth, Payment & Fulfillment |
| Desainer Figma (reviewer UI) | Sukma (FR-015) |
| Bergantung pada | 6.1 |

## Story

As a sistem pembayaran,
I want menerima webhook yang diverifikasi dan diproses sekali,
So that status paid dapat dipercaya.

## Acceptance Criteria

1. **AC-6.2** Signature invalid atau event melewati replay window ditolak; referensi/amount tidak cocok → under_review dan reconciliation_items, bukan paid (SEC-06).
2. **AC-6.3** Event unik pada (provider, provider_event_id); duplikat tidak menggandakan order/payment atau efek stok (BRULE-06, AC-03).

## Tasks

- [ ] `routes/webhooks.php` tanpa CSRF; simpan raw ke `payment_events` unik (provider, provider_event_id)
- [ ] Verifikasi signature/replay/amount/reference; mismatch → under_review
- [ ] Job `ProcessPaymentEvent` + event `PaymentPaid/Failed`
- [ ] Test duplikat, signature invalid, replay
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
