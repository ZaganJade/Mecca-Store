---
id: "14-1"
title: "Read Model Metrik dan Uji Metric Dictionary"
status: done
readiness: ready
priority: Must
estimate: 4 SP
sprint: "11"
assignee: "Sukma — Auth, Payment & Fulfillment"
depends_on: ["10.4", "12.4", "13.3"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/14-1-analytics-and-report.md
---

# Story 14.1 — Read Model Metrik dan Uji Metric Dictionary

| Meta | Nilai |
|---|---|
| Status | Done |
| Epic | PBI-14 — Analytics and Report |
| Sprint | 11 |
| Estimasi | 4 SP |
| PIC | Sukma — Auth, Payment & Fulfillment |
| Desainer Figma (reviewer UI) | — |
| Bergantung pada | 10.4, 12.4, 13.3 |

## Story

As a owner,
I want angka metrik dihitung dari satu definisi,
So that dashboard dapat dipercaya.

## Acceptance Criteria

1. **AC-14.3** Angka konsisten dengan sumber order, inventory, retur, dan attribution; profit dengan komponen tidak lengkap tetap ditandai estimate / HPP incomplete (BRULE-15, BRULE-16).
2. **AC-14.8** Angka diuji terhadap metric dictionary dan 4 contoh transaksi PRD §12A: basis paid/settled, refund pada periode refund, shipping charged dipisah, denominator AOV, filter waktu Asia/Jakarta, label estimate/incomplete (BRULE-25/30, ARC-P06).

## Tasks

- [x] Query/read model Analytics (baca saja, AD-9)
- [x] Implementasi definisi PRD §12A
- [x] Test 4 contoh transaksi PRD §12A
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Diimplementasikan di PR #77 (hidayatullah-png) dan masuk `main` lewat PR #79 (2026-12-10) setelah digabung dengan retur 12.x. Perbaikan saat integrasi: `recognizedOrders()` kembali memfilter `orders.kind = 'sale'` (order pengganti 12.5 tidak diakui), dan pembalikan HPP memakai nilai nyata modul Return (`resellable`, `restocked`); fixture test memakai enum `InspectionResult`.
- Bukti: `composer ci:check` 669/669 test lulus; CI GitHub hijau.
- Belum tercakup (sudah ada sebelum story ini): hitungan low stock dashboard memakai ambang global `inventory.low_stock_threshold`, belum ambang per-SKU Story 9.3.

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/14-1-analytics-and-report.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
