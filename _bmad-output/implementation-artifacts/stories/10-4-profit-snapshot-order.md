---
id: "10-4"
title: "Profit Snapshot Order"
status: review
readiness: ready
priority: Must
estimate: 4 SP
sprint: "9"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["10.1", "7.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/10-1-hpp-and-pricing.md
---

# Story 10.4 — Profit Snapshot Order

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-10 — HPP and Pricing |
| Sprint | 9 |
| Estimasi | 4 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Sukma (FR-031) |
| Bergantung pada | 10.1, 7.1 |

## Story

As a owner,
I want snapshot HPP, fee, ongkir, promo, dan profit estimate per order,
So that profit operasional dapat diestimasi.

## Acceptance Criteria

1. **AC-10.6** Snapshot DAT-19 menyimpan HPP, payment fee, shipping subsidy, promo, shipping charged, actual shipping, biaya transaksi tersedia, contribution profit estimate dan is_complete; snapshot harga/diskon tetap pada order (FR-031, BRULE-02/15/17).
2. **AC-10.7** Contribution profit dihitung per unit transaksi sesuai rumus BRULE-15.
3. **AC-10.8** Profit dengan komponen biaya tidak lengkap ditandai estimate / HPP incomplete (BRULE-16).

## Tasks

- [x] Tabel `order_profit_snapshots` (DAT-19) + `is_complete`
- [x] Rumus sesuai metric dictionary PRD §12A
- [x] Test contoh transaksi Paid & refund parsial PRD §12A
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/10-1-hpp-and-pricing.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
