---
id: "8-2"
title: "Tracking dan Timeline Pengiriman"
status: done
readiness: ready
priority: Must
estimate: 2 SP
sprint: "9"
assignee: "Sukma — Auth, Payment & Fulfillment"
depends_on: ["8.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/8-1-fulfillment-and-tracking.md
---

# Story 8.2 — Tracking dan Timeline Pengiriman

| Meta | Nilai |
|---|---|
| Status | Done |
| Epic | PBI-08 — Fulfillment and Tracking |
| Sprint | 9 |
| Estimasi | 2 SP |
| PIC | Sukma — Auth, Payment & Fulfillment |
| Desainer Figma (reviewer UI) | Alan (FR-020), Sukma (FR-021) |
| Bergantung pada | 8.1 |

## Story

As a pelanggan,
I want melihat timeline pengiriman yang mudah dipahami,
So that saya tahu kapan paket tiba.

## Acceptance Criteria

1. **AC-8.3** Pelanggan melihat status order dan timeline pengiriman dengan bahasa yang dapat dipahami (UC-009).
2. **AC-8.4** Nomor resi dapat diisi manual; polling tracking memakai TrackingPort dengan mock bila API provider belum tersedia (FR-020, FSD 1.5, OQ-02).
3. **AC-8.5** Setiap perubahan status fulfillment tercatat dan memicu notifikasi pelanggan (FR-021, via PBI-07).
4. **AC-8.6** Pengiriman COD gagal masuk proses rekonsiliasi dan pengembalian barang (RTS) (BRULE-10).

## Tasks

- [ ] `TrackingPort` mock + resi manual; job polling
- [ ] Mapping raw → status shipment; event `ShipmentStatusChanged` → notifikasi
- [ ] COD gagal → RTS + rekonsiliasi
- [ ] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/8-1-fulfillment-and-tracking.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
