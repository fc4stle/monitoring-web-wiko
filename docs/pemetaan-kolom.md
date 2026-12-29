# WIKO V2 · Pemetaan kolom

29 Desember 2026 · Usulan skema MySQL untuk wiko_v2 · Branch ziya

Dasar analisis adalah data-lokasi.json, api-handler.php, device_status_last.json, device-log.php dan database.sql. Pemetaan sumber selesai. Tim masih perlu memvalidasi rancangan terhadap migration Laravel. Contoh tidak memuat kredensial atau identitas asli.

## 1. Identitas dan relasi

Gunakan id BIGINT UNSIGNED sebagai primary key internal. devices.location_id mengacu ke locations.id. Tabel status dan riwayat menggunakan device_id yang mengacu ke devices.id. Cocokkan sumber dengan kode perangkat sebagai teks, termasuk kode yang seluruhnya angka.

Ada 17 kode unik dan 15 pasangan koordinat. Tiga entri berbagi koordinat dan kode pelanggan. Verifikasi alamat dan PIC sebelum menyatukan lokasi. Jika berbeda, pertahankan entri terpisah hingga terkonfirmasi. Jangan beri batasan unik pada koordinat atau kode pelanggan.

## 2. data-lokasi.json

| Field asli | Tujuan | Tipe usulan | Kosong dari 17 | Aturan impor |
|---|---|---|---:|---|
| id | devices.device_code | VARCHAR(100) | 0 | Unik, pertahankan akhiran |
| Nama Site | devices.site_name | VARCHAR(255) | 0 | Pertahankan per perangkat |
| Alamat | locations.address | TEXT | 0 | Cek sebelum menggabungkan |
| Nama PIC | locations.pic_name | VARCHAR(150) | 1 | NULL jika kosong |
| No Telp | locations.pic_phone | VARCHAR(25) | 0 | Ambil nomor dari tautan WhatsApp setelah validasi |
| WIRElESS/OPTIK | devices.connection_type | VARCHAR(30) | 0 | Simpan Single atau Multi, konfirmasi artinya |
| SN ONT | devices.ont_serial_number | VARCHAR(100) | 5 | NULL jika kosong |
| ID PELANGGAN | devices.customer_code | VARCHAR(100) | 2 | NULL jika kosong, boleh berulang |
| IP LINK ONT | devices.ont_ip | VARCHAR(45) | 4 | NULL jika kosong |
| IP ROUTER (MIKROTIK) | devices.router_address | VARCHAR(100) | 8 | Pertahankan port, NULL jika kosong |
| NOdeMCU | devices.nodemcu_url | TEXT | 0 | URL admin, batasi akses |
| latitude | locations.latitude | DECIMAL(10,7) | 0 | Rentang −90 hingga 90 |
| longitude | locations.longitude | DECIMAL(10,7) | 0 | Rentang −180 hingga 180 |
| Maps | locations.maps_url | TEXT | 0 | Tautan peta |

Koordinat dibulatkan ke tujuh desimal dalam usulan ini. Jumlah kosong menggambarkan sampel, bukan aturan wajib untuk input baru.

## 3. Konfigurasi PHP dan respons dashboard

| Konfigurasi $locations | Tujuan | Catatan |
|---|---|---|
| id | devices.device_code | Cocokkan dengan id JSON |
| name | devices.legacy_name VARCHAR(255) | Kunci lama untuk impor status dan log |
| alias | devices.alias VARCHAR(255) NULL | Bisa berbeda dari name |
| api_url | devices.api_url TEXT | Endpoint backend, terpisah dari URL admin |
| api_token | devices.api_secret_ref VARCHAR(255) | Simpan referensi ke penyimpanan rahasia. Jangan salin token lama ke repo atau respons |

device_statuses memiliki satu baris per perangkat dengan UNIQUE(device_id). Simpan nilai terbaru. Tambahkan checked_at DATETIME untuk waktu pemeriksaan dan last_seen_at DATETIME NULL untuk respons valid terakhir.

| Respons $results | Tujuan | Aturan |
|---|---|---|
| id | devices.device_code | Cari id internal untuk device_statuses.device_id |
| name | devices.legacy_name | Gunakan untuk kompatibilitas |
| total_sales | device_statuses.total_sales DECIMAL(18,2) NULL | Indeks 1 |
| current_sales | device_statuses.current_sales DECIMAL(18,2) NULL | Indeks 2 |
| customer_served | device_statuses.customer_served BIGINT UNSIGNED NULL | Indeks 3 |
| detail_url | devices.detail_url TEXT NULL | Semua konfigurasi yang dikirim tidak mengisi field ini |
| status | device_statuses.status VARCHAR(10) | Simpan ONLINE atau OFFLINE. Bentuk teks Hidup atau Mati di tampilan |
| last_status_change | device_statuses.status_changed_at DATETIME NULL | Hitung setelah membandingkan status. Respons lama dapat tertinggal satu perubahan |

