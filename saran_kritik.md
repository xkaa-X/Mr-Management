# Kritik Terbaru Mr. Management

Dokumen ini memuat temuan terbaru berdasarkan pembacaan kode frontend. Verifikasi dampaknya dengan data contoh sebelum menutup setiap perbaikan.

## 1. Prioritas tinggi

### 1.1 Ekspor CSV lintas halaman

Ekspor saat ini mengambil transaksi yang sedang dimuat. Pada mode API, hasilnya dapat terbatas pada halaman aktif.

- Ekspor seluruh transaksi yang sesuai periode dan filter pilihan.
- Tampilkan cakupan serta jumlah baris sebelum mengunduh.
- Berikan indikator proses dan pesan jika ekspor gagal.

**Kriteria selesai** — ekspor dari riwayat lebih dari satu halaman menghasilkan seluruh baris yang sesuai filter.

### 1.2 Kalender lintas periode

Pemuatan kalender memilih satu periode yang bertumpang tindih dengan rentang tampilan. Bulan yang mencakup beberapa periode berpotensi kehilangan acara.

- Muat seluruh periode yang mencakup tanggal pada kalender.
- Gabungkan acara dan hindari pengulangan berdasarkan ID.
- Tampilkan kondisi gagal bila salah satu rentang gagal dimuat.

**Kriteria selesai** — kalender yang melintasi batas periode menampilkan seluruh acara yang sesuai.

## 2. Prioritas sedang

### 2.1 Input nominal yang ditolak

Input tidak valid menampilkan pesan kesalahan dan mengembalikan nilai tampilan sebelumnya. Formulir perlu memastikan pengguna tidak tanpa sengaja menyimpan nilai lama.

- Teruskan status validitas input ke formulir.
- Cegah penyimpanan selama ada input yang belum valid.
- Uji pengetikan, penempelan, dan penghapusan nominal.

**Kriteria selesai** — pengguna tidak dapat menyimpan formulir dengan input yang masih ditandai tidak valid.

### 2.2 Ukuran gambar wishlist

Gambar hingga 5 MB dapat membebani pemuatan kartu wishlist.

- Gunakan thumbnail berukuran sesuai kartu.
- Muat gambar penuh ketika diperlukan.
- Pertahankan rasio gambar dan tampilan yang terbaca pada HP.

**Kriteria selesai** — daftar wishlist menggunakan gambar ringan dan tetap tampil baik pada layar kecil.

## 3. Prioritas rendah

### 3.1 Konsistensi bahasa menu

Sejumlah menu masih memakai istilah Indonesia dan Inggris secara bergantian.

- Pertimbangkan istilah Kalender Keuangan, Akun Saya, dan Simulator Anggaran.
- Samakan istilah pada navigasi, judul halaman, serta tombol terkait.

**Kriteria selesai** — istilah konsisten di seluruh layar untuk bahasa yang dipilih.
