# Dokumentasi Proyek — Mecca Store Marketplace

Folder ini adalah `project_knowledge` BMAD: titik masuk untuk anggota tim. Dokumen aktif ada di `_bmad-output/`, bukan di sini.

## Mulai dari sini

| Kebutuhan | Dokumen |
|---|---|
| Cara menjalankan aplikasi, fitur, akun demo, daftar halaman | [README.md](../README.md) di root |
| Aturan kode untuk developer dan agen AI | [AGENTS.md](../AGENTS.md) di root |
| Tugas saya per sprint | [team-sprint-plan.md](../_bmad-output/implementation-artifacts/team-sprint-plan.md) |
| Detail story yang dikerjakan | [_bmad-output/implementation-artifacts/stories/](../_bmad-output/implementation-artifacts/stories/) |
| Status story (backlog → done) | [sprint-status.yaml](../_bmad-output/implementation-artifacts/sprint-status.yaml) |
| Daftar epic dan acceptance criteria | [epics.md](../_bmad-output/planning-artifacts/epics.md) |
| Requirement dan nilai kebijakan (fixture §12A) | [prd.md](../_bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md) |
| Aturan arsitektur (stack, modul, kontrak) | [ARCHITECTURE-SPINE.md](../_bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md) dan [architecture.md](../_bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/architecture.md) |
| Status kesiapan implementasi | [implementation-readiness.md](../_bmad-output/planning-artifacts/implementation-readiness.md) |
| Sumber kebenaran bisnis | [FSD_Kelompok4.pdf](../FSD_Kelompok4.pdf) di root |

## Stack

Laravel 13 + Inertia 3/React 19 (starter kit React, TypeScript, Tailwind 4, shadcn/ui, Vite+), PHP 8.4, MySQL 8.4 LTS, queue/scheduler/cache/session driver database, Pest. Rincian modul dan perintah ada di [README.md](../README.md).

## Alur kerja story

1. Ambil story sesuai urutan sprint di `team-sprint-plan.md` (Sprint 7–12; Sprint 1–6 di Notion adalah riset, dokumen, dan desain Figma). Buka frame Figma FR terkait sebelum membuat UI; ubah statusnya ke `in-progress` di `sprint-status.yaml`.
2. Kerjakan di branch `story/<key>`; jalankan `bmad-build` dengan file story sebagai input bila memakai agen.
3. Sebelum PR, jalankan `composer ci:check` dan skrip verifikasi BMAD (lihat [AGENTS.md](../AGENTS.md)).
4. PR → review satu anggota lain → CI hijau (atau `composer ci:check` lokal bila commit memakai `[skip ci]`) → merge → status `done`.

## Arsip

`archive/legacy-bmad-2026-11-24/` berisi PRD, arsitektur, epics, sprint plan, dan story versi awal (termasuk PBI-17 yang Won't). Hanya riwayat lokal (tidak di-commit); jangan dipakai sebagai acuan.
