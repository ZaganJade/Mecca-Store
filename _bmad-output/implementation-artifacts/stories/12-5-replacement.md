---
id: "12-5"
title: "Replacement"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "10"
assignee: "Vito — Catalog & Inventory"
depends_on: ["12.3", "8.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/12-1-return-refund-replacement.md
---

# Story 12.5 — Replacement

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-12 — Return Refund Replacement |
| Sprint | 10 |
| Estimasi | 2 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Sukma (FR-037) |
| Bergantung pada | 12.3, 8.1 |

## Story

As a pelanggan,
I want menerima barang pengganti,
So that masalah selesai tanpa refund.

## Acceptance Criteria

1. **AC-12.6** Replacement memiliki referensi order, shipment, dan movement tersendiri (BRULE-22).

## Tasks

- [x] Replacement order/shipment/movement dengan referensi sendiri
- [x] Test referensi terhubung ke retur asal
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)
- [x] Integrasi order nol bertanda replacement, reservasi stok, shipment/movement nyata

## Dev Notes

+- Integrasi nyata (opsi 1, disetujui Vito): order pengganti **bernilai nol**
+  dengan penanda `orders.kind = replacement`, bukan penjualan baru. Tidak
+  memicu OrderPlaced/COD settlement/profit snapshot/email. Nomor order,
+  invoice, dan reservasi stok tetap sendiri; order asal tidak berubah.
+- Alur: setelah inspeksi `inspected` dengan resolusi replacement, admin membuat
+  order pengganti. Stok direservasi; fulfillment memakai alur Shipping yang ada,
+  sehingga muncul shipment dan movement `OUT` nyata. Saat shipment dibuat,
+  referensi shipment/movement ditautkan dan retur menjadi `completed` (T-R10)
+  dengan `resolution_reference` nomor order pengganti. Kegagalan stok membatalkan
+  seluruh transaksi (tidak ada order/replacement menggantung).
+- Dashboard/KPI hanya menghitung `kind = sale`; order pengganti tetap tampil
+  di halaman order admin dengan label khusus. Referensi dapat dilihat pelanggan
+  tanpa membocorkan HPP/harga.
+- 6 test integrasi 12.5 (67 assertion) PASS, termasuk rollback stok, duplikat,
+  RBAC, dan shipment/movement nyata. Suite Return/Checkout/Shipping/Inventory/
+  Analytics 168 test / 1682 assertion PASS; full suite 506/507 PASS (satu error
  baseline workflow #36); PHPStan 0 error; tsc/build PASS.
+
 - Detail FSD, rule, dan tasks asli PBI: `../pbi-source/12-1-return-refund-replacement.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [x] Semua AC lolos; test Pest hijau di CI.
- [x] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17).
- [ ] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [x] Perubahan kritis masuk activity log (BRULE-26).
- [x] Migration + seed bersih dari nol.
