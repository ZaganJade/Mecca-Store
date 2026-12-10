# Handoff Vito — dependency dan integrasi

## Otorisasi dan baseline

- Permintaan Vito 2026-12-06: ambil alih dependency yang belum dikerjakan agar
  sisa story Vito dapat diselesaikan; buat PR terbuka per story, bukan push main.
- Baseline pemeriksaan: `origin/main` `da0c52f`; tidak ada PR terbuka untuk
  13.3, 8.1, 8.2, 12.1, atau 12.2.
- Pembaruan teman yang dipertahankan: PR #39 (3.2), #40 (6.1), #41 (6.2),
  #42 (6.4). Implementasi baru menggunakan kontrak tersebut, bukan salin ulang.
- Penanggung jawab baseline dan pengambilalihan tercatat di `team-sprint-plan.md`.

## Pelaksanaan

| Story | PIC asal → pelaksana | Progress aktual | PR / bukti |
|---|---|---|---|
| 13.3 | Alan → Vito | Session → HTTP checkout 5.4 → snapshot order/rekap Analytics; bukan hanya pemanggilan action manual | #44; test placement/rollback + 9 test atribusi PASS |
| 16.1 | Vito | Port mock manual + UI campaign, permission/audit | #45 merged ke main 81c5e01; test ManualCampaign 7 PASS; status story dirapikan terpisah |
| 5.2 | Alan → Vito | ShippingPort quote dari Settings dan integrasi preview/submit; backfill upgrade dari review tim dipertahankan | #46 merged; pengujian ikut suite integrasi di #50 |
| 5.1 | Faza → Vito | Alamat scoped → kurir → ringkasan server; perbaikan area dari kode pos dan COD per tarif dari tim dipertahankan | #47 merged; browser 360px tanpa overflow/error |
| 5.4 | Faza → Vito | Konfirmasi idempotent, revalidasi snapshot, transaksi order/item/reserve/atribusi/audit, clear cart; default promo tanpa diskon AD-14 | #50 merged 2026-12-07; main cbd781e termasuk review tim; bukan klaim seluruh suite/CI hijau |
| 8.1 | Sukma/tim (tidak diambil alih) | Sudah tersedia dari pekerjaan tim; hasilnya dipakai, bukan ditulis ulang Vito | #48 merged, main 977821f |
| 8.2 | Sukma/tim (tidak diambil alih) | Tracking sudah tersedia dari tim; tidak dibuat ulang Vito | #49 merged 2026-12-07, main 9fc92c2 |
| 12.1 | Alan → Vito | Pengajuan scoped order/qty/window, bukti privat & scanner fail-closed, signed URL+ownership, job tutup window; browser upload sampai status Diajukan dan foto terbaca | #51 draft bertumpuk di #50; 10 Feature test PASS; full suite 485/486 PASS (hanya error workflow baseline); PHPStan/tsc/build PASS |
| 12.2 | Sukma → Vito | Review/info/approve/reject, balasan pelanggan, resi/receive, cancel, expiry; UI & konfirmasi; finalisasi masih menunggu 12.3/12.5 atau refund pemilik | #52 draft di #51; 20 test retur / 587 assertion PASS; full suite 495/496 PASS (error #36); browser 360px sampai received |
| 12.3 | Vito | Inspeksi scoped baris/qty/status, event afterCommit nyata → movement RETURN idempotent lewat kontrak; UI baru sedang diverifikasi | Branch story/12-3; 107 test integrasi Return/Checkout/Shipping/atribusi PASS; #32 fondasi lama |
| 12.5 | Vito | Order pengganti nol bertanda `replacement`, reservasi stok, shipment/movement nyata, retur completed | Branch story/12-5-integration; 6 test / 67 assertion PASS; 168 test lintas modul PASS; PHPStan/tsc PASS |

## Quality gate

GitHub Actions sengaja dihapus oleh tim lewat #36. Jangan mengembalikan workflow,
mengubah AC-S.3, atau menonaktifkan test secara diam-diam. Hasil pengujian lokal
dan kegagalan baseline harus dilaporkan apa adanya, terpisah dari regresi perubahan.
Status `done` memerlukan bukti AC, integrasi, pengujian, dan review; bukan sekadar
tersedia kolom referensi atau test dengan pemanggilan listener manual.

Hasil integrasi 5.4 setelah sinkronisasi main `977821f` dan review #44:
`php artisan test`: **465 test, 464 PASS, 1 error** di AC-S.3 karena `ci.yml`
yang dihapus #36. Tidak ada assertion failure. PHPStan **0 error** setelah
memakai perbaikan Payment tim dan memperbaiki parameter signed URL konfirmasi.
Pint global masih menandai empat file baseline Payment/Story32; hasil ini tidak
disamakan dengan quality gate global hijau. Tidak ada test/AC yang dilewati.

