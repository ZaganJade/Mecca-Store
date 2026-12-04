---
id: "1-3"
title: "Role Dasar, Profil, dan Alamat"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "7"
assignee: "Fernandito — Order, Pricing & Agent"
depends_on: ["1.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/1-1-authentication-and-profile.md
---

# Story 1.3 — Role Dasar, Profil, dan Alamat

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-01 — Authentication and Profile |
| Sprint | 7 |
| Estimasi | 2 SP |
| PIC | Fernandito — Order, Pricing & Agent |
| Desainer Figma (reviewer UI) | Faza (FR-002), Vito (FR-003) |
| Bergantung pada | 1.1 |

## Story

As a pelanggan,
I want mengelola profil dan beberapa alamat pengiriman,
So that checkout cepat dan data saya akurat.

## Acceptance Criteria

1. **AC-1.6** Menu, layar, dan aksi dibatasi sesuai role dan permission di sisi server (FR-003, AC-14).
2. **AC-1.7** Pengguna dapat melihat/mengubah profil dan mengelola beberapa alamat pengiriman (FR-002).

## Tasks

- [x] Role customer/agent/admin/owner + Policy/Gate server-side (FR-003)
- [x] Halaman profil + CRUD alamat (DAT-05, modul Customer)
- [x] Test akses: user tidak dapat melihat/mengubah alamat orang lain (IDOR)
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/1-1-authentication-and-profile.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
