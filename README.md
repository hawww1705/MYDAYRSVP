# Undangan Pernikahan Digital & Manajemen RSVP EO

Aplikasi web multi-tenant untuk Event Organizer (EO) guna membuat undangan pernikahan digital satu halaman (*single-page scroll*), mengelola daftar tamu & kode akses pribadi (`?code=`), mengumpulkan RSVP serta ucapan secara langsung, mengekspor laporan Excel multi-sheet, dan (opsional) menyinkronkan data RSVP ke Google Sheets. Aplikasi ini tidak menggunakan bot maupun integrasi API WhatsApp berbayar—pengiriman pesan dilakukan secara manual dari panel admin melalui tautan `https://wa.me/...`.

## Ringkasan Stack & Arsitektur

- **Framework & Bahasa**: Laravel 13, PHP 8.3+, MySQL 8.0+
- **Antarmuka**: Blade + Tailwind CSS + Alpine.js (mobile-first, tema berbasis CSS variables / design tokens)
- **Autentikasi & Multi-Tenant**: Laravel Breeze (`super_admin` dan `eo_admin`), isolasi data antar EO melalui global scope `BelongsToOrganization`, `TenantContext`, serta Policy per organisasi
- **Media, Ekspor & Queue**: `maatwebsite/excel`, pemrosesan gambar WebP + varian responsif via PHP GD, driver antrean `database`, serta pengujian dengan Pest
- **Keamanan**: Audit lengkap tersedia di [`docs/audit.md`](docs/audit.md)

---

## 1. Cara Menjalankan Lokal & Data Seeder

### Prasyarat Lingkungan Lokal
- **PHP 8.3+** dengan ekstensi aktif: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `xml`, `simplexml`, `zip`, `gd` (dengan dukungan WebP), `fileinfo`, `bcmath`, `intl`
- **Composer** 2.x
- **Node.js** 20+ & **npm**
- **MySQL** 8.0+

### Langkah Instalasi Lokal

1. Masuk ke direktori proyek lalu pasang dependensi backend dan frontend:
   ```bash
   cd rsvp-whatsapp-bot
   composer install
   npm install
   npm run build
   ```

2. Salin berkas environment dan buat kunci enkripsi aplikasi (`APP_KEY`):
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Sesuaikan konfigurasi database dan queue pada `.env` (pastikan database utama dan database test sudah dibuat di MySQL):
   ```dotenv
   APP_NAME="Undangan Digital & RSVP"
   APP_LOCALE=id
   APP_FALLBACK_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=rsvp_whatsapp_bot
   DB_USERNAME=root
   DB_PASSWORD=

   QUEUE_CONNECTION=database
   CACHE_STORE=database
   FILESYSTEM_DISK=local
   ```

4. Tautkan direktori storage publik agar foto galeri & musik MP3 yang diunggah bisa diakses web:
   ```bash
   php artisan storage:link
   ```

5. Jalankan migrasi dan seeder data contoh:
   ```bash
   php artisan migrate:fresh --seed
   ```

6. Jalankan aplikasi secara lokal menggunakan **3 terminal terpisah**:
   - **Terminal 1 — Web Server**:
     ```bash
     php artisan serve
     ```
   - **Terminal 2 — Queue Worker** (memproses job sinkronisasi Google Sheets `SyncGuestToGoogleSheetJob` dan `SyncAllGuestsToGoogleSheetJob`):
     ```bash
     php artisan queue:work --tries=3 --backoff=10,30,90
     ```
   - **Terminal 3 — Scheduler** (menjalankan jadwal task dari `routes/console.php` setiap menit di lokal):
     ```bash
     php artisan schedule:work
     ```

   > **Catatan Windows / Laragon**: Jika perintah default `php` belum mengarah ke PHP 8.3+, arahkan `PATH` pada sesi PowerShell ke PHP 8.3 terlebih dahulu (`$env:PATH = "C:\laragon\bin\php\php-8.3.33;" + $env:PATH`), dan jalankan build Vite lewat `cmd /c npm run build` bila eksekusi `npm.ps1` diblokir oleh ExecutionPolicy PowerShell.

