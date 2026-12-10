---
id: "12-2"
title: "Review Retur dan Status"
status: review
readiness: ready
priority: Must
estimate: 3 SP
sprint: "10"
assignee: "Vito — Catalog & Inventory"
depends_on: ["12.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/12-1-return-refund-replacement.md
---

# Story 12.2 — Review Retur dan Status

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-12 — Return Refund Replacement |
| Sprint | 10 |
| Estimasi | 3 SP |
| PIC | Vito — mengambil alih dari Sukma (2026-12-06) |
| Desainer Figma (reviewer UI) | Fernandito (FR-036) |
| Bergantung pada | 12.1 |

## Story

As a admin,
I want menyetujui, menolak, atau meminta bukti tambahan,
So that keputusan retur konsisten dan terjejak.

## Acceptance Criteria

1. **AC-12.3** Admin meninjau pengajuan: setujui, tolak, atau minta bukti tambahan (UC-015).
2. **AC-12.7** Status retur mengikuti matriks FSD 5.3.5; transisi invalid ditolak server-side (BRULE-28).
3. **AC-12.9** Pelanggan melihat status retur miliknya; admin melihat seluruh retur dengan filter (FSD 2.4).
4. **AC-12.10** Semua keputusan retur dan refund masuk activity log (BRULE-26).

## Tasks

- [x] State machine retur FSD 5.3.5
- [x] Daftar retur admin + status retur pelanggan
- [x] Audit setiap keputusan; event `ReturnApproved`
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Dibawa ke `main` lewat branch `story/12-retur-ke-main` (2026-12-10). PR bertumpuk #52 → #53 → #56 sempat tertahan di `story/12-1`/`story/12-3` karena di-merge setelah basisnya masuk `main`; isinya digabung ulang dengan `main` terbaru tanpa mengubah logika retur.
- Integrasi dengan `main`: route `admin.returns.*` kini juga memerlukan permission `order.manage` (Story 15.2, label "Order dan retur"); order pengganti (`orders.kind = replacement`) tetap dikecualikan dari KPI dan laporan campaign.
- Bukti: `composer ci:check` lokal 661/661 test lulus (vp check, tsc, Pint, PHPStan, Pest); `migrate:fresh --seed` bersih; nama index/FK ≤ 64 karakter untuk MySQL.

- PIC baseline Sukma; Vito mengambil dependency ini untuk 12.3/12.5.
  Menggunakan pengajuan nyata dari 12.1 (#51), bukan tabel retur tandingan.
- Review setujui/tolak/minta informasi, respons pelanggan (penjelasan/foto
  privat), kirim balik/resi, penerimaan, pembatalan dan expiry tersedia.
  Batas informasi/kirim balik **wajib ditentukan admin secara eksplisit (WIB)**;
  tidak menanam durasi kebijakan baru. Transisi dikunci per retur,
  history append-only, audit atomic, dan keputusan memakai konfirmasi.
- Seluruh edge invalid matriks FSD 5.3.5 diuji. Event `ReturnApproved`
  didispatch sesungguhnya sesudah commit; rollback tidak menerbitkan event.
  Tidak ada stok bertambah saat approve/receive.
- T-R09/10/11 memiliki guard; hasil inspeksi/resolusi tidak bisa dipalsukan
  dari payload. Implementasi positif finalisasi masih membutuhkan hardening
  inspeksi 12.3 serta transaksi replacement 12.5 / refund 12.4 dari pemilik.
  Karena itu task state machine dan status story belum ditandai selesai.
- 20 test retur gabungan / 587 assertion PASS. Journey HTTP diperluas dari
  checkout sampai permintaan informasi → balasan → approved → resi → received.
  Browser 360px menguji konfirmasi dan alur yang sama dari pengajuan tersimpan,
  foto privat dimuat, tanpa overflow/error konsol/request. PHPStan/tsc/build PASS.
- Full suite: 496 test, 495 PASS; satu error baseline AC-S.3 karena workflow
  dihapus #36. Tidak ada assertion failure; test maupun workflow tidak diubah.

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
