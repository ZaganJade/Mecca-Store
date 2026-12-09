---
id: "9-3"
title: "Low Stock Alert"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "9"
assignee: "Alan — Tech Lead & Platform"
depends_on: ["4.1", "18.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/9-1-inventory-movement-opname-low-stock.md
---

# Story 9.3 — Low Stock Alert

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-09 — Inventory Movement Opname Low Stock |
| Sprint | 9 |
| Estimasi | 2 SP |
| PIC | Alan — Tech Lead & Platform |
| Desainer Figma (reviewer UI) | Vito (FR-025) |
| Bergantung pada | 4.1, 18.2 |

## Story

As a admin,
I want daftar SKU yang stoknya menipis,
So that saya bisa restock tepat waktu.

## Acceptance Criteria

1. **AC-9.5** Low stock: threshold per SKU; job scan menghasilkan daftar SKU di bawah threshold (FR-025).

## Tasks

- [x] Threshold per SKU, default `inventory.low_stock_threshold`
- [x] Job scan + event `StockLow` → notifikasi admin
- [x] Halaman daftar low stock
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Ambang per SKU: kolom nullable `stock_balances.low_stock_threshold`; null = Settings `inventory.low_stock_threshold`. Kondisi menipis: tersedia (on hand - reserved) <= ambang, termasuk stok habis. Ubah ambang dari `/admin/inventory/low-stock?all=1`; perubahan tercatat `inventory.low_stock_threshold_changed`.
- `ScanLowStock` (tiap jam, dijadwalkan Story 18.2): satu event `StockLow` per scan berisi SKU yang belum dialertkan hari itu (tanggal Asia/Jakarta, kunci `JobExecution`), jadi staf menerima pengingat harian selama stok masih menipis, bukan email tiap jam.
- `SendStockLowAlert` (Notification): email digest ke admin/owner yang tidak nonaktif lewat `EmailPort`; idempotent per (event, penerima) via `notification_deliveries`. Penerima dari kontrak baru `Identity\Contracts\StaffDirectory`.
- Halaman `/admin/inventory/low-stock` (staf) dengan tautan dari halaman stok per SKU.
- Bukti: `tests/Feature/Inventory/LowStockAlertTest.php`.

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/9-1-inventory-movement-opname-low-stock.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
