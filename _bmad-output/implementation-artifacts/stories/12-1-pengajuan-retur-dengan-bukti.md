---
id: "12-1"
title: "Pengajuan Retur dengan Bukti"
status: in-progress
readiness: ready
priority: Must
estimate: 3 SP
sprint: "10"
assignee: "Vito — Catalog & Inventory"
depends_on: ["8.2"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/12-1-return-refund-replacement.md
---

# Story 12.1 — Pengajuan Retur dengan Bukti

| Meta | Nilai |
|---|---|
| Status | In Progress |
| Epic | PBI-12 — Return Refund Replacement |
| Sprint | 10 |
| Estimasi | 3 SP |
| PIC | Vito — mengambil alih dari Alan (2026-12-06) |
| Desainer Figma (reviewer UI) | Faza (FR-035) |
| Bergantung pada | 8.2 |

## Story

As a pelanggan,
I want mengajukan retur dengan alasan dan foto dalam window,
So that barang bermasalah dapat diselesaikan.

## Acceptance Criteria

1. **AC-12.1** Retur hanya dapat diajukan dalam return window untuk order yang eligible, dengan alasan (FR-035, BRULE-19).
2. **AC-12.2** Evidence dapat diwajibkan; admin dapat meminta informasi tambahan (BRULE-20, UC-014).
3. **AC-12.8** Return window yang lewat menutup pengajuan baru secara otomatis (job, BRULE-19).

## Tasks

- [x] Form retur + evidence di disk `private`, signed URL (SEC-08)
- [x] Window `return.window_days`; job menutup window
- [x] Test di luar window ditolak
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- PIC baseline Alan; Vito mengerjakan dependency ini untuk menuntaskan 12.3/12.5.
  Order/delivery dibaca melalui Contracts pemilik, kuantitas kumulatif dikunci
  pada order dan tidak boleh melebihi eligible. File gagal dibersihkan.
- 10 Feature test / 121 assertion PASS, termasuk perjalanan HTTP checkout COD
  → process → pack → handover → delivered → pengajuan retur. Listener tidak
  dipanggil manual; afterCommit dijalankan pada database test in-memory.
- Bukti JPEG/PNG/WebP di-reencode tanpa EXIF, nama acak, disk private, URL
  bertanda tangan **dan** otorisasi akun. Driver scanner mock hanya local/test;
  produksi wajib scanner nyata dan gagal tertutup bila belum tersedia.
  Durasi URL produksi wajib ditetapkan owner di Settings
  `security.evidence_url_minutes`; tidak di-seed sebagai kebijakan baru.
  Default teknis lokal lima menit bukan persetujuan nilai produksi.
- Job penutupan window ada pada Order sebagai pemilik status; tidak menyelesaikan
  order yang masih memiliki retur non-final. Validasi pengajuan tetap menolak
  window lewat walaupun job belum dijalankan.
- Review/status 12.2, inspeksi 12.3 dan replacement 12.5 masih menyusul;
  status ini belum `done`.
- Browser 360px: pilih item → unggah foto → kirim → status Diajukan, foto
  signed/privat benar-benar dimuat. Tanpa overflow/error konsol/request.
  Full suite: 486 test / 485 PASS / satu error workflow AC-S.3 dari #36;
  tidak ada assertion failure. PHPStan 0 error, tsc/build PASS.

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/12-1-return-refund-replacement.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
