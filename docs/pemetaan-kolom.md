# WIKO V2 — Pemetaan kolom

29 Desember 2026 · MySQL `wiko_v2` · Rancangan untuk ditinjau tim

**Acuan web live per 29 Desember 2026 — 13 perangkat aktif.** Dashboard menghitung jumlah perangkat aktif dari data terbaru agar angka yang tampil mengikuti kondisi perangkat.

## 1. Cakupan dan relasi

| Tabel monitoring | Fungsi | Relasi |
|---|---|---|
| `locations` | Alamat, koordinat dan kontak | Satu lokasi dapat memiliki beberapa perangkat |
| `devices` | Identitas dan konfigurasi perangkat | `location_id` mengacu ke `locations.id` |
| `device_statuses` | Kondisi dan metrik terbaru | Maksimal satu baris per perangkat, UNIQUE(device_id) |
| `device_status_logs` | Kondisi awal dan perubahan status | Banyak kejadian per perangkat |
| `device_snapshots` | Sampel penjualan setiap 5 menit (usulan) | Banyak sampel per perangkat |

Gunakan `locations` sebagai satu-satunya tabel lokasi. Kolom `site_name` mempertahankan label perangkat dari data lama. Tabel `users` untuk login terpisah dari lima tabel monitoring.

### Aturan migrasi yang diusulkan

- Buat `locations` terlebih dahulu, lalu `devices`, kemudian ketiga tabel yang mengacu ke perangkat.
- Gunakan `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY` pada setiap tabel. Kolom wajib diisi kecuali jika ditandai boleh NULL atau memiliki aturan “NULL jika kosong”.
- Isi `devices.location_id BIGINT UNSIGNED NOT NULL` dengan ID lokasi yang telah dicocokkan. Tetapkan foreign key ke `locations.id`. Tetapkan `UNIQUE(device_code)` pada `devices` dan pertahankan kode sebagai teks.
- Gunakan `device_id BIGINT UNSIGNED NOT NULL` sebagai foreign key ke `devices.id` pada `device_statuses`, `device_status_logs` dan `device_snapshots`.
- Simpan semua waktu monitoring dalam UTC. Konversi waktu log lama dari WIB ke UTC saat impor. Tampilkan kembali dalam WIB di dashboard.

## 2. Pemetaan data-lokasi.json

Cocokkan kode perangkat dari berkas lama dengan daftar 13 perangkat aktif di web live sebelum impor. Tandai entri yang belum cocok untuk ditinjau. Periksa alamat dan PIC sebelum menggabungkan lokasi yang memiliki koordinat sama.

| Field asli | Tujuan | Tipe usulan | Aturan impor |
|---|---|---|---|
| id | devices.device_code | VARCHAR(100) | Unik, pertahankan akhiran |
| Nama Site | devices.site_name | VARCHAR(255) | Pertahankan per perangkat |
| Alamat | locations.address | TEXT | Cek sebelum menggabungkan |
| Nama PIC | locations.pic_name | VARCHAR(150) | NULL jika kosong |
| No Telp | locations.pic_phone | VARCHAR(25) | Ambil nomor dari tautan WhatsApp setelah validasi |
| WIRElESS/OPTIK | devices.connection_type | VARCHAR(30) | Simpan Single atau Multi, konfirmasi artinya |
| SN ONT | devices.ont_serial_number | VARCHAR(100) | NULL jika kosong |
| ID PELANGGAN | devices.customer_code | VARCHAR(100) | NULL jika kosong, boleh berulang |
| IP LINK ONT | devices.ont_ip | VARCHAR(45) | NULL jika kosong |
| IP ROUTER (MIKROTIK) | devices.router_address | VARCHAR(100) | Pertahankan port, NULL jika kosong |
| NOdeMCU | devices.nodemcu_url | TEXT | URL admin, batasi akses |
| latitude | locations.latitude | DECIMAL(10,7) | Rentang −90 hingga 90 |
| longitude | locations.longitude | DECIMAL(10,7) | Rentang −180 hingga 180 |
| Maps | locations.maps_url | TEXT | Tautan peta |

