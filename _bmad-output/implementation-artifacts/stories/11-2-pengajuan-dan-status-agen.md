---
id: "11-2"
title: "Pengajuan dan Status Agen"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "10"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["1.3"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/11-1-customer-and-agent.md
---

# Story 11.2 — Pengajuan dan Status Agen

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-11 — Customer and Agent |
| Sprint | 10 |
| Estimasi | 3 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Alan (FR-033) |
| Bergantung pada | 1.3 |

## Story

As a calon agen dan owner,
I want mengajukan diri sebagai agen dan diputuskan owner,
So that hanya agen sah yang mendapat harga agen.

## Acceptance Criteria

1. **AC-11.2** Agen mengikuti pending/active/suspended/rejected dan seluruh transisi FSD 5.3.6. Admin boleh memeriksa data; hanya owner menetapkan status/level/price list/minimum order/periode efektif. Uji admin tidak dapat melakukan aksi owner tersebut (UC-018, AKS-02).
2. **AC-11.3** Agen dengan status selain active tidak memperoleh harga agen di storefront maupun checkout (FSD 2.4, BRULE-11).
3. **AC-11.6** Perubahan status dan level agen tercatat di activity log (BRULE-26).

## Tasks

- [x] Status pending/active/suspended/rejected (FSD 5.3.6); hanya owner yang mengubah
- [x] Form pengajuan + review admin (baca saja)
- [x] Audit perubahan status; test admin ditolak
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
