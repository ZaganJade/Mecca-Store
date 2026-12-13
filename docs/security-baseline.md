# Security baseline dan backup (Story 15.4)

Checklist SEC-01..SEC-14 (FSD 5.5, `architecture.md`) terhadap kode di repo ini, plus prosedur backup/restore (NFR-06). Status:

- **Ada**: diterapkan dan punya test.
- **Sebagian**: diterapkan di aplikasi, sisanya butuh lingkungan deploy atau keputusan tim.
- **Belum**: belum ada di repo.

Diperbarui saat Story 15.4. Status di sini hanya untuk branch `main` ditambah PR Story 15.4; fitur dari PR yang belum di-merge tidak dihitung.

## Checklist SEC-01..SEC-14

| SEC | Status | Implementasi | Bukti |
|---|---|---|---|
| SEC-01 Autentikasi | Ada | Hash bcrypt (adaptif), lockout dari Settings `security.lockout_*`, pesan login generik, token reset di-hash dan sekali pakai, TOTP wajib owner/admin, rate limit 2FA/passkey. Login passkey memakai cek status akun yang sama (nonaktif/terkunci ditolak dan tercatat `auth.login_blocked`). | `tests/Feature/Identity/Story11AuthTest.php`, `PasskeyLoginStatusTest.php`, `Story12AuthSecurityTest.php`, `tests/Feature/Security/SecurityBaselineTest.php` |
| SEC-02 Sesi | Sebagian | Cookie HttpOnly + SameSite=lax; `secure` otomatis di production; sesi dicabut saat logout. Idle timeout = `SESSION_LIFETIME`. **Belum**: absolute timeout dan pencabutan sesi saat role berubah (belum ada alur ubah role). | `SecurityBaselineTest` (AC-15.5), `RevokeAuthSessionOnLogout` |
| SEC-03 Otorisasi | Ada | Gate per role + permission granular (Story 15.2) di route dan aksi; pemeriksaan pemilik objek (alamat, order, retur); harga agen dihitung server. Last-owner guard: owner selalu memegang semua permission; staf (termasuk owner terakhir) tidak bisa menghapus akunnya sendiri lewat pengaturan profil (route `can:shop` + action `DeleteOwnAccount`). | `tests/Feature/Identity/RoleAccessTest.php`, `PermissionMatrixTest.php` (PR 15.2), `tests/Feature/Settings/AccountDeletionTest.php` |
| SEC-04 HTTPS | Sebagian | Production: URL dipaksa `https`, HSTS 1 tahun hanya lewat HTTPS. **Deploy**: TLS staging/production dan webhook HTTPS publik menunggu keputusan hosting (spine: Deferred). | `SecurityBaselineTest` (AC-15.5) |
| SEC-05 Input dan header | Sebagian | Validasi FormRequest, query builder berparameter, React meng-escape output, proteksi CSRF/forgery Laravel di grup `web`, header `nosniff`/`DENY`/Referrer/Permissions-Policy. Rate limit endpoint publik per user (login) atau IP (guest): pencarian katalog 60/menit, voucher (`checkout/shipping`) 10/menit, langkah checkout (`checkout/address`, `checkout/orders`) 10/menit bersama; login memakai lockout SEC-01. **Belum**: Content-Security-Policy (butuh nonce Vite). **Deploy**: `APP_DEBUG=false` di production (`.env.example` bernilai `true` untuk dev); isi `TRUSTED_PROXIES` (IP/CIDR proxy, dibaca `config/trustedproxy.php`) bila di belakang reverse proxy agar kuota per IP tidak dibagi semua guest; jangan `*` bila server juga bisa dijangkau langsung. | `SecurityBaselineTest` (AC-15.4, AC-15.5), `tests/Feature/Security/PublicRateLimitTest.php`, `TrustedProxyTest.php` |
| SEC-06 Payment | Ada | Signature + replay window + dedup `(provider, provider_event_id)`; amount/reference tidak cocok → under_review; callback browser tidak menetapkan paid; refund dibatasi eligible amount. | `tests/Feature/Payment/Story62WebhookTest.php`, `PaymentEventReconciliationTest.php` |
| SEC-07 Secret | Sebagian | Secret hanya di environment (`.env` di-ignore); password MySQL untuk backup lewat `MYSQL_PWD`, bukan argumen proses. **Belum**: secret scanning di CI. | `.gitignore`, `app/Console/Commands/BackupDatabaseCommand.php` |
| SEC-08 Upload | Sebagian | Validasi tipe/ukuran/jumlah (retur dari Settings `upload.*`; media katalog masih literal 5 MB), gambar di-encode ulang (EXIF hilang), nama acak, bukti retur di disk private + signed URL. **Belum**: scan malware; media katalog membaca Settings. | `tests/Feature/Catalog/AdminProductMediaTest.php`, `tests/Feature/Return/ReturnSubmissionTest.php` |
| SEC-09 Privasi | Sebagian | Activity log menyamarkan IP dan teks sensitif; unduhan ekspor lewat signed URL berbatas waktu; backup terenkripsi. Hapus akun mandiri: pelanggan/agen yang punya order dianonimkan (nama, email, telepon, kredensial, 2FA/passkey, sesi; alamat tersimpan dihapus, profil agen disamarkan) dengan snapshot order tetap disimpan; tanpa order dihapus. **Deploy**: enkripsi at rest database/storage. **Belum**: retensi evidence retur, permintaan akses/koreksi data, catatan layanan (teks bebas, append-only) yang tetap tersimpan untuk akun anonim, dan pembatasan ekspor PII ke owner. | `ActivityLogViewerTest.php`, `SecurityBaselineTest` (AC-15.6), `tests/Feature/Settings/AccountDeletionTest.php` |
| SEC-10 Integritas | Ada | `DB::transaction` + `lockForUpdate` untuk order/stok/payment/refund; movement stok dan activity log append-only. | `tests/Feature/Inventory/*`, `tests/Feature/Order/OrderStateMachineTest.php` |
| SEC-11 Audit | Sebagian | Aksi kritis tercatat (aktor, waktu, objek, before/after, IP tersamar); model menolak update/delete activity log; viewer owner-only. **Deploy**: akun DB aplikasi tanpa hak UPDATE/DELETE pada `activity_logs`. | `ActivityLogViewerTest.php` |
| SEC-12 Backup/restore | Ada | `backup:run` harian 01:00 WIB, AES-256-GCM dengan kunci terpisah, retensi 14 hari, gagal keras bila kunci kosong; `backup:restore` teruji. **Deploy**: arahkan `BACKUP_PATH`/`BACKUP_DISK` ke lokasi terpisah dari server aplikasi. | `SecurityBaselineTest` (AC-15.6) |
| SEC-13 Monitoring | Sebagian | Correlation id `X-Request-Id` di setiap respons dan konteks log, tanpa PII. **Belum**: alert webhook/queue/5xx/login gagal dan uptime check. | `SecurityBaselineTest` (AC-15.4) |
| SEC-14 Supply chain | Belum | Review kode lewat PR + CODEOWNERS. **Belum**: workflow CI (dependency audit, test, lint) dihapus di PR #36; perlu dipulihkan atau diputuskan lewat `bmad-correct-course`. | `.github/CODEOWNERS` |

