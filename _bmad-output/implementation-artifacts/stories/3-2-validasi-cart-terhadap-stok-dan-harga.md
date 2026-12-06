---
id: "3-2"
title: "Validasi Cart terhadap Stok dan Harga"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "7"
assignee: "Faza — Cart, Checkout & Promo"
depends_on: ["3.1", "2.4"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/3-1-cart.md
---

# Story 3.2 — Validasi Cart terhadap Stok dan Harga

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-03 — Cart |
| Sprint | 7 |
| Estimasi | 2 SP |
| PIC | Faza — Cart, Checkout & Promo |
| Desainer Figma (reviewer UI) | Alan (FR-009), Sukma (FR-010) |
| Bergantung pada | 3.1, 2.4 |

## Story

As a pelanggan,
I want diberi tahu bila stok, harga, atau status produk berubah,
So that saya tidak kaget saat checkout.

## Acceptance Criteria

1. **AC-3.4** Jumlah yang melebihi stok tersedia dibatasi dan dijelaskan ke pengguna (UC-004 alternatif).
2. **AC-3.5** Perubahan harga atau status produk ditampilkan saat cart dibuka kembali (UC-004 alternatif).
3. **AC-3.7** Cart tidak mengurangi stok secara permanen; pengurangan hanya lewat reservation saat checkout (UC-004 pascakondisi, FR-022 di PBI-04).
4. **AC-3.8** Indikasi promo pada cart ditampilkan bila ada voucher yang relevan; validasi penuh voucher terjadi di checkout (PBI-13, FR-011).

## Tasks

- [x] Batasi qty via `StockAvailability` (tanpa reservasi)
- [x] Tandai perubahan harga/status saat cart dibuka
- [x] Slot indikasi promo (kosong sampai 13.2)
- [x] Test qty > available dibatasi; cart tidak mengubah stok
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/3-1-cart.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
