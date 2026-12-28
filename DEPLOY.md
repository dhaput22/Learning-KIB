# Deploy KIB English

KIB English adalah aplikasi Laravel biasa: butuh **PHP 8.4.1 atau lebih baru** (8.3 tidak bisa, karena paket di `composer.lock` butuh 8.4.1+), **MySQL 8 / MariaDB 10.6+**,
penyimpanan file permanen (untuk gambar, audio, PDF yang diunggah guru), dan **HTTPS** (wajib untuk PWA).

> **Jangan deploy ke Vercel/Netlify.** Platform serverless itu tidak punya PHP saat build, tidak menyimpan
> file upload, dan tidak bisa menjalankan queue worker. Kalau repository sudah terhubung ke Vercel,
> putuskan koneksinya di Vercel → Project → Settings → Git (atau hapus project-nya) supaya setiap push tidak
> memunculkan build gagal.

Pilihan hosting yang cocok: **VPS** (Ubuntu + Nginx), **Laravel Cloud**, **Railway**, **Laravel Forge**, atau
**hosting cPanel** yang menyediakan PHP 8.4, MySQL, dan akses SSH.

---

## 1. Kebutuhan server

- PHP 8.4 dengan extension: `bcmath ctype curl dom fileinfo gd intl mbstring openssl pdo_mysql tokenizer xml zip`
  (`gd` dipakai untuk mengubah gambar ke WebP, `intl` dan `zip` untuk Filament). Aktifkan **OPcache**.
- Composer 2, Git.
- Node.js 20+ dan npm **hanya untuk build** aset. Kalau server tidak punya Node, lihat bagian 6.
- Batas upload PHP (`php.ini`): `upload_max_filesize = 25M`, `post_max_size = 30M`, `memory_limit = 256M`.
- **Document root / web root harus mengarah ke folder `public/`**, bukan ke folder project. Kalau tidak,
  file `.env` (berisi password database) bisa diunduh orang.

## 2. Deploy pertama (VPS / SSH)

```bash
git clone https://github.com/<akun>/<repo>.git kib-english
cd kib-english

cp .env.production.example .env
nano .env                         # isi APP_URL (https://...), DB_*, MAIL_*

composer install --no-dev --optimize-autoloader
php artisan key:generate --force  # buat APP_KEY sekali saja, jangan diganti lagi

npm ci && npm run build && rm -rf node_modules

php artisan migrate --force
php artisan db:seed --force       # di produksi hanya membuat 3 level (tanpa akun contoh)
php artisan db:seed --class=StarterVocabularySeeder --force   # opsional: 150 kosakata awal (Beginner–Intermediate)
php artisan storage:link
php artisan kib:create-admin      # buat akun admin pertama; password tidak tampil saat diketik

php artisan optimize
php artisan filament:optimize
```

Izin folder (user web server biasanya `www-data`):

```bash
sudo chown -R $USER:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

Setelah itu login di `https://<domain>/login` dengan akun admin tadi, lalu buat akun guru di menu **Guru & Admin**.

## 3. Update berikutnya

```bash
bash deploy.sh
```

Skrip ini: mode maintenance → `git pull` → `composer install --no-dev` → build aset → migrasi → cache ulang →
restart queue. Skrip berhenti kalau `.env` belum ada atau `APP_DEBUG=true`.

## 4. Proses yang harus selalu jalan

**Queue worker** (Supervisor), `/etc/supervisor/conf.d/kib-worker.conf`:

```ini
[program:kib-worker]
command=php /var/www/kib-english/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
stdout_logfile=/var/www/kib-english/storage/logs/worker.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

**Scheduler** (cron `crontab -e -u www-data`). Saat ini belum ada tugas terjadwal, tapi pasang sekarang supaya
tugas yang ditambahkan nanti langsung jalan:

```cron
* * * * * cd /var/www/kib-english && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Contoh Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name <domain>;
    root /var/www/kib-english/public;
    index index.php;

    client_max_body_size 30M;    # sedikit di atas batas upload 20 MB

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

Sertifikat HTTPS gratis: `sudo certbot --nginx -d <domain>`.

## 6. Hosting cPanel tanpa Node.js / tanpa SSH

1. Di laptop: `npm run build`. Hasilnya folder `public/build/`.
2. Unggah project (tanpa `node_modules/`, tanpa `.env` laptop) lalu unggah juga `public/build/`.
3. Arahkan domain ke folder `public/` (cPanel → Domains → Document Root).
4. Buat database MySQL di cPanel, isi `.env` dari `.env.production.example`.
5. Kalau ada Terminal cPanel, jalankan perintah di bagian 2 (lewati `npm`). Tanpa terminal sama sekali,
   hosting itu kurang cocok untuk Laravel. Pilih paket yang menyediakan SSH.
6. Queue: tambahkan cron `* * * * * cd ~/kib-english && php artisan queue:work --stop-when-empty` dan
   cron scheduler di bagian 4.

## 7. Checklist keamanan sebelum dibuka ke siswa

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` memakai `https://`.
- [ ] `SESSION_SECURE_COOKIE=true` (sudah di template).
- [ ] Web root ke `public/`; `https://<domain>/.env` harus 404.
- [ ] Tidak ada akun `@kib.test` (seeder produksi tidak membuatnya; jangan impor database dari laptop).
- [ ] Password database & email hanya ada di `.env` server, tidak di GitHub.
- [ ] Backup rutin: database (`mysqldump`) **dan** folder `storage/app` (berisi PDF, gambar, audio).
- [ ] Kalau di balik Cloudflare/load balancer: isi `TRUSTED_PROXIES` di `.env` dengan alamat IP proxy-nya.
- [ ] Pertimbangkan menutup pendaftaran mandiri (`/register`) kalau akun siswa selalu dibuat guru.
