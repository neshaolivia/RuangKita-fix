# Deploy RuangKita ke Azure App Service (Tugas Besar 2, jalur PaaS)

Aplikasi ini sengaja ringan: Blade + CSS bawaan, **tanpa Node/Vite**, sesi di cookie, dan dependency
Composer produksi saja. Kalau Laravel tidak terbuka di `*.azurewebsites.net`, penyebabnya hampir
selalu salah satu dari lima hal di bagian "Gejala dan solusi" di bawah, bukan ukuran file.

## 1. Resource (nama sesuai ketentuan tugas)
| Resource | Nama | Catatan |
|---|---|---|
| Resource group | `rg-k10-ruangkita` | tag `kelompok=K10`, `matakuliah=komputasi-awan` |
| App Service Plan | `asp-k10-ruangkita` | Linux, **F1** |
| Web App production | `web-k10-ruangkita` | Publish: **Code**, Runtime stack **PHP 8.3** (atau 8.2) |
| Web App staging (tantangan K10) | `web-k10-ruangkita-staging` | plan yang sama |
| MySQL Flexible Server | `db-k10-ruangkita` | Burstable B1MS; database `ruangkita` dan `ruangkita_staging` |

## 2. Environment variables (Web App → Settings → Environment variables)
| Nama | Nilai |
|---|---|
| `APP_NAME` | `RuangKita` |
| `APP_ENV` | `production` |
| `APP_KEY` | `base64:...` (buat: `docker run --rm php:8.3-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`) |
| `APP_DEBUG` | `false` (sementara `true` hanya saat mencari error) |
| `APP_URL` | `https://web-k10-ruangkita.azurewebsites.net` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `db-k10-ruangkita.mysql.database.azure.com` |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `ruangkita` (staging: `ruangkita_staging`) |
| `DB_USERNAME` / `DB_PASSWORD` | user dan password server (rahasia, jangan di-screenshot) |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` (Flexible Server mewajibkan TLS) |
| `SESSION_DRIVER` | `cookie` (tidak perlu menulis file) |
| `CACHE_STORE` | `array` |
| `LOG_CHANNEL` | `stderr` (log tampil di Log stream) |
| `VIEW_COMPILED_PATH` | `/tmp/views` (folder yang pasti bisa ditulis) |
| `QUEUE_CONNECTION` | `sync` |
| `SCM_DO_BUILD_DURING_DEPLOYMENT` | `false` (build dilakukan GitHub Actions, bukan server F1) |

## 3. Startup Command (Settings → Configuration → Stack settings)
```
cp /home/site/wwwroot/deploy/nginx-default.conf /etc/nginx/sites-available/default && service nginx reload
```
File `deploy/nginx-default.conf` mengarahkan root Nginx ke `public/` milik Laravel (bawaan App Service
melayani `wwwroot`, sehingga muncul 404/403). Bandingkan dengan konfigurasi bawaan di Modul 3 bila
perlu; yang berubah hanya `root` dan `try_files`.

## 4. CI/CD (Deployment Center → GitHub Actions)
Hubungkan ke repo, branch `main` (staging: `develop`). Pada workflow yang dibuat Azure, pastikan langkah build:
```
composer install --no-dev --optimize-autoloader --no-interaction
```
dan folder `vendor/` ikut ter-zip dan ter-deploy. Jangan sertakan `node_modules` dan `.git`.

## 5. Migrasi dan seeder ke database terkelola
Firewall Flexible Server → Networking: centang **Allow public access from any Azure service** (tambahkan
IP sendiri hanya sementara bila migrasi dari laptop). Lalu buka **Development Tools → SSH** pada Web App:
```
cd /home/site/wwwroot
php artisan migrate --force
php artisan db:seed --force
```
Seeder aman dijalankan berulang. Uji: `https://<nama-app>.azurewebsites.net/health` harus `200`.

## 6. Tantangan K10: staging lalu production
1. Branch `develop` → `web-k10-ruangkita-staging`, branch `main` → `web-k10-ruangkita` (Deployment Center masing-masing).
2. Buat satu perubahan yang terlihat (misalnya teks footer) di `develop`, push, dan tunjukkan muncul di staging dulu.
3. Merge `develop` ke `main` lewat Pull Request, lalu tunjukkan perubahan yang sama muncul di production.

## Gejala dan solusi
| Gejala | Penyebab umum | Solusi |
|---|---|---|
| 404 / 403 / halaman default PHP | Nginx melayani `wwwroot`, bukan `public` | Pasang Startup Command di bagian 3, lalu Restart |
| 500 / halaman kosong | `APP_KEY` kosong, `vendor/` tidak ikut ter-deploy, atau folder tidak bisa ditulis | Isi `APP_KEY`, cek langkah build, pakai `VIEW_COMPILED_PATH`, `SESSION_DRIVER=cookie`, `LOG_CHANNEL=stderr` |
| "Application Error" / lama lalu 502/504 | Build `composer install` di server F1 kehabisan waktu/memori | `SCM_DO_BUILD_DURING_DEPLOYMENT=false`, build di GitHub Actions, tunggu 1-2 menit setelah restart |
| `SQLSTATE[HY000] [2002]` | Firewall Flexible Server menolak | Aktifkan akses dari layanan Azure |
| Error SSL/TLS saat konek | Server mewajibkan koneksi terenkripsi | Isi `MYSQL_ATTR_SSL_CA` seperti di bagian 2 |
| Form "Page Expired" (419) | Sesi/cookie gagal | Pastikan `APP_URL` memakai `https://`, `SESSION_DRIVER=cookie`, `APP_KEY` terisi |
| 403 setelah dipakai lama | Kuota CPU F1 (60 menit/hari) habis | Tunggu reset harian, hindari uji beban ke F1 |

Lihat error sebenarnya di **Monitoring → Log stream** (atau set `APP_DEBUG=true` sebentar saja).
