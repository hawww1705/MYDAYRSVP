# Laporan Audit Keamanan & Ketahanan — Undangan Pernikahan Digital & RSVP EO

Dokumen ini merangkum hasil audit keamanan, isolasi multi-tenant, ketahanan halaman publik, keamanan unggahan media, pencegahan formula injection, konkurensi, perlindungan kredensial Google Sheets, serta performa skala 5.000 tamu pada aplikasi **Undangan Pernikahan Digital & RSVP EO**.

---

## Ringkasan Eksekutif

| ID | Prioritas | Kategori | Judul Temuan | Status |
|---|---|---|---|---|
| **AUD-01** | **TINGGI** | 1. Isolasi Tenant | Disambiguasi event publik `/i/{slug}?code=...` saat dua EO memakai `slug` event yang sama & keunikan global `access_code` | **Diperbaiki** |
| **AUD-02** | **TINGGI** | 3. XSS & Keamanan Unggahan | Potensi polyglot/script pada upload `.mp3`, risiko Image Decompression Bomb (OOM), dan injeksi CSS pada design tokens (`:root`) | **Diperbaiki** |
| **AUD-03** | **TINGGI** | 4. Formula Injection | Mitigasi Formula Injection (DDE) pada 3 sheet ekspor Excel (`Ringkasan`, `Daftar Tamu`, `Ucapan`), `EventGuestLinksExport`, dan `valueInputOption=RAW` di Google Sheets | **Diperbaiki** |
| **AUD-04** | **TINGGI** | 5. Race Condition | Race condition `open_count` hilang saat dua perangkat membuka kode yang sama bersamaan & serialisasi `Cache::lock` pada `POST /i/{slug}/rsvp` | **Diperbaiki** |
| **AUD-05** | **SEDANG** | 2. Kode Tamu & Rate Limit | Brute-force kode undangan lintas slug dari satu IP & pencegahan kebocoran data/nomor WA tamu di halaman publik | **Diperbaiki** |
| **AUD-06** | **SEDANG** | 6. Kredensial Google | Redaksi otomatis `private_key` PEM, JWT assertion, dan OAuth token pada pesan error/log Google Sheets serta `#[\SensitiveParameter]` | **Diperbaiki** |
| **AUD-07** | **SEDANG** | 7. Validasi & PII di Log | Masking nomor telepon di dalam catatan log (`maskPhonesInText`) & sanitasi handle Instagram pada konten undangan | **Diperbaiki** |
| **AUD-08** | **SEDANG** | 8. Performa 5.000 Tamu | Indeks komposit `(event_id, first_opened_at)`, `(event_id, link_sent_at)`, `(event_id, name)`, `(event_id, is_visible, is_pinned, id)` & proyeksi kolom pada `bulkMessages` | **Diperbaiki** |
| **AUD-09** | **RENDAH** | 5. Upload Excel | Pembatasan maksimum `MAX_IMPORT_ROWS = 5000` baris per file import Excel | **Aktif** |
| **AUD-10** | **RENDAH** | 6. Kredensial Google | Rotasi berkala `APP_KEY` untuk kolom `encrypted` (`google_sheets_credentials`) memerlukan prosedur re-enkripsi terjadwal | **Catatan Operasional** |

---

## Detail Temuan & Perbaikan

### AUD-01 (TINGGI) — Isolasi Tenant & Disambiguasi Resolusi Event Publik Lintas EO
- **Kategori**: 1. Isolasi Tenant
- **Lokasi**: `app/Http/Controllers/PublicInvitationController.php`, `app/Models/Guest.php`, `app/Models/Concerns/BelongsToOrganization.php`, `app/Policies/*`
- **Masalah**:
  1. Seluruh model tenant (`Event`, `Guest`, `ImportBatch`, `Media`, `Wish`, `RsvpLog`) telah dilindungi `OrganizationScope` (`BelongsToOrganization`) dan `Route::scopeBindings()`. Namun karena constraint `events` mengizinkan dua EO berbeda memiliki `slug` event yang sama (`UNIQUE(organization_id, slug)`), query publik `Event::withoutGlobalScopes()->where('slug', $slug)->firstOrFail()` dapat mengambil event milik EO A ketika tamu milik EO B membuka `/i/{slug}?code={code_eo_b}`.
  2. `Guest::generateUniqueAccessCode()` sebelumnya hanya memeriksa keunikan per `event_id`.
