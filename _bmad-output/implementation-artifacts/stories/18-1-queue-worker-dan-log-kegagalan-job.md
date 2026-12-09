---
id: "18-1"
title: "Queue, Worker, dan Log Kegagalan Job"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "7"
assignee: "Alan — Tech Lead & Platform"
depends_on: ["0.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/18-1-background-processing-infrastructure.md
---

# Story 18.1 — Queue, Worker, dan Log Kegagalan Job

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-18 — Background Processing Infrastructure |
| Sprint | 7 |
| Estimasi | 3 SP |
| PIC | Alan — Tech Lead & Platform |
| Desainer Figma (reviewer UI) | — |
| Bergantung pada | 0.1 |

## Story

As a sistem,
I want antrian job dengan retry dan log kegagalan,
So that proses asinkron andal dan kegagalannya dapat ditelusuri.

## Acceptance Criteria

1. **AC-18.1** Terdapat antrian pekerjaan + worker dengan mekanisme retry dan isolasi kegagalan (ARC-03).
2. **AC-18.4** Kegagalan job tercatat dan dapat ditelusuri (NFR-12): nama job, referensi objek, error, jumlah percobaan.
3. **AC-18.5** Infrastruktur berjalan tanpa koneksi layanan eksternal (mode mock sesuai FSD 1.5).

## Tasks

- [x] Queue/scheduler driver `database`, tabel `jobs`/`failed_jobs`
- [x] Base job dengan retry/backoff dan correlation ID
- [x] Halaman admin sederhana daftar job gagal (nama, referensi, error, attempts)
- [x] Test: job gagal tercatat; berjalan tanpa layanan eksternal
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/18-1-background-processing-infrastructure.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Operasi worker

- Pertahankan `QUEUE_CONNECTION=database` dan `CACHE_STORE=database`. Jalankan `php artisan migrate` sebelum memulai worker atau membuka log. Jalankan `php artisan queue:work database --tries=1` untuk antrean default; `PollShipmentTracking` mempertahankan 3 percobaan dan backoff 60 detik dari base job, terlepas dari fallback worker. Restart worker saat deploy (`php artisan queue:restart`). Jadwal dan kebijakan retry job lain tidak berubah.
- Owner terverifikasi membuka **Kegagalan job** dari menu admin (`/admin/job-failures`). Log baca-saja menampilkan satu entri per UUID pada kegagalan terminal; gunakan UUID yang sama untuk korelasi dengan log worker atau `failed_jobs`. Job yang tidak membawa referensi (termasuk antrean lama) tetap tercatat tanpa ID objek. Tidak ada backfill atau perubahan pada penyimpanan native Laravel; payload, pesan exception, dan stack trace tidak disajikan ke UI.

## Verifikasi lokal — 2026-12-09

- `QueueJobFailuresTest.php` membuktikan retry/backoff, isolasi, dan provider mock tanpa jaringan (AC-18.1/18.5); uji Inertia mencakup akses owner, metadata aman, dan kegagalan akhir (AC-18.4). Listener native tetap dapat berjalan jika penyimpanan metadata dan logger gagal. Suite terfokus: 25 lulus, 181 asersi.
- PHPStan, Pint file yang diubah, build, typecheck, lint/format frontend terfokus, dan migrasi/seed SQLite dari nol lulus. Regresi penuh: 571 lulus; satu kegagalan baseline AC-S.3 karena `.github/workflows/ci.yml` tidak ada. `npm run check` tetap menemukan delapan file baseline yang tidak diubah.
- Smoke test browser pada 1280 px dan 375 px: login owner dengan 2FA, navigasi, state kosong/loading/terisi/error, refresh, serta pagination. Ini bukan review UI formal atau bukti CI; DoD tetap terbuka.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [ ] Semua AC lolos; test Pest hijau di CI.
- [ ] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17).
- [ ] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [ ] Perubahan kritis masuk activity log (BRULE-26).
- [ ] Migration + seed bersih dari nol; code review oleh anggota lain lolos.
