---
id: "5-1"
title: "Checkout: Identitas, Alamat, dan Ringkasan"
status: in-progress
readiness: ready
priority: Must
estimate: 3 SP
sprint: "8"
assignee: "Vito — Catalog & Inventory"
depends_on: ["3.2", "1.3"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/5-1-checkout-shipping-cod.md
---

# Story 5.1 — Checkout: Identitas, Alamat, dan Ringkasan

| Meta | Nilai |
|---|---|
| Status | In Progress |
| Epic | PBI-05 — Checkout Shipping COD |
| Sprint | 8 |
| Estimasi | 3 SP |
| PIC | Vito — mengambil alih dari Faza (2026-12-06) |
| Desainer Figma (reviewer UI) | Sukma (FR-010), Faza (FR-002) |
| Bergantung pada | 3.2, 1.3 |

## Story

As a pelanggan,
I want memilih alamat dan melihat ringkasan sebelum konfirmasi,
So that saya yakin order sudah benar.

## Acceptance Criteria

1. **AC-5.1** Checkout hanya dapat dijalankan dari cart tidak kosong oleh pengguna yang telah masuk atau identitas wajib yang diisikan (UC-005 prasyarat).
2. **AC-5.2** Alamat pengiriman dapat dipilih dari alamat tersimpan atau diisi baru (UC-005; FR-002).
3. **AC-5.6** Ringkasan order ditampilkan dan dikonfirmasi sebelum order dibentuk (UC-005).

## Tasks

- [x] Halaman checkout multi-langkah mobile
- [x] Pilih alamat tersimpan atau isi baru
- [x] Ringkasan dari server; tombol konfirmasi tunggal
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- PIC baseline Faza; diambil alih Vito sesuai handoff 2026-12-06.
  Preview alamat → pengiriman/pembayaran → ringkasan berjalan melalui HTTP
  dan browser 360px (tanpa overflow, error konsol, atau request gagal).
  Belum membentuk order sampai Story 5.4; tombol konfirmasi masih disabled.
  Kontrak Catalog/Customer menjaga scope alamat/berat/SKU; PriceQuote memakai
  harga retail/agen yang sudah tersedia dan menyembunyikan HPP dari props.
- 5 test checkout + 7 test Shipping: 12 PASS / 118 assertion. Build/tsc PASS.
  PHPStan tetap 11 error baseline di Order/Payment; belum seluruh DoD.

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/5-1-checkout-shipping-cod.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
