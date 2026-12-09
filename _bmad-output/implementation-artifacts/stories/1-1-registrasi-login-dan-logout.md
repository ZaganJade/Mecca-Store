---
id: "1-1"
title: "Registrasi, Login, dan Logout"
status: done
readiness: ready
priority: Must
estimate: 3 SP
sprint: "7"
assignee: "Sukma — Auth, Payment & Fulfillment"
depends_on: ["0.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/1-1-authentication-and-profile.md
---

# Story 1.1 — Registrasi, Login, dan Logout

| Meta | Nilai |
|---|---|
| Status | Done |
| Epic | PBI-01 — Authentication and Profile |
| Sprint | 7 |
| Estimasi | 3 SP |
| PIC | Sukma — Auth, Payment & Fulfillment |
| Desainer Figma (reviewer UI) | Sukma (FR-001) |
| Bergantung pada | 0.1 |

## Story

As a pelanggan,
I want mendaftar, masuk, dan keluar dengan aman,
So that akses saya terlindungi dan diarahkan sesuai peran.

## Acceptance Criteria

1. **AC-1.2** Kredensial salah ditolak dengan pesan umum tanpa membuka detail akun (UC-001, SEC-01).
2. **AC-1.3** Akun nonaktif atau terkunci tidak dapat masuk (UC-001).
3. **AC-1.4** Setelah login, sesi aktif tercatat dan pengguna diarahkan ke halaman sesuai perannya (UC-001).
4. **AC-1.8** Password disimpan sebagai hash adaptif; percobaan login berlebihan dibatasi; kredensial tidak pernah muncul di log (NFR-02, SEC-01/SEC-02).

## Tasks

- [ ] Sesuaikan auth starter kit: registrasi pelanggan, login, logout
- [ ] Lockout 5×/15 menit dari setting `security.*`, pesan generik
- [ ] Session HttpOnly/Secure/SameSite, rotasi ID (SEC-02)
- [ ] Redirect per role; test kredensial salah, akun nonaktif/terkunci
- [ ] Feature test Pest per AC (`assertInertia` untuk halaman) (AD-13)

## Dev Notes

- Detail FSD, rule, dan tasks asli PBI: `../pbi-source/1-1-authentication-and-profile.md`. Ambil hanya bagian yang menyangkut AC story ini.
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
