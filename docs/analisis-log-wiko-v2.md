# WIKO V2 — Perbandingan log lokal

30 Desember 2026 · Dasar analisis berupa hasil PowerShell dan ringkasan banding_log.py dari Ziya. Pemeriksaan ini tidak mencakup server produksi.

## Hasil deduplikasi

Pencocokan menggunakan waktu hingga detik, nama perangkat, dan status tujuan. Status asal di api.log tidak ikut dibandingkan. Simpan kedua berkas asli untuk audit. Baris unik belum tentu mewakili perubahan status yang berbeda.

| Sumber | Baris status terbaca | Salinan berlebih | Baris unik | Hanya di sumber ini |
|---|---:|---:|---:|---:|
| api.log | 764 | 3 | 761 | 38 |
| device_status.log | 727 | 4 | 723 | 0 |

Semua 723 baris unik log status cocok dengan log API. Gabungan berisi 761 baris unik. Skrip tidak menandai baris perubahan status yang gagal dibaca. Baris API di luar pola perubahan status tidak termasuk hitungan.

## Rincian 38 baris khusus API

| Tanggal | Waktu | Jumlah | Catatan |
|---|---|---:|---|
| 30 Juli 2025 | 06:21:36 | 17 | Semua perangkat tercatat OFFLINE |
| 30 Juli 2025 | 06:21:43 | 17 | Semua perangkat tercatat ONLINE tujuh detik kemudian |
| 30 Juli 2025 | 06:45:47, 06:46:26, 13:50:11 | 3 | Stasiun Tugu, berurutan OFFLINE, ONLINE, OFFLINE |
| 12 September 2025 | 16:00:55 | 1 | Breksi 2 OFFLINE, diapit status sama pada 16:00:54 dan 16:00:56 |

Sebanyak 36 dari 38 baris mendahului waktu paling awal dalam log status, yaitu 30 Juli 2025 pukul 13:00:58. Periksa kemungkinan inisialisasi, gangguan pengambilan data serentak atau perbedaan zona waktu sebelum menghitung durasi gangguan. Jangan menggeser waktu atau membuang baris secara otomatis.

## Empat kelompok duplikat

| Waktu | Perangkat | Status | API | Log status |
|---|---|---|---:|---:|
| 2025-09-07 08:57:23 | Breksi 2 | ONLINE | 2 | 2 |
| 2025-09-08 09:03:24 | Lapangan Karang | ONLINE | 2 | 2 |
| 2025-09-08 10:26:34 | Lesehan Anugrah | OFFLINE | 2 | 2 |
| 2025-09-12 16:00:54 | Breksi 2 | OFFLINE | 1 | 2 |

Perbedaan frekuensi hanya terjadi pada baris terakhir. Kode lama mengambil waktu terpisah untuk tiap berkas. Perbedaan satu detik mungkin berasal dari satu proses tulis yang melewati pergantian detik. Pertahankan catatan berbeda waktu untuk ditinjau.

## Rekomendasi migrasi

- Simpan gabungan_unik.csv sebagai arsip 761 baris dari 17 perangkat. Pertahankan jumlah_api dan jumlah_status untuk penelusuran.
- Dari total tersebut, 516 baris terkait 13 perangkat aktif merupakan kandidat impor. Cocokkan nama dengan devices.legacy_name secara unik untuk memperoleh device_id. Pisahkan riwayat Breksi 1 dan Breksi 2 walaupun location_id sama.
- Arsipkan 245 baris lain secara terpisah dari impor aktif, mencakup Lesehan Anugrah (123), Breksi 3 (72), Kedai Nan-nin (39), dan Warmindo Pak Ndut (11). Jangan mengaitkannya ke perangkat lain.
- Uji impor ulang tanpa menggandakan baris. Simpan waktu asli. Tinjau status berulang dan catatan serentak sebelum memakai data untuk statistik gangguan. Jangan gunakan riwayat lama sebagai status terkini.

## Catatan desain V2

Entri terakhir yang terlihat di kedua log lokal dan halaman log lama adalah Breksi 2 OFFLINE pada 12 September 2025 pukul 16:00:56. Kode lama mencatat status awal dan perubahan, sehingga waktu terakhir perubahan tidak membuktikan kapan pemantauan berhenti. Penyebab jeda belum diketahui.

1. Catat waktu pemeriksaan terakhir, waktu respons berhasil terakhir, dan waktu perubahan status secara terpisah.
2. Bedakan kegagalan pengambilan metrik dari status perangkat yang terkonfirmasi. Kode lama menganggap tiga metrik null sebagai OFFLINE.
3. Perbarui status dan tulis riwayat dalam satu transaksi dengan penguncian per perangkat. Catat kegagalan tulis dan cegah duplikasi saat proses berjalan bersamaan.
4. Gunakan satu waktu pengamatan untuk semua tujuan pencatatan. Beri peringatan ketika pemeriksaan terjadwal berhenti, meskipun status perangkat tidak berubah.
