---
id: "16-1"
title: "Campaign Link Manual dan SocialPublisherPort"
status: review
readiness: ready
priority: Could
estimate: 3 SP
sprint: "Stabilisasi"
assignee: "Vito — Catalog & Inventory"
depends_on: ["13.3"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/16-1-social-api-integration.md
---

# Story 16.1 — Campaign Link Manual dan SocialPublisherPort

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-16 — Social API Integration |
| Sprint | Stabilisasi |
| Estimasi | 3 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Vito (FR-039) |
| Bergantung pada | 13.3 |

## Story

As a Admin Operasional,
I want mendapat campaign link untuk publikasi manual,
So that promosi tetap jalan tanpa izin API.

## Acceptance Criteria

1. **AC-16.1** SocialPublisherPort tersedia dengan implementasi mock untuk pengembangan (FSD 1.5, DoR butir 7).
2. **AC-16.3** Bila izin/kunci API resmi belum dikonfirmasi owner, fitur tampil disabled dengan penjelasan dan tidak ada panggilan keluar (OQ-11, FSD 1.5).
3. **AC-16.4** Admin Operasional dengan permission dapat memicu publikasi; tanpa izin API, tersedia campaign link untuk publikasi manual. Aktivitas/result dicatat; permission check server-side (UC-021, BRULE-26).

## Tasks

- [x] `SocialPublisherPort` + mock mode `manual`
- [x] Fitur API tampil disabled bila kredensial belum dipasang
- [x] Generate link ber-UTM; permission + audit
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Implementasi sudah digabung lewat PR #45 (main `81c5e01`); AC tidak berubah.
  Manual diuji melalui port mock, HTTP, dan browser 390px (buat tautan → hasil
  tampil; tombol API disabled; tanpa overflow/error konsol). Test ManualCampaign
  7 PASS, termasuk penolakan redirect eksternal, script, dan pengguna tanpa izin.
  Review UI/desainer dan UAT manusia tetap menjadi gerbang terpisah.

- Review kode PR #45 disetujui reviewer berbeda dari author. Gate CI DoD belum dicentang: review #45 mencatat satu failure baseline AC-S.3 karena `.github/workflows/ci.yml` tidak tersedia; PR #55 sendiri belum memiliki status checks.

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/16-1-social-api-integration.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [ ] Semua AC lolos; test Pest hijau di CI.
- [x] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17).
- [x] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [x] Perubahan kritis masuk activity log (BRULE-26).
- [x] Migration + seed bersih dari nol; code review oleh anggota lain lolos.
