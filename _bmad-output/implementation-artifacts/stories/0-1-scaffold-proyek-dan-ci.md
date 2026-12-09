---
id: "0-1"
title: "Scaffold Proyek dan CI"
status: in-progress
readiness: ready
baseline_commit: "2ba305cbf8c86193d4f9f73cb10f1ed4fcaf6891"
priority: Must
estimate: 2 SP
sprint: "7"
assignee: "Alan — Tech Lead & Platform"
depends_on: []
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
---

# Story 0.1 — Scaffold Proyek dan CI

| Meta | Nilai |
|---|---|
| Status | In Progress |
| Epic | Epic 0 — Fondasi Proyek |
| Sprint | 7 |
| Estimasi | 2 SP |
| PIC | Alan — Tech Lead & Platform |
| Desainer Figma (reviewer UI) | Sukma (design system T-06, komponen T-07) |
| Bergantung pada | — |

## Story

As a anggota tim developer,
I want satu kerangka aplikasi, struktur modul, tema maroon, dan CI yang sama,
So that lima orang dapat bekerja paralel tanpa konflik struktur.

## Acceptance Criteria

1. **AC-S.1** Repo berisi aplikasi Laravel 13 dari starter kit React (Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/ui), PHP 8.4, MySQL 8.4; `php artisan migrate --seed` berjalan bersih dari nol (AD-8).
2. **AC-S.2** Kerangka `app/Modules/<Modul>/{Domain,Actions,Contracts,Infrastructure,Http,Jobs,Listeners}` untuk 14 modul dan `resources/js/pages/{storefront,admin}` tersedia sesuai Structural Seed (AD-9).
3. **AC-S.3** CI menjalankan Pest, lint PHP/TS, dan audit dependency pada setiap push; build gagal bila test gagal (AD-13, SEC-14).
4. **AC-S.4** Identitas visual maroon (token warna Tailwind) dan layout storefront/admin mobile-first tersedia untuk dipakai semua story UI (NFR-01, UI-01..11).

## Tasks

- [x] `laravel new` dengan starter kit React, set PHP 8.4/MySQL 8.4 di `.env.example`
- [x] Buat folder 14 modul + `resources/js/pages/{storefront,admin}` + `resources/js/types`
- [ ] Token warna maroon, tipografi, radius, spacing diambil dari design system Figma (Notion T-06) dan komponen inti dari spesifikasi T-07; layout storefront/admin mobile-first
- [x] Workflow CI: Pest, Pint, ESLint/tsc, `composer audit`, `npm audit`
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Sumber visual: design system Figma (Notion T-05..T-07, Sukma) dan prototipe storefront desktop/mobile (T-08, T-09). Jangan membuat token sendiri.
- Story fondasi tanpa PBI sumber; diturunkan dari spine AD-8 (stack), AD-9 (struktur modul), AD-13 (testing) dan UI-01..11 (tema).
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.
- Token maroon di `resources/css/app.css` (`--color-maroon`) adalah PLACEHOLDER setara #800000, bukan nilai Figma T-06. Ganti sebelum story pindah ke `review`. Gate ESLint diganti `vp check` (lint + format bawaan starter kit).
- CI dipulihkan (2026-12-09) setelah dihapus di PR #36: `.github/workflows/ci.yml` dari versi sebelum #36 (token `contents: read`, action di-pin ke SHA, `persist-credentials: false`, trigger `push` + `pull_request`, tanpa `pull_request_target`). Env DB MySQL dipindah dari level job ke langkah migrasi saja, karena env job mengalahkan `DB_DATABASE=:memory:` di `phpunit.xml` dan membuat `ReturnHttpJourneyTest` gagal di CI. Agar hijau: advisory `composer audit` ditutup dengan update patch `web-auth/webauthn-lib` 5.3.18, `spomky-labs/pki-framework` 1.6.4, `spomky-labs/cbor-php` 3.5.0; format `vp check` (8 file) dan Pint (5 file) dirapikan tanpa perubahan perilaku. `composer ci:check` lokal: 636/636 test lulus, termasuk AC-S.3. Migrasi MySQL 8.4 hanya teruji di CI (tidak ada MySQL lokal); nama index/FK sudah dicek ≤ 64 karakter.
- Story tetap `in-progress`: token maroon masih placeholder, belum nilai Figma T-06.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [ ] Semua AC lolos; test Pest hijau di CI.
- [ ] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17).
- [ ] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [ ] Perubahan kritis masuk activity log (BRULE-26).
- [ ] Migration + seed bersih dari nol; code review oleh anggota lain lolos.