- **Perbaikan**:
  1. Memperbarui `PublicInvitationController::resolvePublicEvent()` agar memprioritaskan event berstatus `is_published = true` yang memiliki tamu dengan `access_code` terkait (`whereExists`).
  2. Memperbarui `Guest::generateUniqueAccessCode()` agar memeriksa keunikan `access_code` secara global lintas seluruh tabel `guests`.

### AUD-02 (TINGGI) — Keamanan Unggahan Media (Anti-SVG, Anti-Polyglot MP3, Decompression Bomb) & Sanitasi CSS Tokens
- **Kategori**: 3. XSS & Keamanan Unggahan
- **Lokasi**: `app/Services/MediaUploadService.php`, `app/Http/Controllers/PublicInvitationController.php`
- **Masalah**:
  1. Pada `MediaUploadService::uploadMusic()`, tipe MIME `application/octet-stream` dapat lolos apabila file berisi skrip (`<?php`, `<script`, `<svg`) yang diberi ekstensi `.mp3`.
  2. Pada `MediaUploadService::uploadImage()`, file gambar terkompresi dengan dimensi piksel ekstrem (mis. 20.000×20.000 px) dapat memicu kehabisan memori (Image Decompression Bomb) saat `imagecreatefromstring()` dipanggil.
  3. Nilai CSS variables pada `:root` di halaman undangan publik perlu dicegah dari penyisipan `url(javascript:...)`, `@import`, `expression()`, atau backslash escape (`\`).
- **Perbaikan**:
  1. Menambahkan `MediaUploadService::isValidMp3Header()` yang memverifikasi magic bytes MP3 (`ID3` atau frame sync `0xFF 0xE0`) dan menolak file yang mengandung tag `<?php`, `<script`, `<svg`, atau `<html`, serta menolak nama file dengan `..`.
  2. Memeriksa dimensi gambar dengan `getimagesize()` sebelum dekode piksel dan menolak gambar di atas `6000x6000` piksel (`MAX_IMAGE_DIMENSION`).
  3. Memperketat `PublicInvitationController::sanitizeCssTokens()` agar hanya menerima kunci yang terdaftar di `Theme::baseDesignTokens()` dan menolak nilai yang mengandung `url(`, `expression(`, `javascript:`, `@import`, `\`, `<`, `>`, `{`, `}`, atau `;`.

### AUD-03 (TINGGI) — Pencegahan Formula Injection pada Multi-Sheet Excel Export & Google Sheets
- **Kategori**: 4. Formula Injection
- **Lokasi**: `app/Support/SpreadsheetSafety.php`, `app/Exports/Sheets/{EventSummarySheet,EventGuestsSheet,EventWishesSheet}.php`, `app/Exports/EventGuestLinksExport.php`, `app/Services/GoogleSheetsSyncService.php`
- **Masalah**:
  1. Seluruh input pengguna (`nama`, `no_wa`, `kategori`, `ucapan`) yang diawali `=`, `+`, `-`, `@`, `\t`, atau `\r` berisiko dieksekusi sebagai formula di Excel maupun Google Sheets.
  2. Pada `GoogleSheetsSyncService`, penggunaan `valueInputOption=USER_ENTERED` meminta Google Sheets mengevaluasi string yang dimulai dengan karakter formula.
- **Perbaikan**:
  1. Menerapkan `SpreadsheetSafety::escapeCell()` pada seluruh kolom teks di `EventSummarySheet`, `EventGuestsSheet`, `EventWishesSheet`, `EventGuestLinksExport`, dan `ImportFailedRowsExport`.
  2. Mengubah seluruh operasi tulis/append/batchUpdate di `GoogleSheetsSyncService` menjadi `valueInputOption=RAW` ditambah `SpreadsheetSafety::escapeCell()` sebagai pertahanan berlapis.

### AUD-04 (TINGGI) — Mitigasi Race Condition Buka Undangan & Pengiriman RSVP Bersamaan
- **Kategori**: 5. Race Condition
- **Lokasi**: `app/Http/Controllers/PublicInvitationController.php`, `app/Services/RsvpService.php`
- **Masalah**:
  1. Saat dua perangkat membuka link `/i/{slug}?code=...` secara bersamaan, `$guest->open_count + 1` di memori PHP berisiko menyebabkan *lost update* (hitungan hanya bertambah 1).
  2. Dua request `POST /i/{slug}/rsvp` yang datang bersamaan untuk kode atau IP yang sama dapat melewati pengecekan duplikasi `Wish` atau pembuatan tamu `is_unregistered` sebelum transaksi pertama selesai.
- **Perbaikan**:
  1. Mengubah pencatatan buka undangan di `PublicInvitationController::show()` menjadi operasi SQL atomik tunggal (`open_count = open_count + 1`, `first_opened_at = COALESCE(first_opened_at, NOW())`).
  2. Membungkus `PublicInvitationController::submitRsvp()` dengan `Cache::lock("public-rsvp-lock:{$event->id}:...", 10)` selain `lockForUpdate()` di dalam `RsvpService::record()` dan idempotensi `submission_token`.

### AUD-05 (SEDANG) — Rate Limit Brute-Force Kode Tamu & Perlindungan Privasi Halaman Publik
- **Kategori**: 2. Kode Tamu
- **Lokasi**: `app/Http/Controllers/PublicInvitationController.php`, `app/Providers/AppServiceProvider.php`
- **Masalah**:
  Penyerang yang mencoba menebak kode akses dengan merotasi beberapa slug event dapat menghindari rate limit per-slug.
- **Perbaikan**:
  Menambahkan rate limiter global per-IP `public-invalid-code-ip:{ip}` (25 percobaan/menit) di samping rate limiter per-slug `public-invalid-code:{slug}:{ip}` (10 percobaan/menit) serta rate limiter `public-rsvp` (10 req/menit per IP dan 5 req/menit per kode). Halaman publik sama sekali tidak menampilkan nomor WhatsApp tamu maupun data tamu lain.

### AUD-06 (SEDANG) — Enkripsi & Redaksi Kredensial Google Service Account
- **Kategori**: 6. Kredensial Google
- **Lokasi**: `app/Models/Organization.php`, `app/Services/GoogleSheetsSyncService.php`
- **Masalah**:
  Pesan exception dari OpenSSL atau Google OAuth/Sheets API berpotensi menyertakan potongan `private_key`, JWT assertion, atau bearer token `ya29...` ke dalam log atau kolom `last_sheet_error`.
- **Perbaikan**:
  Menambahkan `GoogleSheetsSyncService::redactSecrets()` untuk menyamarkan blok PEM `-----BEGIN...`, token `ya29.*`, dan JWT `eyJ...`, serta menambahkan atribut `#[\SensitiveParameter]` pada parameter token sensitif.

### AUD-07 (SEDANG) — Masking Nomor Telepon pada Catatan Log & Sanitasi Handle Instagram
- **Kategori**: 7. Mass Assignment, Validasi Input & PII di Log
- **Lokasi**: `app/Services/PhoneNumberNormalizer.php`, `app/Http/Controllers/GuestController.php`, `app/Models/Event.php`
- **Masalah**:
  Catatan bebas (`note`) saat admin melakukan override status RSVP dapat memuat nomor telepon tamu yang kemudian tercatat ke file log.
- **Perbaikan**:
  Menambahkan `PhoneNumberNormalizer::maskPhonesInText()` untuk menyamarkan seluruh pola nomor telepon Indonesia di dalam catatan log, serta membersihkan `groom_instagram` dan `bride_instagram` agar hanya berisi karakter handle valid (`[a-zA-Z0-9._]`).

### AUD-08 (SEDANG) — Optimasi Indeks Komposit & Proyeksi Memori untuk 5.000 Tamu
- **Kategori**: 8. Performa & N+1
- **Lokasi**: `database/migrations/2026_01_02_000009_add_audit_performance_indexes.php`, `app/Http/Controllers/GuestController.php`
- **Masalah**:
  Filter daftar tamu berdasarkan `link_status` (`first_opened_at`, `link_sent_at`), pengurutan `name` pada 5.000 tamu, serta feed ucapan publik (`is_visible`, `is_pinned`, `id`) membutuhkan indeks komposit agar tidak melakukan *full table scan* atau *filesort*.
- **Perbaikan**:
  Menambahkan indeks komposit `guests_event_first_opened_idx`, `guests_event_link_sent_idx`, `guests_event_name_idx`, dan `wishes_public_feed_idx`, serta membatasi `SELECT` kolom pada `GuestController::bulkMessages()`.
