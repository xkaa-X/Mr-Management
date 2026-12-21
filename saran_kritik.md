# Kritik Terbaru Mr. Management

Catatan ini berisi pekerjaan yang masih tersisa berdasarkan pemeriksaan kode terakhir.

## 1. Prioritas tinggi

### 1.1 Tampilan periode setelah tanggal gajian

Backend sudah memeriksa tanggal akhir dan membuat atau mengaktifkan periode yang sesuai. Frontend memeriksa batas saat tab kembali fokus atau terlihat. Halaman yang terus terbuka belum memiliki pemicu saat tengah malam. Pemanggilan `loadLive()` juga dapat tetap memilih ID periode lama.

- Jadwalkan pemeriksaan saat batas periode tercapai dan periksa kembali ketika tab aktif.
- Saat memuat periode terbaru, gunakan ID periode aktif dari backend. Pertahankan pilihan riwayat ketika pengguna sengaja membukanya.
- Gunakan zona waktu profil secara konsisten. `isoToday()` saat ini memakai Asia/Jakarta.

**Kriteria selesai** — pada tanggal gajian 25, dashboard yang terbuka sejak tanggal 24 menampilkan periode baru tanpa muat ulang manual. Uji juga saat tab tertidur, setelah beberapa bulan, dan untuk tanggal gajian 29–31.

### 1.2 Ekspor CSV

Ekspor lintas halaman sudah tersedia. Jumlah baris ditampilkan setelah unduhan dimulai. Perulangan berhenti setelah 1.000 halaman sehingga hasil yang lebih besar dapat terpotong.

- Tampilkan periode, filter, dan jumlah baris sebelum unduhan.
- Tangani batas halaman secara eksplisit agar ekspor parsial tidak dilaporkan berhasil.
- Pertahankan indikator proses dan pesan kegagalan.

**Kriteria selesai** — seluruh baris sesuai filter terunduh atau pengguna mendapat pemberitahuan jelas jika ekspor tidak lengkap.

## 2. Prioritas sedang

### 2.1 Validasi beberapa input nominal

Beberapa input menggunakan satu variabel kesalahan bersama. Memperbaiki satu input dapat menghapus status kesalahan input lain.

- Simpan status validitas per input dan gabungkan sebelum menyimpan.
- Uji pengetikan, penempelan, penghapusan, serta dua input tidak valid secara bersamaan.

**Kriteria selesai** — tombol simpan tetap tertahan sampai semua input valid.

### 2.2 Thumbnail wishlist

Pemuatan gambar sudah menggunakan lazy loading, tetapi kartu masih memakai URL gambar asli.

- Buat thumbnail berukuran sesuai kartu dan gunakan URL tersebut pada daftar.
- Muat gambar penuh saat pratinjau dibuka.

**Kriteria selesai** — daftar memuat gambar kecil dan pratinjau tetap menampilkan gambar penuh.

## 3. Verifikasi lanjutan

### 3.1 Kalender lintas periode

Frontend sudah menggabungkan acara dari periode yang tersedia dan menghapus duplikat berdasarkan ID. Uji dengan data yang mencakup beberapa periode dan saat salah satu permintaan gagal.

**Kriteria selesai** — seluruh acara dalam rentang tampil sekali dan kegagalan pemuatan terlihat oleh pengguna.

### 3.2 Pengujian pergantian periode

Tes fitur sudah ditulis. Percobaan terakhir belum berjalan karena driver SQLite tidak tersedia di lingkungan pemeriksaan. Jalankan pada database pengujian yang sesuai.

**Kriteria selesai** — tes batas tanggal, Februari, riwayat transaksi, dan satu periode aktif lulus.
