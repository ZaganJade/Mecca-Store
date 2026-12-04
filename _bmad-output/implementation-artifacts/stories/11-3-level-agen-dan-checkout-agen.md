---
id: "11-3"
title: "Level Agen dan Checkout Agen"
status: in-progress
readiness: ready
priority: Must
estimate: 3 SP
sprint: "10"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["11.2", "10.3"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/11-1-customer-and-agent.md
---

# Story 11.3 — Level Agen dan Checkout Agen

| Meta | Nilai |
|---|---|
| Status | In Progress |
| Epic | PBI-11 — Customer and Agent |
| Sprint | 10 |
| Estimasi | 3 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Alan (FR-033), Vito (FR-034) |
| Bergantung pada | 11.2, 10.3 |

## Story

As a agen active,
I want berbelanja dengan harga level saya dan minimum order yang divalidasi,
So that saya mendapat harga sesuai kesepakatan.

## Acceptance Criteria

1. **AC-11.4** Level agen dan price list efektif per level dapat dikelola dengan referensi harga PBI-10 (FR-033, BRULE-11).
2. **AC-11.5** Checkout agen memakai harga agen dan memvalidasi minimum order (BRULE-12, FR-034) — menyalakan rule yang disiapkan di PBI-05.

## Tasks

- [x] Seed level Silver/Gold PRD §12A + visibilitas stok per level
- [ ] Aktifkan hook rule agen di checkout 5.4 + harga agen di `PriceQuote`
- [x] Voucher retail tidak berlaku untuk harga agen
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/11-1-customer-and-agent.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
