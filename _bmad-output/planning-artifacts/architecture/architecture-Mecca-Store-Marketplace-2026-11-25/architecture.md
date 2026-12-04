---
title: Architecture Document — Mecca Store Marketplace
status: draft
created: 2026-11-24
updated: 2026-11-28
inputDocuments:
  - FSD_Kelompok4.pdf
  - fsd_extracted.txt
  - _bmad-output/planning-artifacts/prds/prd-Mecca-Store-Marketplace-2026-11-25/prd.md
---

# Arsitektur — Mecca Store Marketplace

## Dasar dan batas keputusan

Sumber utama: FSD 5.1–5.5. Modular monolith (ARC-P01) diadopsi di atas Laravel 13 + Inertia/React, PHP 8.4, MySQL 8.4 LTS (AD-8, keputusan teknis pelengkap yang diizinkan user 2026-11-28; tidak menambah fitur). Invariant mengikat ada di `ARCHITECTURE-SPINE.md`; dokumen ini merinci tabel pendukungnya.

## Layer (FSD 5.1.1)

| ID | Layer | Komponen dan tanggung jawab |
|---|---|---|
| ARC-01 | Presentation | Storefront customer dan dashboard admin/owner, mobile-first; katalog, checkout, order, inventory, HPP, agen, retur, promosi, analytics. |
| ARC-02 | Application/API | Validasi input, otorisasi, orchestration use case, transaction boundary, idempotency. |
| ARC-03 | Background Processing | Queue, worker, scheduler: expiry reservation, payment reconciliation, notifikasi, tracking, variance opname, low stock scan, return window, export. |
| ARC-04 | Domain | Rule pricing, inventory, order, payment, agent, return, promotion, metric dictionary; independen dari UI/provider. |
| ARC-05 | Data | Database relasional untuk transaksi/config/log; object/file storage untuk media, evidence privat, dan hasil ekspor. |
| ARC-06 | Integration | Payment, shipping, email/OTP, social API via adapter; secret hanya environment/secret store. |
| ARC-07 | Security | RBAC, validasi, sesi, rate limit, CSRF, upload, masking, audit. |
| ARC-08 | Observability & Ops | Log terstruktur, health check, backup, restore, alert job gagal, monitoring webhook. |

```mermaid
graph TD
  UI[ARC-01 Presentation] --> API[ARC-02 Application/API]
  API --> Domain[ARC-04 Domain]
  Jobs[ARC-03 Background] --> Domain
  Domain --> Data[ARC-05 Data]
  API --> Integrations[ARC-06 Integration]
  Jobs --> Integrations
  Security[ARC-07 Security] -.-> API
  Ops[ARC-08 Observability and Ops] -.-> Jobs
  Ops -.-> API
```

## Modul dan kepemilikan data (FSD 5.1.2)

| ID | Modul | Data milik modul | FR |
|---|---|---|---|
| ARC-M01 | Identity & Access | DAT-01..03 | FR-001, FR-003 |
| ARC-M02 | Customer & Agent | DAT-05..09 | FR-002, FR-032..034 |
| ARC-M03 | Catalog | DAT-10 | FR-004..008 |
| ARC-M04 | Inventory | DAT-11..14 | FR-022..025 |
| ARC-M05 | Pricing & HPP | DAT-15, DAT-16, DAT-19 | FR-026..031 |
| ARC-M06 | Cart & Checkout | DAT-04, DAT-17 | FR-009, FR-010 |
| ARC-M07 | Order | DAT-18, DAT-20, DAT-21 | FR-016..018 |
| ARC-M08 | Payment & Reconciliation | DAT-22..27 | FR-014, FR-015 |
| ARC-M09 | Shipping & Fulfillment | DAT-28, DAT-29 | FR-012, FR-019, FR-020 |
| ARC-M10 | Promotion & Campaign | DAT-30..32 | FR-011, FR-038, FR-039 |
| ARC-M11 | Return | DAT-33, DAT-34 | FR-035..037 |
| ARC-M12 | Notification | DAT-38 | FR-021 |
| ARC-M13 | Analytics & Reporting | DAT-39; hanya membaca data modul lain | FR-040, FR-041 |
| ARC-M14 | Administration | DAT-35..38 | FR-042 |

DAT-38 memuat content_pages dan notifications: Administration mengelola konten, Notification mengelola notifikasi. Jangan memberi kedua modul hak menulis objek yang sama tanpa batas tanggung jawab tersebut.