Handler membaca array JSON atau teks dengan pemisah pipa. Indeks 0 diabaikan. Tipe angka, satuan penjualan dan periode current_sales perlu dikonfirmasi dari sampel respons yang disamarkan. Jangan menjumlahkan hasil polling sebelum mengetahui apakah nilainya kumulatif.

Versi lama menganggap perangkat online jika minimal satu metrik tidak null. Nol valid. String kosong bisa keliru dianggap online. Validasi format dan bedakan kegagalan pembacaan dari nilai nol. Tetapkan zona waktu sebelum membaca jam.

## 4. Status terakhir dan riwayat

Snapshot historis berisi 17 perangkat, 13 ONLINE dan 4 OFFLINE. Waktu pada file berasal dari Agustus–September 2025.

| Sumber | Tujuan | Aturan |
|---|---|---|
| Kunci nama pada device_status_last.json | device_statuses.device_id | Cari melalui legacy_name, tinjau nama ambigu atau tidak dikenal |
| status | device_statuses.status | ONLINE atau OFFLINE |
| timestamp | device_statuses.status_changed_at | Waktu inisialisasi atau perubahan status, bukan last_seen_at |
| logs[].device | device_status_logs.device_id | Resolusi nama lama ke id internal |
| logs[].timestamp | device_status_logs.changed_at DATETIME | Waktu catatan dalam Asia/Jakarta |
| logs[].status | device_status_logs.status VARCHAR(10) | Catat kondisi awal dan setiap perubahan |

Jika status tetap, pertahankan status_changed_at. Perbarui last_seen_at hanya setelah respons valid. Jangan mengisi waktu aktif terakhir dari waktu mulai offline.

## 5. Respons tambahan device-log.php

| Field | Perlakuan |
|---|---|
| logs | Daftar dari device_status_logs, terbaru dahulu |
| total, total_pages, page, per_page | Metadata paginasi yang dihitung saat permintaan |
| server_time, timestamp pada GET waktu | Jam server dan Unix timestamp, tidak disimpan sebagai status |
| success, message pada POST | Hasil operasi, tidak masuk tabel perangkat |
| backup_created, cleared_at pada POST | Metadata cadangan dan waktu pengosongan, opsional untuk audit |

Jangan menjalankan POST untuk melihat log karena operasi tersebut mengosongkan file log.

## 6. Akun lama dan Laravel Breeze

Berkas database.sql hanya mendefinisikan tabel users. Tidak ada definisi tabel lokasi, perangkat, status atau log di berkas ini. Keempat tabel tersebut adalah usulan baru.

| Kolom lama | Definisi lama | Tujuan V2 | Aturan |
|---|---|---|---|
| users.id | INT AUTO_INCREMENT PRIMARY KEY | users.id | Biarkan database V2 membuat ID akun baru |
| users.username | VARCHAR(50) NOT NULL UNIQUE | users.username jika login memakai username | Jika login memakai email, gunakan email yang dikonfirmasi tim. Nama lama bisa menjadi users.name untuk tampilan |
| users.password | VARCHAR(255) NOT NULL | users.password | Buat kredensial baru melalui mekanisme autentikasi Laravel. Jangan impor baris akun contoh |

SQL lama tidak menyediakan email atau kolom hak akses. Verifikasi hak admin secara terpisah jika aplikasi membedakan peran. Pembuatan akun dan pengujian login ditangani oleh penanggung jawab Breeze.

## 7. Pemeriksaan sebelum migration

- Cocokkan usulan kolom dengan migration tim dan konfirmasi metode login.
- Uji bahwa 17 kode tetap unik, nilai kosong menjadi NULL dan alias yang berbeda tetap tersimpan.
- Uji kondisi awal, status tetap, perubahan status, angka nol dan respons tidak valid.
- Gunakan data sintetis untuk contoh dan pengujian. Jangan menyertakan log asli atau kredensial.

Contoh konfigurasi tersensor untuk dokumentasi

```json
{"id":"DEMO-01","name":"Site A","alias":"Lokasi A","api_url":"[DISENSOR]","api_token":"[DISENSOR]"}
```

Contoh status sintetis

```json
{"Site A":{"status":"ONLINE","timestamp":"2025-01-01 09:00:00"}}
```
