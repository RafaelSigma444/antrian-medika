<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# Sistem Antrian Online — PT Medika Digital Nusantara

Aplikasi manajemen antrian berbasis web dengan pembaruan layar publik secara *realtime* (tanpa *reload* halaman), notifikasi panggilan suara otomatis (*Text-to-Speech*), serta panel kendali petugas loket. Dibangun menggunakan **Laravel**, **PHP 8**, **MySQL**, dan **Tailwind CSS**.

---

## Fitur Utama

### 1. Layar Publik & Pengunjung (`/`)
- **Pembaruan Realtime Otomatis:** Menggunakan *Asynchronous Fetch Polling* ke endpoint JSON `/api/antrian` setiap 2 detik untuk menyinkronkan nomor antrian aktif dan daftar tunggu tanpa me-refresh halaman.
- **Panggilan Suara Otomatis (Web Audio API & SpeechSynthesis):** Dilengkapi tombol aktivasi suara yang membunyikan nada bel klinik dua ketukan dan membacakan nomor antrian dalam Bahasa Indonesia setiap kali admin memanggil atau mengulang nomor antrian.
- **Ambil Nomor Mandiri:** Pengunjung dapat mengambil nomor antrian baru secara langsung dengan penomoran otomatis berurutan (`A001`, `A002`, dst.).
- **Antarmuka Responsif:** Tampilan bersih dan adaptif untuk layar monitor ruang tunggu (*desktop/TV*) maupun perangkat seluler.

### 2. Admin Panel (`/admin/dashboard`)
- **Autentikasi Petugas:** Sistem login dan logout aman berbasis Laravel Session Authentication dengan proteksi *middleware* `auth` dan regenerasi token sesi.
- **Navigasi Antrian (`Next`, `Prev`, `Panggil Ulang`):**
  - **Next:** Menyelesaikan antrian yang sedang dilayani (`completed`) dan memanggil antrian berikutnya (`serving`).
  - **Prev:** Mengembalikan antrian aktif ke daftar tunggu (`waiting`) dan menarik kembali antrian terakhir yang telah selesai apabila terjadi kesalahan panggil.
  - **Ulangi (Recall):** Memicu pembaruan stempel waktu `called_at` sehingga layar publik kembali membunyikan panggilan suara untuk nomor yang sama.
- **Pencegahan Bentrok Data (*Concurrency Safe*):** Menggunakan `DB::transaction()` dan `lockForUpdate()` untuk mencegah duplikasi atau lompatan nomor antrian saat terjadi permintaan bersamaan.
- **Monitoring & Walk-in Input:** Menampilkan ringkasan statistik antrian, riwayat petugas yang melayani, penambahan antrian manual, serta fitur reset antrian.

---

## Desain Database & Alasan Struktur

### Diagram Relasi (ERD)

```text
+-----------------------+          +-----------------------------------+
|         users         |          |              queues               |
+-----------------------+          +-----------------------------------+
| PK id                 | 1      N | PK id                             |
|    name               |----------|    queue_number (UNIQUE)           |
|    email (UNIQUE)     |          |    patient_name (NULLABLE)        |
|    password           |          |    status (waiting/serving/done)  |
|    remember_token     |          | FK served_by -> users.id          |
|    created_at         |          |    called_at (NULLABLE)           |
|    updated_at         |          |    created_at                     |
+-----------------------+          |    updated_at                     |
                                   +-----------------------------------+
```

### Struktur Tabel

1. **Tabel `users` (Data Admin / Petugas Loket)**
   - `id` (`BIGINT UNSIGNED`, Primary Key) — Identitas unik admin.
   - `name` (`VARCHAR(255)`) — Nama petugas loket yang ditampilkan pada riwayat pelayanan.
   - `email` (`VARCHAR(255)`, Unique) — Kredensial unik untuk autentikasi login.
   - `password` (`VARCHAR(255)`) — Kata sandi terenkripsi menggunakan algoritma *Bcrypt*.
   - `remember_token`, `created_at`, `updated_at` — Manajemen sesi dan audit waktu akun.

2. **Tabel `queues` (Data Antrian)**
   - `id` (`BIGINT UNSIGNED`, Primary Key) — Kunci pengurutan kronologis (*FIFO*) untuk navigasi `Next` dan `Prev`.
   - `queue_number` (`VARCHAR(10)`, Unique) — Kode nomor antrian yang ditampilkan kepada pengunjung (contoh: `A001`).
   - `patient_name` (`VARCHAR(255)`, Nullable) — Nama pengunjung/pasien.
   - `status` (`ENUM('waiting', 'serving', 'completed')`, Default: `'waiting'`) — Penanda posisi siklus hidup setiap nomor antrian.
   - `served_by` (`BIGINT UNSIGNED`, Foreign Key -> `users.id`, Nullable) — Mencatat petugas loket yang memanggil antrian.
   - `called_at` (`TIMESTAMP`, Nullable) — Waktu pemanggilan terakhir, digunakan oleh frontend *realtime* untuk mendeteksi panggilan baru maupun panggilan ulang.
   - `created_at`, `updated_at` (`TIMESTAMP`) — Waktu pencatatan dan pembaruan status antrian.

### Alasan Pemilihan Struktur
- **Relasi One-to-Many (`users` 1 — N `queues`):** Satu admin dapat melayani banyak nomor antrian, sedangkan setiap antrian yang dipanggil tercatat dilayani oleh satu admin melalui kolom `served_by`. Foreign key menggunakan `nullOnDelete()` agar catatan historis antrian tetap terjaga meskipun akun admin dihapus.
- **Pemisahan Kolom `id` dan `queue_number`:** Kolom integer `id` menjamin operasi pengurutan (`ORDER BY id`) berjalan cepat dan presisi saat navigasi `Next` maupun `Prev`, sementara `queue_number` menyimpan format label visual (`A001`) dengan batasan `UNIQUE` guna mencegah duplikasi nomor.
- **Tiga Status Antrian (`waiting`, `serving`, `completed`):** Memisahkan status secara eksplisit memudahkan perpindahan maju (`Next`) maupun mundur (`Prev`) secara konsisten tanpa kehilangan riwayat antrian yang sudah selesai.

---

## Panduan Instalasi Lokal

1. **Clone repository ini:**
   ```bash
   git clone (https://github.com/RafaelSigma444/antrian-medika.git)
   cd antrian-medika
   ```

2. **Instal dependensi PHP:**
   ```bash
   composer install
   ```

3. **Salin file konfigurasi `.env` dan buat application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi database MySQL pada file `.env`:**
   Buat database baru bernama `db_antrian_medika`, lalu sesuaikan pengaturan berikut:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_antrian_medika
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Jalankan migrasi dan seeder data awal:**
   ```bash
   php artisan migrate --seed
   ```

6. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```
   Akses layar publik di `http://127.0.0.1:8000` dan login admin di `http://127.0.0.1:8000/login`.

---

## Akun Demo Admin

| Field | Kredensial |
| :--- | :--- |
| **URL Login** | `/login` |
| **Email** | `admin@medika.com` |
| **Password** | `password` |

---

## Menjalankan Pengujian Otomatis

```bash
php artisan test
```