# Vipster

## Anggota Kelompok

- Rasya Nur Aqilla (5025241239)
- Faqih Ali Rabbani (5025241255)

## Tentang Vipster

Vipster adalah situs berbagi video sederhana yang mirip YouTube. Siapa pun bisa menonton dan mencari video. Untuk mengunggah video, berkomentar, memberi suka, atau berlangganan ke kreator lain, pengguna perlu mendaftar dulu. Halaman utama menampilkan video rekomendasi yang diurutkan dari jumlah tontonan, suka, dan komentar, dengan bobot lebih untuk video yang baru diunggah.

Vipster kami buat sebagai proyek akhir mata kuliah Pemrograman Berbasis Kerangka Kerja. Aplikasinya memakai Laravel dengan arsitektur MVC dan sengaja dibuat ringan supaya bisa berjalan di server kecil.

## Spesifikasi

| Aspek | Keterangan |
|---|---|
| Framework | Laravel 13 (MVC) |
| Bahasa | PHP 8.3 ke atas |
| Basis data | SQLite |
| Tampilan | Blade dan CSS biasa, tanpa proses build npm |
| Batas unggah | 10 MB per video |
| Format video | MP4, WebM, Ogg |
| Data video | Thumbnail, judul, deskripsi, kreator, durasi |
| Statistik video | Tontonan, suka, tidak suka, jumlah komentar |
| Data kreator | Nama kanal, email, bio, avatar, jumlah pelanggan |
| Pemutar video | Rasio 16:9; video vertikal diberi bingkai hitam di sisi kiri dan kanan |
| Server | VPS dengan RAM 1 GB dan penyimpanan 20 GB, domain dari `dynu.com` |
