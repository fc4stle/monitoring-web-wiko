# WIKO V2 · Rancangan antarmuka 31 Desember 2026

Buka [pratinjau Cleon V3](Cleon-WIKO-v3.html) secara lokal di Chrome. V3 adalah versi desain untuk aplikasi WIKO V2. Logo dan font sudah disertakan. Status, waktu, angka penjualan, peta skematis, log dan login dalam pratinjau adalah simulasi. Tidak ada koneksi ke server atau perubahan pada PerangkatService.

## Senin 4 Januari 2027 · Daftar perangkat

Menu utama ada di atas. Dashboard memuat 13 perangkat dari 12 lokasi. Cari Breksi untuk melihat dua perangkat yang berbagi satu lokasi. Klik Detail pada salah satunya untuk melihat kedua perangkat. Hitung status per perangkat dan jumlah lokasi berdasarkan location_id unik.

| Kondisi | Label atau pesan | Tindakan |
|---|---|---|
| ONLINE | Online, hijau (#008459 pada #DEF8EE) | Tampilkan metrik yang tersedia, termasuk angka nol |
| OFFLINE | Offline, merah (#C9324C pada #FFEAEE) | Tampilkan tanda pisah untuk metrik kosong |
| Belum ada hasil pemeriksaan | Belum ada data, abu-abu (#51617A pada #EDF1F7) | Jangan menyimpulkan offline |
| Tidak ada perangkat terdaftar | Belum ada perangkat | Jelaskan kapan data akan muncul |
| Pencarian atau filter tanpa hasil | Perangkat tidak ditemukan | Hapus filter |
| Permintaan daftar gagal | Data gagal dimuat | Coba lagi |

Untuk meninjau tampilan, gunakan pemilih simulasi di bagian bawah. Ketik kata yang tidak ada dalam pencarian untuk memeriksa tombol Hapus filter. Gunakan label teks selain warna.

## Selasa 5 Januari 2027 · Detail lokasi

**Penanda pada pratinjau** — Dashboard → Detail → Kontak PIC (ikon gembok). Klik Simulasikan login lalu Simulasikan keluar untuk membandingkan tampilan.

| Bagian | Tamu | Pengguna yang sudah login dan berwenang |
|---|---|---|
| Nama PIC | Sembunyikan | Tampilkan pic_name atau “Nama belum tersedia” |
| Telepon PIC | Sembunyikan | Tampilkan pic_phone jika ada |
| WhatsApp | Sembunyikan seluruh tautan | Buat tautan hanya jika nomor valid |

Kota Gede dan Alkid memiliki nama PIC kosong. Nomor tetap boleh tersedia bagi pengguna yang berwenang. Pada integrasi, saring data di server sebelum mengirim respons HTML maupun JSON, termasuk data peta dan atribut halaman. Uji akses tamu, setelah login, dan setelah logout. Tombol simulasi tidak menerapkan autentikasi.

## Batas pekerjaan

Paket ini hanya berisi dokumentasi dan contoh interaktif. Halaman Laravel, otorisasi server, integrasi data, serta pengujian pada aplikasi masih perlu dikerjakan bersama tim.