7. Menjalankan seluruh pengujian Pest dan pemeriksaan gaya kode:
   ```bash
   php artisan test
   php vendor/bin/pint --test
   ```

### Ringkasan Data Seeder (`DatabaseSeeder`)
Perintah `php artisan migrate:fresh --seed` mengisi data awal berikut:
- **5 Preset Tema Sistem**: *Gelap Sinematik Marun*, *Putih dan Emas*, *Sage Green*, *Dusty Rose*, dan *Navy dan Emas*.
- **1 Organisasi EO Demo**: **MyDay Wedding Organizer** (`slug: myday`).
- **2 Akun Login**:
  - **EO Admin (`eo_admin`)**: `admin@myday.test` / password: `password`
  - **Super Admin (`super_admin`)**: `superadmin@rsvpapp.test` / password: `password`
- **1 Acara Demo Lengkap**: **Pernikahan Raka & Nadia** (`/i/pernikahan-raka-nadia`) beserta 11 section aktif (cover, kutipan/monogram/hashtag, mempelai pria & wanita, countdown & kalender, 2 sesi acara, form RSVP, ucapan, galeri & kisah cinta, 2 rekening bank + QRIS, penutup).
- **20 Tamu Contoh**: kode akses 12 karakter (`RN26BUDI0001` s/d `RN26WULA0020`), variasi status RSVP (`Hadir`, `Tidak Hadir`, `Menunggu`), variasi status link (`Belum Dikirim`, `Terkirim`, `Sudah Dibuka`), sebagian tamu tanpa nomor WA, 7 ucapan, dan 10 log RSVP.

---

## 2. Panduan Membuat Acara Baru

### A. Membuat Acara & Aturan Dasar
1. Login ke dashboard admin (`/login`) lalu buka menu **Daftar Event → Tambah Event** (`/events/create`).
2. Isi informasi utama acara: nama acara, *slug URL*, nama mempelai, jadwal acara utama/akad/resepsi, batas waktu RSVP (*deadline*), lokasi/venue, tautan Google Maps, tema awal, serta **Aturan Jumlah Pax**:
   - **Maksimal Sesuai Alokasi (`max_allocation`)**: tamu hanya bisa memilih jumlah hadir `1` sampai `pax_allocated`.
   - **Bebas Tanpa Batas Alokasi (`unlimited`)**: tamu publik dapat memilih `1` sampai `50` orang.
3. Setelah disimpan, centang publikasikan acara di Editor atau Pengaturan Event saat siap dibuka publik pada `/i/{event_slug}`.

### B. Import Daftar Tamu dari Excel
1. Masuk ke tab **Import Excel** (`/events/{event}/imports`).
2. Klik **Unduh Template (.xlsx)** yang memiliki kolom:
   - `nama` *(wajib)*
   - `no_wa` *(opsional — boleh kosong; jika diisi berawalan `0812...` atau `+62812...`, otomatis dinormalisasi ke `62812...` dan divalidasi unik per event)*
   - `pax` *(wajib, angka bulat minimal 1)*
   - `kategori` *(opsional, misal VIP / Keluarga / Partner)*
3. Unggah file `.xlsx`, `.xls`, atau `.csv` (maks. 10 MB, maks. 5.000 baris), periksa hasil **Preview & Validasi per Baris**, unduh laporan baris gagal bila ada, lalu klik **Konfirmasi & Impor**. Setiap tamu otomatis mendapat `access_code` acak 12 karakter yang unik.

