# Futsalin

Aplikasi **pemesanan lapangan futsal**: REST API dengan Laravel 13 dan Sanctum, plus antarmuka web dengan React dan TypeScript. Fokusnya pada aturan bisnis yang biasanya salah di sistem booking: jadwal tidak boleh bentrok, pemesanan yang tidak dibayar harus melepas jadwal, dan pelanggan tidak boleh melihat atau mengubah data orang lain.

[![CI](https://github.com/Afirdo06/futsalin/actions/workflows/ci.yml/badge.svg)](https://github.com/Afirdo06/futsalin/actions/workflows/ci.yml)

## Tampilan
| Pilih lapangan dan jam | Booking saya | Laporan admin |
|---|---|---|
| ![Pilih jam](docs/screenshots/pilih-jam.jpg) | ![Booking saya](docs/screenshots/booking-saya.jpg) | ![Laporan admin](docs/screenshots/laporan-admin.jpg) |

Antarmuka mengikuti tema terang atau gelap perangkat. Jam yang sudah lewat atau terpakai tercoret, dan jam yang dipilih harus berurutan sesuai durasi. Tangkapan layar diambil dari aplikasi yang berjalan lokal dengan data seeder.

## Fitur
- Registrasi dan login dengan token (Laravel Sanctum). Peran: `customer` dan `admin`.
- Daftar lapangan, dan **ketersediaan slot per jam** untuk satu tanggal.
- Pemesanan 1-3 jam, harga dihitung otomatis, status `pending` → `paid` / `cancelled`.
- Pembayaran harus dilakukan dalam **15 menit**; setelah itu jadwal dilepas lagi (perintah terjadwal `bookings:expire`).
- Pembatalan oleh pelanggan paling lambat **2 jam** sebelum jam main; admin boleh kapan saja.
- Admin: kelola lapangan dan **laporan pendapatan** per lapangan pada rentang tanggal.

## Aturan dan keamanan yang diuji
| Aturan | Cara dijaga |
|---|---|
| Dua orang tidak bisa memesan jam yang sama | pengecekan irisan waktu di dalam transaksi dengan kunci baris lapangan (`lockForUpdate`) |
| Jam mulai harus di awal jam, di masa depan, dan di dalam jam buka | `BookingService::assertBookable` |
| Booking pending kedaluwarsa tidak menahan jadwal | scope `holdingSlot` hanya menghitung `paid` dan `pending` yang belum lewat batas |
| Pelanggan tidak bisa menaikkan diri menjadi admin | `role` tidak termasuk `Fillable`; register selalu membuat `customer` |
| Booking milik orang lain tidak bisa dilihat, dibayar, atau dibatalkan | dijawab `404`, bukan `403`, agar ID tidak bisa ditebak |
| Data pelanggan hanya terlihat oleh admin | `BookingResource` |
| Tebak kata sandi dibatasi | `throttle` 6 percobaan per menit; pesan error sama untuk email salah dan kata sandi salah |
| Lapangan berriwayat tidak terhapus | `409`; nonaktifkan lewat `is_active=false` |

## Struktur
```
app/Services/BookingService.php   seluruh aturan booking (bisa dites tanpa HTTP)
app/Http/Controllers/Api/         controller tipis: validasi, panggil service, bentuk respons
app/Http/Resources/               bentuk JSON
app/Models, app/Enums             model, status, peran
database/migrations, factories    skema dan pembuat data uji
tests/Feature                     tes aliran lengkap (autentikasi, booking, admin)
frontend/                         antarmuka React + TypeScript (Vite), tanpa pustaka tambahan selain React
```

## Menjalankan
Butuh PHP 8.3+, Composer, dan ekstensi `pdo_sqlite`.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite     # Windows: type nul > database\database.sqlite
php artisan migrate --seed
php artisan serve
```

Akun demo dari seeder (hanya untuk lokal): `admin@futsalin.test` dan `budi@futsalin.test`, kata sandi `password`. **Jangan jalankan seeder di server publik.**

Agar pembatalan otomatis berjalan, jadwalkan `php artisan schedule:run` setiap menit (cron).

### Antarmuka web
Butuh Node.js 20+. Jalankan API di terminal pertama (`php artisan serve`, port 8000), lalu:

```bash
cd frontend
npm install
npm run dev        # http://localhost:5173, permintaan /api diteruskan ke port 8000
```

Untuk build produksi: `npm run build` (hasilnya di `frontend/dist`, perlu diarahkan agar `/api` menuju server Laravel).

## Endpoint
Semua kecuali `register` dan `login` butuh header `Authorization: Bearer <token>`.

| Metode | Path | Keterangan |
|---|---|---|
| POST | `/api/register`, `/api/login` | mendapat token |
| POST | `/api/logout` | cabut token |
| GET | `/api/me` | profil |
| GET | `/api/courts` | daftar lapangan (pelanggan: hanya yang aktif) |
| GET | `/api/courts/{id}/availability?date=YYYY-MM-DD` | slot per jam |
| POST | `/api/bookings` | `{"court_id":1,"starts_at":"2026-12-03 19:00","hours":2}` |
| GET | `/api/bookings?status=` | milik sendiri (admin: semua), 15 per halaman |
| GET | `/api/bookings/{id}` | satu booking |
| POST | `/api/bookings/{id}/pay` | bayar (disimulasikan) |
| POST | `/api/bookings/{id}/cancel` | batalkan |
| POST/PUT/DELETE | `/api/admin/courts[/{id}]` | kelola lapangan (admin) |
| GET | `/api/admin/report?from=&to=` | pendapatan booking lunas (admin) |

Kode status: `401` belum login, `403` bukan admin, `404` tidak ditemukan, `409` bentrok atau status tidak mengizinkan, `422` data tidak valid, `429` terlalu banyak percobaan.

### Contoh
```bash
TOKEN=$(curl -s localhost:8000/api/login -H 'Accept: application/json' \
  -d email=budi@futsalin.test -d password=password | jq -r .token)

curl -s -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
  "localhost:8000/api/courts/1/availability?date=2026-12-03"

curl -s -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
  -d court_id=1 -d 'starts_at=2026-12-03 19:00' -d hours=2 localhost:8000/api/bookings
```

## Tes
```bash
php artisan test
```
Backend: 32 tes mencakup autentikasi, semua aturan jadwal (termasuk batas bentrok tepat di tepi jam), kedaluwarsa dan pembatalan, pembatasan akses antar pengguna, hak admin, dan laporan. Waktu dibekukan dengan `Carbon::setTestNow` agar hasilnya konsisten.

Frontend (Vitest, 12 tes: klien API, token, penanganan error, format rupiah dan tanggal):
```bash
cd frontend && npm test
```

## Batasan yang disengaja
- **Pembayaran disimulasikan.** Endpoint `pay` langsung mengubah status. Untuk produksi, bagian ini dipicu webhook penyedia pembayaran (misalnya Midtrans) dengan verifikasi tanda tangan.
- Tes antarmuka baru mencakup klien API dan fungsi format (Vitest). Komponen React belum dites otomatis; diuji lewat build bertipe (TypeScript) dan dijalankan manual.
- Belum ada demo yang tayang di internet; semuanya berjalan lokal.
- Zona waktu aplikasi `Asia/Jakarta`.

## Lisensi
MIT.