Bulatkan koordinat ke tujuh desimal. Periksa kelengkapan setiap baris setelah mencocokkan kode dengan daftar aktif.

## 3. Konfigurasi PHP dan respons dashboard

| Konfigurasi $locations | Tujuan | Catatan |
|---|---|---|
| id | devices.device_code | Cocokkan dengan id JSON |
| name | devices.legacy_name VARCHAR(255) | Kunci lama untuk impor status dan log |
| alias | devices.alias VARCHAR(255) NULL | Bisa berbeda dari name |
| api_url | devices.api_url TEXT | Endpoint backend, terpisah dari URL admin |
| api_token | devices.api_secret_ref VARCHAR(255) | Simpan referensi ke penyimpanan rahasia. Jangan salin token lama ke repo atau respons |

Setelah pemeriksaan pertama, perbarui baris `device_statuses` berdasarkan `device_id`. Simpan waktu setiap pemeriksaan di `checked_at DATETIME` dan waktu respons valid terakhir di `last_seen_at DATETIME NULL`. Perangkat yang belum diperiksa belum memiliki baris status.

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

Versi lama memeriksa apakah setidaknya satu metrik terisi selain NULL. Untuk V2, usulan aturan ONLINE mensyaratkan respons berhasil dengan minimal satu metrik numerik yang valid. Nilai nol sah. Jika permintaan gagal atau seluruh metrik kosong atau tidak valid, gunakan OFFLINE sebagai status pemantauan dan simpan metrik yang tidak tersedia sebagai NULL. Status ini menunjukkan hasil pembacaan API dan tidak memastikan penyebab gangguan.

## 4. Status terakhir dan riwayat

File status Agustus–September 2025 hanya menjadi referensi struktur. Gunakan hasil pemantauan terbaru untuk menentukan perangkat yang aktif hari ini.

| Sumber | Tujuan | Aturan |
|---|---|---|
| Kunci nama pada device_status_last.json | device_statuses.device_id | Cari melalui legacy_name, tinjau nama ambigu atau tidak dikenal |
| status | device_statuses.status | ONLINE atau OFFLINE |
| timestamp | device_statuses.status_changed_at | Waktu inisialisasi atau perubahan status, bukan last_seen_at |
| logs[].device | device_status_logs.device_id | Resolusi nama lama ke id internal |
| logs[].timestamp | device_status_logs.changed_at DATETIME | Waktu sumber dalam WIB (Asia/Jakarta), konversi ke UTC |
| logs[].status | device_status_logs.status VARCHAR(10) | Catat kondisi awal dan setiap perubahan |

Pada pembacaan pertama, buat satu log awal dan isi `status_changed_at`. Pada perubahan status, tambahkan satu log dan perbarui waktu tersebut. Jika status tetap, pertahankan `status_changed_at` tanpa menambah log. Perbarui last_seen_at hanya setelah respons valid. Jangan mengisi waktu aktif terakhir dari waktu mulai offline.

## 5. Riwayat penjualan untuk grafik

**Usulan interval snapshot — setiap 5 menit.** Penjadwal menyimpan satu baris per perangkat per interval, termasuk saat status tetap. Dashboard membaca data yang sudah tersimpan. Membuka atau memuat ulang halaman tidak menambah sampel.

Jika 13 perangkat dipantau selama 24 jam penuh, setiap perangkat menghasilkan 288 sampel. Totalnya 3.744 baris per hari atau 112.320 baris dalam 30 hari.

