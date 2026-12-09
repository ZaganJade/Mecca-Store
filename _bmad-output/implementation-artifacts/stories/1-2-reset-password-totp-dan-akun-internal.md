---
id: "1-2"
title: "Reset Password, TOTP, dan Akun Internal"
status: done
readiness: ready
priority: Must
estimate: 3 SP
sprint: "7"
assignee: "Sukma — Auth, Payment & Fulfillment"
depends_on: ["1.1"]
inputDocuments:
  - _bmad-output/planning-artifacts/epics.md
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
  - _bmad-output/planning-artifacts/architecture/architecture-Mecca-Store-Marketplace-2026-11-25/ARCHITECTURE-SPINE.md
  - _bmad-output/implementation-artifacts/pbi-source/1-1-authentication-and-profile.md
---

# Story 1.2 — Reset Password, TOTP, dan Akun Internal

| Meta | Nilai |
|---|---|
| Status | Done |
| Epic | PBI-01 — Authentication and Profile |
| Sprint | 7 |
| Estimasi | 3 SP |
| PIC | Sukma — Auth, Payment & Fulfillment |
| Desainer Figma (reviewer UI) | Sukma (FR-001) |
| Bergantung pada | 1.1 |

## Story

As a pengguna,
I want memulihkan akun dan (untuk owner/admin) memakai TOTP,
So that akun tetap aman walau lupa password.

## Acceptance Criteria

1. **AC-1.1** Pelanggan dapat mendaftar, login, logout, dan meminta reset password (tautan/OTP); tautan/OTP kedaluwarsa wajib diminta ulang (UC-001 alur alternatif).
2. **AC-1.5** Admin dan owner hanya dibuat oleh pihak berwenang (seed/CLI), tidak melalui registrasi publik (UC-001 prasyarat).

## Tasks

- [ ] `EmailPort` + driver `log` (AD-11, AD-14)
- [ ] Reset token hash, sekali pakai, 30 menit; token kedaluwarsa wajib minta ulang
- [ ] TOTP wajib untuk role di `security.totp_roles`
- [ ] Seeder/CLI owner & admin; `AuditLog::record` + tabel `activity_logs` append-only (AD-14)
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