## Prinsip (FSD 5.1.3)

- ARC-P01: modular monolith dengan batas tegas adalah usulan FSD, bukan kebutuhan microservice.
- ARC-P02: order, stock, payment, refund memakai transaction boundary dan locking; panggilan provider di luar transaksi database.
- ARC-P03: verifikasi webhook, simpan payment_events, balas cepat, proses asinkron secara idempotent.
- ARC-P04: kegagalan notifikasi/tracking/social tidak mengubah status transaksi; shipping/social mempunyai fallback manual.
- ARC-P05: hanya service pemilik boleh mengubah status sesuai matriks 5.3; modul lain tidak melakukan UPDATE langsung.
- ARC-P06: Analytics hanya membaca, dengan satu metric dictionary.
- ARC-P07: database hanya menyimpan secret_ref; secret asli hanya environment/secret store.

## Kontrak data dan state

DAT-01..39 mengikuti entitas FSD 5.2; nama dan field rinci tetap mengacu tabel sumber, bukan nama singular pada contoh task lama. Snapshot order menyimpan harga, diskon, HPP, biaya transaksi, dan aturan agen (BRULE-02). HPP versi lama tidak diubah. Available = on_hand − reserved, tidak negatif. Movement, status history, dan activity log append-only.

Dimensi terpisah: order_status, payments.status/cod_settlements, dan shipment_status. COD boleh confirmed tanpa paid. Semua transisi dan efek samping wajib mengikuti **seluruh matriks FSD 5.3**, bukan ringkasan processing → shipped → delivered. Status yang tidak tercantum ditolak server-side. Agen memakai pending/active/suspended/rejected (DAT-06); review/approval adalah aksi, bukan enum tambahan.

Webhook memakai signature, replay protection, cek referensi/amount, dedup (provider, provider_event_id). Redirect browser bukan sumber paid. Refund dibatasi eligible paid amount dan idempotency_key. Release reservation/adjustment juga idempotent (DAT-27). Shipment menyimpan event provider mentah beserta pemetaannya. Evidence retur privat; restock hanya setelah inspeksi layak.

## Profit dan analytics

BRULE-15: contribution profit estimate dihitung dari net item revenue dikurangi HPP, payment fee, shipping subsidy, promo, dan biaya transaksi yang tersedia. BRULE-17 memisahkan actual shipping, shipping charged, dan subsidy. Jangan memakai rumus lama yang menambahkan biaya atau menggandakan diskon. Definisi pengakuan omzet, perlakuan shipping charged, cancel/refund, filter waktu dan contoh angka perlu disetujui dalam metric dictionary (ARC-P06, BRULE-25, FSD 6.2/6.3 pertanyaan 9); belum boleh dinyatakan selesai. Biaya tidak lengkap berlabel estimate/incomplete, bukan laporan akuntansi formal.

## UI dan aksi kritis

