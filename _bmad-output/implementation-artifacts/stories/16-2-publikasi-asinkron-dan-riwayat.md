---
id: "16-2"
title: "Publikasi Asinkron dan Riwayat"
status: review
readiness: ready
priority: Could
estimate: 2 SP
sprint: "Stabilisasi"
assignee: "Alan — Tech Lead & Platform"
depends_on: ["16.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/16-1-social-api-integration.md
---

# Story 16.2 — Publikasi Asinkron dan Riwayat

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-16 — Social API Integration |
| Sprint | Stabilisasi |
| Estimasi | 2 SP |
| PIC | Alan — Tech Lead & Platform |
| Desainer Figma (reviewer UI) | Vito (FR-039) |
| Bergantung pada | 16.1 |

## Story

As a Admin Operasional,
I want publikasi berjalan di background dan hasilnya tercatat,
So that kegagalan sosial tidak mengganggu transaksi.

## Acceptance Criteria

1. **AC-16.2** Publikasi campaign berjalan asinkron melalui job; kegagalan publikasi tidak mempengaruhi transaksi inti (FR-039, ARC-03, ARC-P04).
2. **AC-16.5** Hasil publikasi (sukses/gagal) tersimpan dan dapat dilihat admin (UC-021).
3. **AC-16.6** Integrasi asli hanya diaktifkan setelah owner memasang kredensial API resmi (OQ-11).

## Tasks

- [x] Job publikasi + riwayat hasil
- [x] Aktif hanya setelah owner memasang kredensial
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Kredensial owner = env `SOCIAL_PUBLISHER_TOKEN` (`services.social_publisher.token`; secret tidak disimpan di DB). Kosong → alur 16.1 tidak berubah: port manual sinkron, tanpa panggilan keluar, tanpa riwayat publikasi.
- Terisi → `CreateManualCampaign` menyimpan campaign (tautan langsung berlaku), membuat `campaign_publications` berstatus `queued`, lalu `PublishCampaign` di-dispatch setelah commit. Job memanggil `SocialPublisherPort` di luar transaksi dengan kunci idempotensi campaign; sukses → `published` + `post_ref`; `ProviderException` retryable di-release (maks 3 percobaan), selain itu → `failed` + `error_code`. Kegagalan tidak menyentuh campaign maupun transaksi inti.
- Riwayat (5 terbaru per campaign) tampil di `/admin/campaigns`.
- Batas yang diketahui: binding port masih `ManualSocialPublisher` karena belum ada adapter API resmi (OQ-11); saat kredensial dipasang, adapter asli perlu didaftarkan sebelum publikasi benar-benar terkirim.
- Bukti: `tests/Feature/Promotion/CampaignPublicationTest.php`.

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/16-1-social-api-integration.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