### C. Mengisi Konten, Memilih/Mengubah Tema, Musik & Galeri
1. Buka tab **Editor Konten & Tema** (`/events/{event}/editor`):
   - **Konten & Section**: isi profil kedua mempelai beserta nama orang tua & akun Instagram, monogram & hashtag, ayat/kutipan, daftar sesi acara dinamis (Akad, Resepsi, dll.), kisah cinta (*story timeline*), teks penutup, template pesan WhatsApp (`{nama}`, `{link}`, `{acara}`, `{tanggal}`), pengaturan `allow_rsvp_without_code`, `wish_moderation`, serta atur urutan dan aktif/nonaktif 11 section.
   - **Foto & Galeri**: unggah foto sampul, foto mempelai pria/wanita, gambar latar khusus per section *(terpisah dari tema warna)*, serta foto galeri. Seluruh gambar JPEG/PNG/WebP otomatis dikonversi & dikompres menjadi `.webp` beserta varian responsif; format SVG ditolak demi keamanan. Urutan foto galeri dapat diatur ulang dengan *drag-and-drop*.
   - **Musik Latar (MP3)**: unggah hingga 5 file `.mp3` per acara (maks. 10 MB/lagu) dan beri nama tiap lagu. Halaman publik otomatis menampilkan pemutar mini dengan pilihan lagu.
   - **Hadiah & QRIS**: tambahkan kartu rekening bank beserta opsional gambar QRIS.
   - **Tema, Warna & Pratinjau Mobile**: pilih salah satu dari 5 preset atau pakai generator 2–3 warna (*Primary*, *Accent*, *Background*) untuk membuat palet turunan (`surface`, `muted`, `text`, `overlay`). Periksa indikator kontras **WCAG AA**, pilih font Google Fonts, lihat **Pratinjau Langsung Versi Mobile (360px)**, lalu terapkan ke event atau simpan ke **Pustaka Tema** (`/themes`) agar bisa diduplikasi/dipakai ulang lintas event organisasi Anda.

### D. Membagikan Link Undangan & Memoderasi Ucapan
1. Buka tab **Daftar Tamu & Link** (`/events/{event}/guests`):
   - Salin link pribadi tamu (`/i/{event_slug}?code={access_code}`) melalui tombol **Salin Link**, atau buat ulang kode dengan **Regenerate Kode**.
   - Sesuaikan template pesan WhatsApp lewat tombol **Edit Template Pesan WA**, lalu klik **WhatsApp** pada baris/drawer tamu untuk membuka `https://wa.me/...` dengan pesan terpersonalisasi dan klik **Tandai Terkirim** setelah terkirim.
   - Gunakan **Salin Pesan Semua Tamu** untuk menyalin pesan massal ke clipboard, atau **Export Excel Link (.xlsx)** untuk mengunduh daftar nama, nomor WA, dan link masing-masing tamu.
   - Tamu tanpa kode (jika diizinkan) muncul dengan label **Tidak Terdaftar** agar mudah ditinjau oleh admin.
2. Bila moderasi ucapan aktif atau Anda perlu menyembunyikan/menyematkan ucapan tertentu, buka tab **Moderasi Ucapan** (`/events/{event}/wishes`).

---

## 3. Setup Google Sheets (Opsional)

Sinkronisasi Google Sheets memungkinkan setiap RSVP baru atau perubahan jawaban dari halaman undangan maupun override admin otomatis menambah/memperbarui satu baris di spreadsheet acara (dicari berdasarkan kolom `guest_id`) melalui queue job.