FSD 5.4/UI-01..11: storefront/dashboard mobile-first, identitas maroon, label/fokus/alt text/kontras, loading/empty/error/success states. Satu aksi kritis utama per layar; konfirmasi, otorisasi, approval, dan audit mengikuti AKS-01..11. Tabel layar sempit memakai pola 5.4.2. Tidak ada fitur pre-order, Purchase Order, atau marketplace sync (PBI-17 Won't).

## Security baseline (FSD 5.5)

| ID | Kontrol |
|---|---|
| SEC-01 | Autentikasi: adaptive hash, lockout/rate limit, pesan generik, hashed single-use reset/OTP. Angka 5 percobaan/15 menit, token 30 menit dan TOTP Owner/Admin adalah usulan FSD, bukan persetujuan baru. |
| SEC-02 | Sesi: HttpOnly/Secure/SameSite, rotasi ID, idle/absolute timeout, revoke saat logout/reset/perubahan role. |
| SEC-03 | Otorisasi: RBAC route/service/data scope, pemeriksaan pemilik objek, harga agen server-side, last-owner guard. |
| SEC-04 | HTTPS/TLS staging/production; webhook sandbox HTTPS publik sejak Sprint 2; HSTS production. |
| SEC-05 | Validasi server, parameterized query, encoding, CSRF, header keamanan, rate limit publik, sanitasi UTM, debug mati. |
| SEC-06 | Payment: halaman/token provider, signature/replay/amount/reference/dedup, refund idempotent; callback browser tidak menetapkan paid. |
| SEC-07 | Secret: environment/secret store, secret_ref, masking/write-only UI, rotasi, OAuth terenkripsi di secret store, secret scanning. |
| SEC-08 | Upload/evidence: allowlist/verifikasi isi, batas ukuran/jumlah (usulan 5 MB/5 file), nama acak, hapus EXIF, scan malware, private storage dan signed URL berumur pendek. |
| SEC-09 | Privasi: least privilege PII, enkripsi at rest DB/backup/storage, masking log, retensi/anonymization dan permintaan akses/koreksi/hapus. |
| SEC-10 | Integritas: locking/transaksi order/stock/payment/refund; ledger/history/log append-only. |
| SEC-11 | Audit: AKS-01..11, aktor/waktu/objek/referensi/before-after/IP, masking; akun DB aplikasi tanpa UPDATE/DELETE activity_logs, hanya owner mengakses log. |
| SEC-12 | Backup/restore: database dan file/evidence terenkripsi, lokasi terpisah, restore diuji; RPO ≤24 jam/RTO ≤4 jam dan retensi 14–30 hari adalah usulan FSD. |
| SEC-13 | Monitoring: correlation ID tanpa PII/secret, alert webhook/queue/expiry/reconciliation/5xx/login gagal, uptime halaman inti. |
| SEC-14 | Quality/supply chain: dependency scan CI, review kode, environment terpisah/sandbox, anonimisasi data non-production, checklist OWASP sebelum RC. |

## Kontrak port provider (AD-11)

Semua nominal integer rupiah (AD-10). `ProviderException{code, retryable}` untuk setiap kegagalan. Driver `mock` deterministik: skenario ditentukan dari input sehingga test dapat diulang.

| Port (pemilik) | Method | Input DTO | Output DTO | Skenario mock |
|---|---|---|---|---|
| `PaymentGatewayPort` (Payment) | `createCharge` | order_number, amount, method, customer_email, expires_at, idempotency_key | provider_ref, payment_url\|instructions, expires_at | sukses; amount berakhir `…01` → gagal; `…02` → expired |
| | `verifyWebhook` | raw_body, headers | WebhookEvent{provider, provider_event_id, provider_ref, status, amount, occurred_at} | signature `invalid` → `ProviderException(signature_invalid)`; timestamp > 5 menit → `replay_rejected` |
| | `fetchStatus` | provider_ref | status, amount, paid_at | dipakai job rekonsiliasi; mengikuti state mock tersimpan |
| | `refund` | provider_ref, amount, reason, idempotency_key | provider_refund_ref, status(processing\|succeeded\|failed) | kunci sama → hasil sama |
| `ShippingPort` (Shipping) | `quote` | origin, destination_area, weight_gram, items_value | list ShippingRate{courier, service, cost, etd_days} | tarif tetap dari tabel fixture dev |
| | `createShipment` | order_number, rate, recipient, items, idempotency_key | awb, label_url\|null | AWB `MOCK-<order_number>` |
| `TrackingPort` (Shipping) | `track` | courier, awb | list TrackingEvent{raw_status, mapped_status, occurred_at, raw_payload} | urutan event tetap: picked_up → in_transit → delivered |
| `EmailPort` (Notification) | `send` | to, template, data, idempotency_key | message_id | driver `log`; tidak pernah gagal kecuali alamat `fail@` |
| `SocialPublisherPort` (Promotion, Could) | `publish` | channel, caption, media_paths, campaign_url | post_ref\|null, mode(auto\|manual) | selalu `manual` = fallback campaign link UC-021 |

Raw webhook disimpan dulu ke `payment_events` (unik `provider, provider_event_id`), respons 200 cepat, lalu `ProcessPaymentEvent` job (ARC-P03). Mapping status provider → status FSD 5.3.3 hanya di `Payment/Infrastructure`.

## Kontrak antar modul (AD-9, AD-12)

**Panggilan sinkron di dalam transaksi pemilik** (via `Contracts/`):

| Pemanggil → Pemilik | Kontrak | Catatan |
|---|---|---|
| Checkout → Inventory | `StockReservations::reserve(order_id, lines[sku_id, qty], expires_at)` / `release(order_id, reason)` / `commit(order_id)` | idempotent per order_id; gagal → `InsufficientStock{sku_id, available}` |
| Checkout → Pricing | `PriceQuote::forCart(lines, customer_id)` → harga, HPP snapshot, rule agen snapshot | snapshot disalin ke order_items (BRULE-02) |
| Checkout → Promotion | `PromotionEvaluator::apply(cart, code\|null)` → diskon per baris + attribution | aturan stacking = fixture dev PRD |
| Checkout → Shipping | `ShippingPort::quote` | di luar transaksi DB (ARC-P02), hasil divalidasi ulang saat submit |
| Http admin / listener milik Order → Order | `OrderTransitions::apply(order_id, transition_id, actor, reason)` | modul lain tidak memanggilnya; mereka mendispatch event yang ditangani listener Order (AD-2, AD-12) |
| Semua → Administration | `AuditLog::record(actor, action, object, before, after, reason)` | append-only, sinkron sejak aksi kritis pertama (AD-5) |

**Domain event `afterCommit`** (payload minimal: `event_id` ULID, id objek, `occurred_at`):

| Event (pemilik) | Listener queued |
|---|---|
| `OrderPlaced` (Order) | Notification (konfirmasi), Analytics |
| `PaymentPaid` / `PaymentFailed` / `PaymentExpired` (Payment) | Order (transisi via `OrderTransitions`), Inventory (`commit` / `release`), Notification |
| `CodSettled` / `CodDiscrepancyFound` (Payment) | Order, Administration (alert) |
| `ShipmentCreated` / `ShipmentStatusChanged` (Shipping) | Order, Notification, Inventory (`commit` untuk COD) |
| `ReturnApproved` / `ReturnInspected` (Return) | Inventory (restock hanya bila layak), Payment (`Refunds::request(payment_id, amount, idempotency_key=return_number)`, batas eligible paid amount AD-3), Notification |
| `StockLow` (Inventory) | Notification (admin) |
| `HppVersionPublished` (Pricing) | Analytics |

Stok di-commit sekali per order: pada `PaymentPaid` untuk pembayaran online, pada `ShipmentCreated` untuk COD (COD boleh fulfillment sebelum paid). `commit` idempotent per order_id sehingga event duplikat tidak menggandakan efek (BRULE-06).

## Implementasi default (AD-14)

| Kontrak (pemilik) | Dibuat oleh | Default sampai story pemilik | Diganti oleh |
|---|---|---|---|
| `Settings::get(key)` + tabel `settings` berisi seed PRD §12A (Administration) | PBI-18 (Sprint 1) | baca seed; tanpa UI | PBI-15: UI Settings + permission |
| `AuditLog::record` + tabel `activity_logs` append-only (Administration) | PBI-01 (Sprint 1) | tulis persisten; tanpa layar viewer | PBI-15: viewer owner, filter, ekspor |
| `EmailPort` driver `log` (Notification) | PBI-01 (Sprint 1) | email reset/OTP ke log | PBI-07: template notifikasi order |
| `StockAvailability::available(sku_id)` + tabel `stock_balances` (Inventory) | PBI-02 (Sprint 1) | on_hand dari seed, reserved = 0 | PBI-04: reservasi; PBI-09: movement/opname |
| `ProductCatalog::categories()` / `ProductCatalog::search()` (Catalog) | PBI-02 Story 2.3 (Sprint 7) | fixture in-memory katalog; hanya produk dan kategori aktif | PBI-02 Story 2.1/2.2/2.4: query Eloquent produk + varian |
| `PriceQuote::forCart` (Pricing) | PBI-05 (Sprint 2) | harga retail SKU dari Catalog; HPP snapshot null → profit `is_complete=false` | PBI-10: HPP versi + floor; PBI-11: harga agen |
| `PromotionEvaluator::apply` (Promotion) | PBI-05 (Sprint 2) | tanpa diskon; attribution `Direct/Unknown` (BRULE-24) | PBI-13: voucher + UTM |
| Read model analytics | PBI-14 (Sprint 5) | — | — (konsumen; PBI-13 tidak bergantung padanya) |

Arah dependensi: PBI-10 → PBI-11 (agen memakai price list dan floor agen dari Pricing); PBI-13 → PBI-14 (analytics membaca attribution). Tidak ada siklus.

## Implementasi dan batas handoff

Framework BMAD resmi di `_bmad`; artefak di `_bmad-output`; `docs/` dan `.bmad/` arsip. Pohon aplikasi mengikuti Structural Seed spine (AD-9). Mock/adapter adalah driver default sampai provider final (FSD 1.5, pertanyaan 2/4/10/11). Nilai kebijakan bisnis (pertanyaan 3, 5–9) memakai fixture dev berlabel bukan-produksi di PRD; mengganti nilainya tidak mengubah kontrak di atas.
