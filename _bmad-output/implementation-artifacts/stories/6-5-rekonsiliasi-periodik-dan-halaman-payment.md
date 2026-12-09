---
id: "6-5"
title: "Rekonsiliasi Periodik dan Halaman Payment"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "8"
assignee: "Alan — Tech Lead & Platform"
depends_on: ["6.2", "6.4"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/6-1-payment-webhook-reconciliation.md
---

# Story 6.5 — Rekonsiliasi Periodik dan Halaman Payment

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-06 — Payment Webhook Reconciliation |
| Sprint | 8 |
| Estimasi | 3 SP |
| PIC | Alan — Tech Lead & Platform |
| Desainer Figma (reviewer UI) | Sukma (FR-015) |
| Bergantung pada | 6.2, 6.4 |

## Story

As a owner,
I want melihat payment, event, dan selisih rekonsiliasi lalu menyelesaikannya,
So that laporan pembayaran cocok dengan provider.

## Acceptance Criteria

1. **AC-6.5** Rekonsiliasi periodik membandingkan provider/internal. Manual paid/penyelesaian selisih wajib approval owner, reason dan activity log (AKS-05).
2. **AC-6.8** Admin dapat melihat payment/event/COD settlement/reconciliation sesuai permission; transisi tidak valid ditolak server-side.

## Tasks

- [x] Job rekonsiliasi via `fetchStatus`; `reconciliation_items`
- [x] Manual paid/resolusi butuh approval owner + reason + audit (AKS-05)
- [x] Halaman admin payment/event/COD sesuai permission
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- `ReconcilePayments` (tiap jam, dijadwalkan Story 18.2): payment online pending/expired/failed/cancelled 7 hari terakhir dicek lewat `PaymentGatewayPort::fetchStatus` di luar transaksi. Jika provider melaporkan paid: payment → under_review + satu `reconciliation_items` terbuka (`provider_paid`, atau `amount_mismatch` bila nominal beda) + audit `payment.reconciliation_mismatch`. Tidak pernah paid otomatis; job aman diulang (item terbuka tidak diduplikasi). Error provider untuk satu payment dicatat ke log lalu dilewati.
- `ResolveReconciliationItem` (owner-only, alasan wajib): `mark-paid` = under_review → paid + `PaymentPaid` + audit `payment.manual_paid`, hanya bila order masih `pending_payment`; `resolve` menutup item tanpa mengubah payment. Keduanya mengaudit `payment.reconciliation_resolved`. Selisih COD tetap lewat halaman settlement COD (6.4).
- Halaman `/admin/payments` (staf): payment + filter status, webhook terbaru (tanpa payload mentah), selisih terbuka; tombol penyelesaian hanya untuk owner, server tetap memeriksa ulang.
- Batas yang diketahui: jendela rekonsiliasi tetap 7 hari; daftar selisih menampilkan 50 item terbuka terbaru.
- Bukti: `tests/Feature/Payment/Story65ReconciliationTest.php`.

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
