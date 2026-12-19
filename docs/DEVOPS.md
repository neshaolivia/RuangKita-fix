# Dokumentasi DevOps — RuangKita (K10)

## Alur pipeline
```mermaid
flowchart LR
  Dev[Developer: branch → PR → merge ke main] --> GH[GitHub]
  GH -- webhook via Ngrok --> J[Jenkins]
  J --> C1[Checkout] --> C2[Test<br/>docker build --target test] --> C3[Build Image] --> C4[Push Image] --> DH[(Docker Hub)]
  C4 --> C5[Deploy<br/>catat tag lama + compose up] --> C6[Smoke Test<br/>/health = 200?]
  C6 -- gagal --> RB[Rollback ke tag sebelumnya]
  DH -. docker compose pull .-> C5
```

## Arsitektur container
```
Browser ──(port 8000→80)──> [app: Laravel + Apache] ──(network backend, internal)──> [db: MySQL 8.0]
                                                                                        └─ volume db_data
```
- `db` tidak punya `ports`; network `backend` bertipe `internal: true`.
- Data MySQL ada di volume `db_data`, tetap ada walau container dihapus.
- Image `app` berasal dari Docker Hub (`<user>/ruangkita:<tag>`), hasil pipeline Jenkins.

## Halaman web
| URL | Fungsi |
|---|---|
| `/` | daftar ruang, filter nama/kapasitas/tanggal, jumlah jam tersedia |
| `/ruang/{id}` | detail ruang, jam kosong (klik untuk memilih), form booking dengan ringkasan harga |
| `/kalender` | kalender pemakaian semua ruang per tanggal |
| `/pesanan`, `/pesanan/{id}` | daftar pesanan, detail, dan pembatalan (menampilkan denda lebih dulu) |
| `/kelola/ruang` | tambah, ubah, dan hapus ruang |

## Endpoint
| Method | URL | Fungsi |
|---|---|---|
| GET | `/health` | status aplikasi + koneksi database (200 / 500) |
| GET/POST/PUT/DELETE | `/api/ruangs`, `/api/ruangs/{id}` | CRUD ruang |
| GET | `/api/ruangs/{id}/ketersediaan?tanggal=YYYY-MM-DD` | cek ketersediaan per tanggal (slot per jam) |
| GET | `/api/kalender?tanggal=YYYY-MM-DD` | kalender pemakaian semua ruang |
| POST | `/api/bookings` | buat booking |
| POST | `/api/bookings/{id}/cancel` | batalkan booking |

## Menjalankan di lokal
```powershell
copy .env.example .env     # isi APP_KEY, DOCKERHUB_USER, password
docker build --target test -t USERNAME/ruangkita:test .
docker build -t USERNAME/ruangkita:latest .
docker compose up -d
docker compose ps
```
Buka http://localhost:8000/health dan http://localhost:8000/api/ruangs.

Membuat `APP_KEY` (tanpa openssl):
`docker run --rm php:8.3-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`

## Setup Jenkins
1. **Credentials**: `dockerhub-credentials` (Username with password: username Docker Hub + Access Token) dan `ruangkita-env` (Secret file berisi isi `.env` produksi).
2. **Job**: Pipeline → *Pipeline script from SCM* → Git → URL repo → branch `*/main` → Script Path `Jenkinsfile`.
3. **Webhook GitHub**: Payload URL `https://<ngrok>/github-webhook/`, Content type `application/json`, event *push*.
4. Ganti `DOCKERHUB_USER` di `Jenkinsfile` dengan username Docker Hub (huruf kecil).
5. Build pertama setelah ada blok `parameters` hanya mendaftarkan parameter.

## Tantangan K10 — rollback otomatis
Sebelum Deploy, pipeline mencatat tag image yang berjalan (`.previous_tag`). Jika Smoke Test gagal, blok `post { failure }` men-deploy ulang tag tersebut.

Demo: pastikan ada build hijau → *Build with Parameters* → centang `SIMULASI_GAGAL` → Build. Smoke Test merah (`/health` = 500), log menampilkan `ROLLBACK`, lalu `/health` kembali 200. Buktikan dengan:
`docker inspect --format '{{.Config.Image}}' ruangkita_app`

## Uji gagal–pulih
1. Di branch baru, ubah `0.5` pada `BookingController::cancel` menjadi `0.05`.
2. PR → merge: pipeline merah di stage **Test** (`test_denda_50_persen_jika_batal_mepet` gagal), aplikasi lama tetap berjalan.
3. Kembalikan ke `0.5` lewat PR → pipeline hijau.