## OWASP Top 10 (2021)

| Risiko | Kontrol di repo |
|---|---|
| A01 Broken Access Control | SEC-03: gate route + aksi, pemeriksaan pemilik objek, signed URL. |
| A02 Cryptographic Failures | Bcrypt, cookie terenkripsi, backup AES-256-GCM, HSTS production. |
| A03 Injection | Query builder/Eloquent berparameter; React escape; Blade `{{ }}` di email. |
| A04 Insecure Design | State machine order/payment/stok server-side (AD-2), idempotensi webhook dan job. |
| A05 Security Misconfiguration | Header keamanan, `secure` cookie default production; `APP_DEBUG=false` wajib di deploy. |
| A06 Vulnerable Components | **Gap**: tidak ada dependency audit otomatis sejak CI dihapus (SEC-14). |
| A07 Identification and Authentication Failures | Lockout, TOTP owner/admin, token reset sekali pakai. |
| A08 Software and Data Integrity Failures | Signature webhook + replay window; lockfile composer/npm. |
| A09 Logging and Monitoring Failures | Activity log append-only, log kegagalan job, correlation id; alert belum ada. |
| A10 SSRF | Panggilan provider hanya lewat port dengan URL dari config, bukan input pengguna. |

## Backup dan restore (NFR-06)

Target PRD §12A: RPO ≤ 24 jam, RTO ≤ 4 jam, retensi 14 hari.

### Setup

1. Buat kunci dan simpan juga di password manager tim, terpisah dari server:
   `php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"`
2. Isi `BACKUP_ENCRYPTION_KEY`, lalu `BACKUP_PATH` (atau `BACKUP_DISK`) ke lokasi di luar server aplikasi.
3. Pastikan scheduler jalan (`php artisan schedule:work` atau cron `schedule:run`); `backup:run` terdaftar harian 01:00 WIB.
4. MySQL: server butuh `mysqldump` dan `mysql` di PATH.

### Restore (latihan, target < 4 jam)

1. Pilih arsip terbaru: daftar file `db-*.enc` di lokasi backup.
2. Uji ke database terpisah dulu:
   `php artisan backup:restore db-YYYYMMDD-HHMMSS.mysql.sql.enc --database=mecca_restore_check`
   (SQLite dev: `--to=/path/restore.sqlite`).
3. Cek jumlah baris tabel inti (`users`, `orders`, `payments`, `stock_balances`) terhadap produksi.
4. Pemulihan nyata: aktifkan maintenance mode, jalankan restore ke database aplikasi dengan `--force`, jalankan `php artisan migrate --force`, matikan maintenance mode.
5. Catat waktu mulai/selesai di activity log tim sebagai bukti RTO.

Test otomatis `SecurityBaselineTest` (AC-15.6) menjalankan backup → restore ke file baru → membandingkan jumlah `users` setiap kali suite berjalan. Latihan restore MySQL di staging tetap perlu dilakukan manual sebelum produksi.
