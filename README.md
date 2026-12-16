# Vipster

## Anggota Kelompok

- Rasya Nur Aqilla (5025241239)
- Faqih Ali Rabbani (5025241255)

## Tentang Vipster

Vipster adalah situs berbagi karya sederhana yang mirip YouTube: kreator bisa mengunggah video, gambar, atau lagu MP3. Siapa pun bisa menonton dan mencari karya, lalu menyaringnya berdasarkan topik seperti Animation atau Photography. Untuk mengunggah karya, berkomentar, memberi *vote*, atau berlangganan ke kreator lain, pengguna perlu mendaftar dulu. Halaman utama menampilkan karya rekomendasi yang diurutkan dari jumlah tontonan, *vote*, dan komentar, dengan bobot lebih untuk karya yang baru diunggah.

Vipster kami buat sebagai proyek akhir mata kuliah Pemrograman Berbasis Kerangka Kerja. Aplikasinya memakai Laravel dengan arsitektur MVC dan sengaja dibuat ringan supaya bisa berjalan di server kecil.

## Spesifikasi

| Aspek | Keterangan |
|---|---|
| Framework | Laravel 13 (MVC) |
| Bahasa | PHP 8.3 ke atas |
| Basis data | SQLite |
| Tampilan | Blade dan CSS biasa, tanpa proses build npm |
| Batas unggah | 10 MB per file |
| Format | Video (MP4, WebM, Ogg), gambar (JPG, PNG, GIF, WebP), audio (MP3) |
| Topik | 22 topik kreatif, misalnya 3D Art, Animation, dan Motion Graphics, masing-masing dengan warna sendiri |
| Data karya | Thumbnail, judul, deskripsi, topik, kreator, durasi |
| Laporan statistik | Halaman Reports menampilkan total *view*, skor *vote*, komentar, dan pelanggan, plus grafik batang *view* per karya dan per topik, dengan filter periode dari hari ini sampai tiga tahun terakhir. Laporan resmi bisa diunduh sebagai PDF, dibuat di server dengan DomPDF |
| Komentar koordinat | Pin komentar di titik tertentu pada gambar, atau pada detik tertentu di video dan audio. Basis data hanya menyimpan angka X, Y, detik, dan teks komentar |
| Statistik karya | Tontonan, skor *vote* (upvote dikurangi downvote), jumlah komentar |
| Data kreator | Nama kanal, email, bio, avatar, jumlah pelanggan |
| Tampilan karya | Rasio 16:9; karya vertikal diberi bingkai hitam di sisi kiri dan kanan |
| Server | VPS dengan RAM 1 GB dan penyimpanan 20 GB, domain DuckDNS |
