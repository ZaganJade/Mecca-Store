---
id: "15-2"
title: "Permission Granular"
status: review
readiness: ready
priority: Must
estimate: 2 SP
sprint: "11"
assignee: "Alan — Tech Lead & Platform"
depends_on: ["1.3"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/15-1-settings-permission-audit-security.md
---

# Story 15.2 — Permission Granular

| Meta | Nilai |
|---|---|
| Status | Review |
| Epic | PBI-15 — Settings Permission Audit Security |
| Sprint | 11 |
| Estimasi | 2 SP |
| PIC | Alan — Tech Lead & Platform |
| Desainer Figma (reviewer UI) | Vito (FR-003) |
| Bergantung pada | 1.3 |

## Story

As a owner,
I want mengatur permission per fungsi untuk admin,
So that admin hanya bisa yang ditugaskan.

## Acceptance Criteria

1. **AC-15.2** Permission granular per fungsi operasional dapat diatur untuk role admin (FR-003, AC-14); admin tidak otomatis memperoleh hak mengubah role, secret, atau kebijakan owner (FSD 2.4).

## Tasks

- [x] Tabel permissions/role_permissions; Gate membaca permission
- [x] UI matriks permission; last-owner guard; audit
- [x] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Katalog permission = enum `Identity\Contracts\Permission` (catalog, inventory, order, payment, fulfillment, promotion, customer, analytics). Nilai enum = nama Gate ability. Tabel `permissions` tidak dibuat: tiap permission harus terikat ke route/gate di kode, jadi baris DB tanpa kode tidak berefek. Grant disimpan di `role_permissions (role, permission)`.
- Migration memberi admin semua permission sebagai default, jadi perilaku sebelum 15.2 tidak berubah sampai owner mencabutnya.
- Enforcement: tiap grup route admin memakai `can:<permission>` di samping `can:access-admin`; aksi Catalog dan voucher memeriksa permission yang sama; gate `publish-campaign` mengikuti `promotion.manage`. Menu sidebar mengikuti `auth.can.permissions`.
- Role, settings, pricing, activity log, keputusan opname/agen tetap `owner-only` dan tidak ada di katalog, jadi admin tidak bisa memperolehnya (FSD 2.4).
- Last-owner guard: owner selalu memegang semua permission terlepas dari isi tabel, dan matriks hanya mengubah role admin. Aplikasi belum punya alur ubah role; bila ditambahkan, alur itu wajib menjaga minimal satu owner aktif.
- Halaman `/admin/permissions` (owner): checkbox per fungsi + konfirmasi sebelum simpan (AKS-09); perubahan tercatat `identity.permissions_changed` dengan daftar sebelum/sesudah.
- Bukti: `tests/Feature/Identity/PermissionMatrixTest.php`.

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/15-1-settings-permission-audit-security.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
