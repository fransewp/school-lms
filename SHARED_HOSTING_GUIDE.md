# Panduan Deploy Shared Hosting / Hosting Gratis (PHP 8.2+)

Platform ini telah disiapkan agar ringan dan dapat berjalan di **shared hosting / hosting gratis standar (cPanel / DirectAdmin / hPanel)** tanpa perlu Node.js, Redis, atau Supervisor di server.

## 1. Persyaratan Server
- **PHP**: `8.2` atau lebih tinggi (ekstensi standar: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`).
- **Database**: MySQL 5.7+ / MariaDB 10.3+ (atau SQLite untuk pengujian lokal).

## 2. Pengaturan `.env` untuk Shared Hosting
```env
APP_NAME="Portal Sekolah"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domainanda.com
APP_LOCALE=id
TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_db_hosting
DB_USERNAME=user_db_hosting
DB_PASSWORD=password_db_hosting

CACHE_DRIVER=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
```

## 3. Langkah Deploy di Shared Hosting
1. Jalankan di komputer lokal sebelum upload:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
2. Upload seluruh folder proyek ke luar `public_html` (mis. `~/school_app`), lalu pindahkan isi folder `public/` ke `public_html/` dan sesuaikan path `autoload.php` & `bootstrap/app.php` di `public_html/index.php`.
3. Import database atau jalankan migrasi & dummy seeder:
   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --class=PilotKediriSeeder --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. **Multi-School di Hosting Gratis**:
   - Jika hosting mendukung subdomain/addon domain, arahkan domain sekolah (mis. `smaharapan.domainanda.com`) ke `public_html` yang sama lalu daftarkan di tabel `school_domains`.
   - Jika hosting gratis tidak mendukung wildcard subdomain, gunakan parameter `?school=sma-harapan-kediri` atau `?school=smk-nusantara-kediri` (otomatis tersimpan di session).
5. **Private Storage**: File lampiran materi tersimpan privat di `storage/app/schools/{school_id}/materials/` dan hanya bisa diunduh lewat controller terotorisasi — tidak perlu `storage:link` untuk file privat.

## 4. Akun Demo (`PilotKediriSeeder`)
Semua akun demo menggunakan password: **`password123`**

| Peran | Sekolah | Email | NIS / NIP |
|---|---|---|---|
| Siswa | SMA Harapan Kediri | `siswa@smaharapan.co.id` | `NIS-2026-001` |
| Guru (1 Guru, Multi-Kelas/Mapel) | SMA Harapan Kediri | `guru@smaharapan.co.id` | `NIP-19870512001` |
| Admin Sekolah | SMA Harapan Kediri | `admin@smaharapan.co.id` | `ADM-001` |