Tujuh entri YAML lama (3.1, 7.3, 7.4, 10.1, 10.4, 11.2, 11.3) diselaraskan
ke status yang **sudah tertulis di file story**, tanpa mencentang task teman atau
menaikkan satu pun menjadi `done`. Framework BMAD 6.12.4 dipasang lokal dari
installer resmi untuk verifikasi; `_bmad`/skill hasil instalasi tidak masuk PR.

## Titik lanjut persisten — 2026-12-07

- Tujuan tetap: tuntaskan story **Vito** dan dependency yang benar-benar
  menghambatnya. **9.3 tetap milik Alan**, bukan penugasan Vito.
- Daftar baseline Vito: 2.1, 2.2, 4.1, 4.2, 5.3, 9.1, 9.2, 11.1,
  12.3, 12.5, 14.4, 15.3, 16.1. Status lama tidak menggantikan audit alur nyata.
- Branch integrasi checkout: `story/5-4`, PR #50 menargetkan `main`.
  Sudah menyertakan main `9fc92c2` (#49) serta review atribusi `95c3014`.
  Tidak membuat ulang Shipping 8.1/8.2.
- Setelah build terbaru: 7/7 test tracking Story82 PASS. Percobaan sebelumnya
  gagal karena manifest lokal belum memuat halaman tracking saat build belum
  selesai; ini tidak disembunyikan dengan melewati test.
- Browser 360px setelah sinkronisasi #49: alamat dengan kode pos → pengiriman
  → ringkasan → konfirmasi order nyata sukses; tanpa overflow/error konsol/
  request gagal. PHPStan 0 error, tsc/build PASS. Full suite terakhir pada
  baseline sebelumnya tetap 464/465, satu error workflow #36.
- Berikutnya: 12.1 (Alan → Vito), 12.2 (Sukma → Vito), lalu hardening dan
  UI 12.3/12.5 dengan retur/order/shipment/movement nyata. Pengajuan 12.1
  kini terimplementasi di branch story/12-1 dengan 10 test PASS dan UI 360px
  upload/status/foto privat terverifikasi (#51). Review 12.2 kini tersedia
  di branch story/12-2; perlu lanjut integrasi positif inspeksi/resolusi,
  bukan sekadar memaksa status completed. Full suite sebelum 12.2:
  486 test, 485 PASS, satu error workflow #36.
- Verifikasi 12.2: full suite **496 test, 495 PASS, satu error baseline #36**;
  20 test retur/587 assertion PASS. Browser 360px berhasil request info →
  balasan → approved → resi → received; foto privat dimuat dan tidak overflow.
  PHPStan/tsc/build dan BMAD PASS. Berikutnya hardening 12.3, lalu 12.5.
- Pembaruan remote sesudah #52 dibuka: #44/#50 merged ke main `cbd781e`.
  Perbaikan checkout/atribusi tim disinkronkan ke #51 (`db33ae0`, base kini main)
  dan #52 (`3238d45`). Branch story/12-3 dilanjutkan secara fast-forward
  dari baseline fondasi; tidak force-push/reset pekerjaan lama.
- 16.1 tetap di PR #45; satukan pengujian manual campaign → HTTP checkout
  setelah dependency #50 tersedia. Jangan menganggap 7 test port/UI lama
  sudah membuktikan seluruh integrasi.
- Audit 14.4 (2026-12-07): path unik per export id, unduhan signed + pemohon,
  formula injection, isolasi PDF sudah terjaga. Tiga celah ditutup di
  `fix/14-4-export-audit`: expiry status/job + hapus berkas, HPP/profit
  owner-only di CSV, dan prefill periode. 52 test terfokus PASS; full suite
  491/492 PASS, satu error baseline workflow #36; PHPStan 0 error.
- Audit 15.3: route owner-only, filter objek/pengguna/waktu, masking saat tulis
  dan baca data lama, log append-only. Tidak ada perubahan kode diperlukan.
- Audit 16.1: #45 sudah merged; tidak ada panggilan jaringan, API disabled,
  permission server-side, UTM/audit teruji. Story/sprint status masih tertulis
  ready-for-dev dan akan dirapikan tanpa mengubah AC.
- Pertanyaan teknis URL evidence/scanner belum menghasilkan persetujuan
  kebijakan baru. Tetap ikuti SEC-08; jangan mengklaim scanner mock adalah
  antivirus produksi atau memasukkan secret produksi.
- `.opencode/` adalah hasil installer lokal, **jangan stage/commit**.
  Jangan memulihkan workflow, mengubah AC, me-reset pekerjaan tim, atau
  mendorong langsung ke main. PR dan review manusia tetap diperlukan.
