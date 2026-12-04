---
id: "3-1"
title: "Cart Tamu dan Akun"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "7"
assignee: "Faza — Cart, Checkout & Promo"
depends_on: ["2.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/3-1-cart.md
---

# Story 3.1 — Cart Tamu dan Akun

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-03 — Cart |
| Sprint | 7 |
| Estimasi | 3 SP |
| PIC | Faza — Cart, Checkout & Promo |
| Desainer Figma (reviewer UI) | Alan (FR-009) |
| Bergantung pada | 2.2 |

## Story

As a pelanggan,
I want menambah, menggabung, mengubah, dan menghapus item cart,
So that item yang ingin saya beli tersimpan sampai checkout.

## Acceptance Criteria

1. **AC-3.1** SKU aktif dengan jumlah lebih dari nol dapat ditambahkan ke cart (UC-004 prasyarat).
2. **AC-3.2** Item dengan SKU yang sama digabung menjadi satu baris (UC-004).
3. **AC-3.3** Pengguna dapat mengubah jumlah atau menghapus item; subtotal dihitung ulang (UC-004).
4. **AC-3.6** Cart tersimpan untuk sesi pengunjung dan terhubung ke akun saat login (UC-004 pascakondisi).

## Tasks

- [x] Migrasi cart/cart_items modul Checkout (DAT-17)
- [x] Cart session tamu digabung ke akun saat login
- [x] Halaman cart mobile + subtotal dari server (AD-10)
- [x] Test merge SKU sama, ubah qty, hapus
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
