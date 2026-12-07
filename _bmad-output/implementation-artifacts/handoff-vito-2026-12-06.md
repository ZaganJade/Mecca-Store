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
| 16.1 | Vito | Port mock manual + UI campaign, permission/audit; tetap terpisah di branch story/16-1 | #45; 7 test tambahan dan browser 390px PASS; belum digabung ke branch checkout ini |
| 5.2 | Alan → Vito | ShippingPort quote dari Settings dan integrasi preview/submit; backfill upgrade dari review tim dipertahankan | #46 merged; pengujian ikut suite integrasi di #50 |
| 5.1 | Faza → Vito | Alamat scoped → kurir → ringkasan server; perbaikan area dari kode pos dan COD per tarif dari tim dipertahankan | #47 merged; browser 360px tanpa overflow/error |
| 5.4 | Faza → Vito | Konfirmasi idempotent, revalidasi snapshot, transaksi order/item/reserve/atribusi/audit, clear cart; default promo tanpa diskon AD-14 | #50; full suite 464/465 PASS (1 error workflow baseline); PHPStan/tsc/build PASS; browser sampai order nyata |
| 8.1 | Sukma/tim (tidak diambil alih) | Sudah tersedia dari pekerjaan tim; hasilnya dipakai, bukan ditulis ulang Vito | #48 merged, main 977821f |
| 8.2 | Sukma/tim (tidak diambil alih) | Tracking sudah tersedia dari tim; tidak dibuat ulang Vito | #49 merged 2026-12-07, main 9fc92c2 |
| 12.1 | Alan → Vito | Belum dimulai | — |
| 12.2 | Sukma → Vito | Belum dimulai | — |
| 12.3 / 12.5 | Vito | Fondasi merged; integrasi Return/Shipping dan UI belum lengkap | #32 / #35 |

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