1. **Buat Project & Aktifkan API**:
   - Buka [Google Cloud Console](https://console.cloud.google.com/), pilih atau buat project baru.
   - Masuk ke **APIs & Services → Library**, cari **Google Sheets API**, lalu klik **Enable**.
2. **Buat Service Account & Unduh Kunci JSON**:
   - Buka **IAM & Admin → Service Accounts → Create Service Account**.
   - Isi nama service account (misal `undangan-rsvp-sync`), selesaikan pembuatan tanpa perlu role project khusus.
   - Buka service account tersebut → tab **Keys → Add Key → Create new key → JSON**, lalu simpan file `.json` yang terunduh.
3. **Siapkan & Bagikan Spreadsheet**:
   - Buat Google Spreadsheet baru untuk acara Anda.
   - Salin **Spreadsheet ID** dari URL browser: `https://docs.google.com/spreadsheets/d/`**`SPREADSHEET_ID`**`/edit`.
   - Klik tombol **Share** di kanan atas Google Sheets, tempel alamat **`client_email`** dari dalam file JSON Service Account (misal `undangan-rsvp-sync@project.iam.gserviceaccount.com`), pilih akses **Editor**, lalu kirim/bagikan.
4. **Pasang di Aplikasi & Uji Koneksi**:
   - Buka **Dashboard Event** (`/events/{event}`), cari panel **Sinkronisasi Google Sheets**.
   - Centang **Aktifkan sinkronisasi otomatis**, isi **Spreadsheet ID**, isi nama tab (opsional, biarkan kosong untuk tab pertama), dan tempel isi file JSON Service Account ke kolom **Kredensial JSON Service Account** (disimpan terenkripsi dengan `APP_KEY` menggunakan `cast 'encrypted'` pada tabel `organizations`).
   - Klik **Simpan Pengaturan Sheets**, kemudian klik **Tes Koneksi** untuk memastikan akses berhasil.
   - Gunakan tombol **Sinkron Ulang Semua** bila sebelumnya sudah ada data tamu yang masuk atau setelah memperbaiki error sinkronisasi.

> Kegagalan sinkronisasi ke Google Sheets hanya dicatat pada panel status event & log aplikasi, dan **tidak akan menggagalkan** penyimpanan RSVP tamu.

---

## 4. Panduan Deploy ke VPS

Asumsi server target: Ubuntu 22.04 / 24.04 LTS, Nginx, PHP 8.3-FPM, MySQL 8.0, Composer, Node.js, Supervisor, dan Certbot SSL di `/var/www/undangan-rsvp`.

### A. Build Aplikasi & Storage Media
```bash
cd /var/www/undangan-rsvp
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache
```

### B. Contoh `.env` Produksi
Jangan meng-commit berkas `.env` ke Git. Gunakan konfigurasi produksi berikut:
```dotenv
APP_NAME="Undangan Digital & RSVP"
APP_ENV=production
APP_KEY=base64:ISI_DENGAN_HASIL_KEY_GENERATE_DAN_CADANGKAN_AMAN
APP_DEBUG=false
APP_URL=https://undangan.domain-anda.com

APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=id_ID

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=undangan_rsvp_prod
DB_USERNAME=undangan_app
DB_PASSWORD=GANTI_PASSWORD_MYSQL_KUAT

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true

FILESYSTEM_DISK=public
QUEUE_CONNECTION=database
CACHE_STORE=database
```

> **Peringatan `APP_KEY`**: Cadangkan nilai `APP_KEY` produksi di brankas rahasia terpisah. Jika `APP_KEY` hilang atau diganti tanpa re-enkripsi, kolom `google_sheets_credentials` pada tabel `organizations` tidak dapat didekripsi.

### C. Konfigurasi Web Server (Nginx)
Buat `/etc/nginx/sites-available/undangan-rsvp`:
```nginx
server {
    listen 80;
    server_name undangan.domain-anda.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name undangan.domain-anda.com;

    root /var/www/undangan-rsvp/public;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/undangan.domain-anda.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/undangan.domain-anda.com/privkey.pem;

    # Izinkan unggahan foto galeri (15 MB) dan MP3 (10 MB)
    client_max_body_size 20M;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~* \.(webp|jpg|jpeg|png|mp3|css|js|woff2)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
Pastikan juga konfigurasi `php.ini` untuk `php8.3-fpm` mengizinkan `upload_max_filesize = 16M` dan `post_max_size = 24M`, lalu aktifkan site Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/undangan-rsvp /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

### D. Supervisor untuk Queue Worker
Buat `/etc/supervisor/conf.d/undangan-worker.conf`:
```ini
[program:undangan-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/undangan-rsvp/artisan queue:work database --sleep=3 --tries=3 --backoff=10,30,90 --max-time=3600
directory=/var/www/undangan-rsvp
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/undangan-rsvp/storage/logs/worker.log
stopwaitsecs=3600
```
Aktifkan worker:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start undangan-worker:*
```
Setiap kali deploy pembaruan kode, jalankan `php artisan queue:restart` setelah `config:cache`.

### E. Cron untuk Scheduler
Tambahkan entri crontab user `www-data` (`sudo crontab -u www-data -e`):
```cron
* * * * * cd /var/www/undangan-rsvp && php artisan schedule:run >> /dev/null 2>&1
```

### F. Penyimpanan Media & Backup Database Otomatis
- **Penyimpanan Media**: Seluruh gambar terkonversi (`.webp`) dan file audio (`.mp3`) disimpan pada `storage/app/public/events/{event_id}` dan dilayani melalui symlink `public/storage`. Pastikan direktori `storage/app/public/events` ikut dicadangkan secara berkala (misal via `rsync`/`rclone` ke object storage). Bila menggunakan lebih dari satu server web, ubah disk media ke driver S3-compatible (MinIO / Amazon S3 / Cloudflare R2).
- **Backup Database MySQL**: Buat `/usr/local/bin/backup-undangan-db.sh` (`chmod 700`):
```bash
#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="/var/backups/undangan-rsvp"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"

mysqldump \
  --defaults-extra-file=/root/.my.cnf \
  --single-transaction \
  --routines \
  --triggers \
  undangan_rsvp_prod | gzip > "${BACKUP_DIR}/db_${TIMESTAMP}.sql.gz"

# Simpan backup 14 hari terakhir dan salin media event
tar -czf "${BACKUP_DIR}/media_${TIMESTAMP}.tar.gz" -C /var/www/undangan-rsvp/storage/app/public events 2>/dev/null || true
find "$BACKUP_DIR" -name "*.gz" -mtime +14 -delete
```
Jadwalkan backup harian pukul `02:00` di crontab `root`:
```cron
0 2 * * * /usr/local/bin/backup-undangan-db.sh >> /var/log/undangan-backup.log 2>&1
```
Simpan kredensial MySQL backup pada `/root/.my.cnf` (`chmod 600`) dan uji proses *restore* secara berkala.

---

## 5. Daftar Periksa Sebelum Go-Live

Centang seluruh butir berikut sebelum membagikan link undangan ke tamu nyata:

- [ ] **Uji di HP asli (lebar 360–430 px)**: Buka `/i/{event_slug}` dari ponsel Android/iOS; pastikan tombol **Buka Undangan** membuka halaman & memutar musik latar MP3 dengan normal, hitung mundur zona `Asia/Jakarta` akurat, tombol `.ics` & Google Calendar berfungsi, galeri geser horizontal + lightbox responsif tanpa meluber horizontal, dan tombol salin nomor rekening bekerja.
- [ ] **Uji link tamu & alur RSVP**:
  - Uji link pribadi `/i/{slug}?code={kode}`: pastikan muncul sapaan **"Kepada Yth. {nama}"**, `first_opened_at` dan `open_count` bertambah, tamu dapat mengirim & mengubah jawaban RSVP sebelum `rsvp_deadline`, serta status langsung berubah di **Daftar Tamu** & **Dashboard Event**.
  - Uji link tanpa kode (`/i/{slug}`): verifikasi perilaku sesuai toggle `allow_rsvp_without_code`, tamu umum tanpa kode ditandai **Tidak Terdaftar**, dan uji moderasi ucapan bila `wish_moderation` aktif.
  - Uji keamanan: kode acak salah tidak membocorkan nama maupun nomor WA tamu lain, dan percobaan kode salah/submit berulang tertahan oleh rate limit.
- [ ] **Uji ekspor Excel**: Unduh `Export RSVP (.xlsx)` dari Dashboard Event lalu buka di Microsoft Excel / LibreOffice Calc; pastikan terdapat 3 sheet (**Ringkasan**, **Daftar Tamu**, **Ucapan**), rumus `COUNTA`/`COUNTIF`/`SUMIF` di sheet Ringkasan terhitung hidup, AutoFilter + Freeze Panes (`A2`) + pewarnaan kondisional status aktif, serta nama/ucapan berawalan `=`/`+`/`-`/`@` ter-escape aman.
- [ ] **Uji ganti tema**: Ganti preset atau ubah 2–3 warna kustom pada **Editor Konten & Tema**, pastikan pemeriksaan kontras WCAG AA lolos, foto galeri & latar section tetap utuh, dan halaman undangan publik langsung berubah tampilan warna & font tanpa build ulang.
- [ ] **Uji sinkron Google Sheets (jika diaktifkan)**: Klik **Tes Koneksi** hingga muncul nama spreadsheet, isi satu RSVP baru lalu pastikan job queue menulis 1 baris baru di spreadsheet, ubah kembali jawaban RSVP tamu tersebut untuk memastikan baris yang sama diperbarui berdasarkan `guest_id`, serta uji tombol **Sinkron Ulang Semua**.
