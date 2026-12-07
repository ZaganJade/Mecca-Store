---
id: "14-4"
title: "Ekspor Laporan CSV"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "11"
assignee: "Vito — Catalog & Inventory"
depends_on: ["14.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/14-1-analytics-and-report.md
---

# Story 14.4 — Ekspor Laporan CSV

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-14 — Analytics and Report |
| Sprint | 11 |
| Estimasi | 3 SP |
| PIC | Vito — Catalog & Inventory |
| Desainer Figma (reviewer UI) | Alan (FR-041) |
| Bergantung pada | 14.1 |

## Story

As a admin,
I want mengekspor tabel laporan ke CSV,
So that data dapat diolah di luar sistem.

## Acceptance Criteria

1. **AC-14.5** Export CSV tersedia dari tampilan dashboard/tabel (FR-041, AC-13); ekspor besar berjalan sebagai job async (ARC-03) dan hasil dapat diunduh.

## Tasks

- [x] Export job async (status queued → completed/expired) ke disk `private`
- [x] Tombol ekspor di dashboard/tabel; unduh via signed URL
- [x] Ekspor PII butuh konfirmasi (AKS-11)
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)
- [x] Audit: expiry otomatis, cakupan pemohon, dan HPP/profit owner-only

## Dev Notes

+- Audit menemukan tiga celah yang ditutup: status tidak pernah menjadi
+  `expired` walau file sudah lewat masa berlaku; HPP/profit ikut di CSV untuk
+  admin non-owner padahal dashboard membatasinya ke owner; periode tidak
+  terisi ulang setelah permintaan. Sekarang ada matriks status FSD 5.3.6
+  (`queued → processing → completed/failed`, `completed → expired`), job
+  expiry tiap menit menghapus berkas privat, unduhan lewat masa berlaku
+  mencatat `expired`, dan baris HPP/profit hanya untuk owner. Ekspor yang
+  selesai tanpa `expires_at` (data lama) dianggap tidak dapat diunduh.
+  Path sudah unik per export id dan unduhan tetap signed + pemohon.
 - Format: CSV saja. FR-041 berbunyi "CSV atau XLSX"; XLSX ditunda (Could) dan cukup ditambah sebagai writer kedua pada job yang sama bila diminta PO.
- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/14-1-analytics-and-report.md`. Ambil hanya bagian yang menyangkut AC story ini.
- Aturan mengikat: spine AD-1..AD-14 (stack AD-8, struktur modul AD-9, uang integer AD-10, port AD-11, event AD-12, kontrak progresif AD-14). Kontrak dan event: `architecture.md`.
- Nilai kebijakan dibaca dari `Settings::get()` dengan key PRD §12A, bukan literal.

## Definition of Ready

- [x] DoR PASS 2026-11-28 (gate `../../planning-artifacts/implementation-readiness.md`); dependensi di atas selesai atau berada lebih awal di sprint yang sama.

## Definition of Done (FSD 4.7)

- [x] Semua AC lolos; test Pest hijau di CI.
- [x] Transisi status invalid ditolak server-side; operasi kritis atomic (BRULE-28/29, AC-17).
- [x] Layar usable di smartphone, state loading/empty/error/success (NFR-01, UI-01..11).
- [x] Perubahan kritis masuk activity log (BRULE-26).
- [x] Migration + seed bersih dari nol.