| Kolom | Tipe MySQL | Sumber dan aturan |
|---|---|---|
| id | BIGINT UNSIGNED AUTO_INCREMENT | Primary key |
| device_id | BIGINT UNSIGNED NOT NULL | Foreign key ke devices.id |
| captured_at | DATETIME NOT NULL | Awal interval 5 menit dalam UTC, detik 00 |
| total_sales | DECIMAL(18,2) NULL | Respons indeks 1, nilai pada waktu sampel |
| current_sales | DECIMAL(18,2) NULL | Respons indeks 2, periode perlu dikonfirmasi |
| customer_served | BIGINT UNSIGNED NULL | Respons indeks 3 |
| status | VARCHAR(10) NOT NULL | ONLINE atau OFFLINE pada waktu sampel |

- Gunakan `UNIQUE(device_id, captured_at)`. Misalnya, pengambilan pukul 10.05 dan percobaan ulang pukul 10.07 WIB memakai satu kunci waktu 03.05 UTC pada tanggal yang sama. Jangan timpa sampel valid dengan percobaan ulang yang gagal.
- Jika pembacaan gagal, simpan metrik yang tidak tersedia sebagai NULL. Tampilkan jeda pada grafik. Pertahankan angka nol yang benar-benar dikirim perangkat.
- Urutkan titik berdasarkan `captured_at`. Jika nilai kumulatif, hitung selisih antarbacaan valid per perangkat untuk penjualan per interval. Tandai reset penghitung atau jeda sebelum menghitung agregat.
- Contoh uji dengan dua pembacaan valid pada waktu berbeda dan status tetap ONLINE menghasilkan dua sampel, satu status terkini dan tidak ada log perubahan tambahan.

## 6. Respons tambahan device-log.php

| Field | Perlakuan |
|---|---|
| logs | Daftar dari device_status_logs, terbaru dahulu |
| total, total_pages, page, per_page | Metadata paginasi yang dihitung saat permintaan |
| server_time, timestamp pada GET waktu | Jam server dan Unix timestamp, tidak disimpan sebagai status |
| success, message pada POST | Hasil operasi, tidak masuk tabel perangkat |
| backup_created, cleared_at pada POST | Metadata cadangan dan waktu pengosongan, opsional untuk audit |

Jangan menjalankan POST untuk melihat log karena operasi tersebut mengosongkan file log.

## 7. Akun lama dan Laravel Breeze

Berkas `database.sql` hanya mendefinisikan tabel `users`. Kelima tabel monitoring merupakan usulan baru. **Login Laravel Breeze menggunakan email sebagai satu-satunya identitas masuk**, disertai kata sandi.

| Sumber | Definisi sumber | Tujuan V2 | Aturan |
|---|---|---|---|
| users.id | INT AUTO_INCREMENT PRIMARY KEY | users.id | Biarkan database V2 membuat ID akun baru |
| Email admin dari tim | Tidak tersedia di SQL lama | users.email | Wajib dan unik. Gunakan alamat email yang telah dikonfirmasi |
| users.password | VARCHAR(255) NOT NULL | users.password | Buat kredensial baru melalui mekanisme autentikasi Laravel. Jangan impor baris akun contoh |

SQL lama tidak menyediakan email atau kolom hak akses. Verifikasi hak admin secara terpisah jika aplikasi membedakan peran. Pembuatan akun dan pengujian login ditangani oleh penanggung jawab Breeze.

## 8. Pemeriksaan migrasi dan pengujian

- Cocokkan kelima tabel dengan migration tim. Uji login admin dengan email dan kata sandi.
- Verifikasi 13 kode unik untuk 13 perangkat aktif dengan mencocokkannya satu per satu ke web live. Gunakan daftar kode aktual dari web live, bukan urutan entri JSON. Periksa nilai NULL dan alias setelah impor.
- Uji dua interval 5 menit berturut-turut untuk 13 perangkat. Harapkan 26 baris snapshot untuk kedua interval tersebut. Ulangi interval kedua dan pastikan jumlahnya tetap 26.
- Uji kondisi awal, status tetap, perubahan status, angka nol dan respons tidak valid.
- Gunakan data sintetis untuk contoh dan pengujian. Jangan menyertakan log asli atau kredensial.
