# Saran dan Kritik Mr. Management

Dokumen ini merangkum temuan dari tampilan dan implementasi frontend serta usulan pengembangan. Gunakan data contoh untuk memeriksa setiap temuan sebelum mengubah kode.

## 1. Prioritas tinggi

### 1.1 Ketepatan input rupiah

Komponen input dapat menghapus tanda minus atau pemisah desimal sehingga nilai yang dimasukkan berubah tanpa disadari.

- Tolak nominal negatif dan format yang ambigu.
- Tampilkan pesan ketika input ditolak.
- Periksa penempelan teks, pengetikan, penghapusan, dan posisi kursor.
- Pastikan nilai yang dikirim sama dengan nilai rupiah yang dipahami pengguna.

Kriteria selesai — input seperti `-1000` tidak berubah diam-diam menjadi `1000`.

### 1.2 Laporan kategori lengkap

Pengeluaran tanpa kategori dapat terlewat dari rincian kategori.

- Tambahkan kelompok **Tanpa Kategori** untuk transaksi yang sesuai.
- Perhitungkan refund terhadap transaksi terkait.
- Cocokkan jumlah rincian dengan total pengeluaran bersih pada periode yang sama.

Kriteria selesai — total rincian dapat dijelaskan dari transaksi sumber, termasuk transaksi tanpa kategori.

### 1.3 Identitas akun dan kategori

Pemilihan akun berdasarkan nama berisiko membingungkan ketika nama serupa atau sama.

- Gunakan ID akun dan ID kategori sebagai nilai pilihan formulir.
- Tampilkan nama dan penanda akun yang sesuai untuk membantu pengguna membedakan pilihan.
- Pertahankan kategori khusus saat transaksi lama diedit.

Kriteria selesai — dua akun bernama sama tetap dapat dipilih dan dicatat secara terpisah.

### 1.4 Pemuatan data dan pencarian

Frontend dapat memuat banyak halaman transaksi saat membuka workspace dan mengulang pemuatan setelah perubahan.

- Gunakan ringkasan API untuk dashboard dan laporan.
- Gunakan pagination serta filter server untuk riwayat dan pencarian global.
- Perbarui bagian yang berubah setelah penyimpanan.
- Tampilkan keadaan memuat, kosong, dan gagal beserta opsi mencoba lagi.

Kriteria selesai — riwayat besar tidak harus diunduh seluruhnya untuk membuka dashboard atau halaman pertama transaksi.

### 1.5 Status tagihan

Tampilan tagihan perlu membedakan status terencana, lunas, terlambat, dan dibatalkan.

- Tampilkan status sesuai data layanan.
- Sembunyikan tindakan pembayaran untuk tagihan lunas atau dibatalkan.
- Tampilkan transaksi terkait setelah pembayaran berhasil.

Kriteria selesai — tagihan dibatalkan tidak ditawarkan untuk dibayar dan pembayaran tidak tampil ganda.

### 1.6 Kalender lintas periode

Kalender dapat terlihat kosong ketika berpindah bulan di luar periode yang sudah dimuat.

- Ambil data sesuai rentang kalender yang sedang ditampilkan.
- Perhitungkan periode yang melintasi batas bulan.
- Tampilkan penanda terencana dan aktual secara berbeda.
- Sembunyikan nominal untuk acara yang memang tidak memiliki nilai uang.

Kriteria selesai — perpindahan bulan menampilkan acara yang sesuai dengan rentang dan periode terkait.

## 2. Prioritas sedang

### 2.1 Animasi dan transisi

Tambahkan animasi ringan untuk memperhalus interaksi dan membuat antarmuka lebih nyaman.

- Gunakan transisi singkat saat membuka dialog, mengganti halaman, dan memilih menu.
- Animasikan perubahan progress anggaran serta wishlist setelah data tersedia.
- Berikan umpan balik visual saat tombol ditekan atau penyimpanan selesai.
- Hormati preferensi `prefers-reduced-motion`.
- Hindari animasi berulang yang mengganggu pembacaan nominal atau menambah beban perangkat.

Kriteria selesai — animasi halus di HP dan desktop, tidak menghalangi interaksi, serta dapat dikurangi mengikuti preferensi perangkat.

### 2.2 Ekspor data keuangan CSV

Sediakan fitur **Ekspor CSV** agar pengguna dapat membagikan atau mengolah catatan keuangan mereka.

- Tempatkan tombol di halaman transaksi dan laporan.
- Sediakan pilihan periode serta filter jenis transaksi dan akun.
- Jelaskan cakupan data sebelum ekspor, termasuk apakah ekspor mengikuti filter aktif.
- Gunakan kolom yang konsisten seperti tanggal, deskripsi, jenis, nominal rupiah, akun, kategori, dan status.
- Bedakan transfer, refund, serta transaksi yang belum terkonfirmasi.
- Gunakan encoding UTF-8 agar teks Indonesia terbaca dengan baik di aplikasi spreadsheet.
- Tampilkan pesan jika tidak ada data dan konfirmasi keberhasilan setelah berkas dibuat.

Kriteria selesai — berkas dapat dibuka di Excel atau Google Sheets, jumlah baris dan nominal sesuai filter, serta transfer tidak dihitung sebagai pendapatan atau pengeluaran.

### 2.3 Grafik dashboard

Kurva halus dapat memberi kesan nilai berubah secara bertahap.

- Pertimbangkan grafik bertangga atau titik berdasarkan waktu transaksi.
- Sediakan rincian yang dapat dibuka melalui sentuhan dan keyboard.
- Jelaskan bahwa nilai grafik merupakan akumulasi periode.

Kriteria selesai — pengguna dapat membaca nominal dan tanggal tanpa mengandalkan hover.

### 2.4 Tampilan mobile

Kartu ringkasan dan tombol pada layar kecil dapat terasa padat.

- Prioritaskan saldo dan sisa anggaran.
- Berikan ruang sentuh yang cukup serta teks pendukung yang terbaca.
- Uji layar sempit, pembesaran teks, dan mode gelap.

Kriteria selesai — tidak ada teks terpotong atau tombol penting yang sulit dijangkau pada HP.

### 2.5 Periode aktif

Periode yang dipilih perlu terlihat pada transaksi, anggaran, kalender, dan laporan.

- Tampilkan rentang tanggal pada halaman yang bergantung pada periode.
- Sediakan pemilih periode yang konsisten.

Kriteria selesai — pengguna mengetahui periode data sebelum membaca angka atau menyimpan perubahan.

### 2.6 Ringkasan pengguna baru

Tampilkan langkah awal ketika data masih kosong.

- Pandu pengguna membuat akun keuangan, mencatat pendapatan, lalu mengatur anggaran.
- Berikan tombol tindakan langsung pada keadaan kosong.
- Tambahkan kartu progres wishlist ringkas pada dashboard jika sudah ada target.

Kriteria selesai — pengguna baru dapat menyelesaikan alur pertama tanpa membaca dokumentasi terpisah.

### 2.7 Status impor CSV

- Perbarui status impor secara otomatis selama proses berlangsung.
- Tampilkan jumlah baris berhasil dan ditolak beserta ringkasan hasil.
- Sediakan tombol mencoba lagi ketika status gagal dimuat.

Kriteria selesai — pengguna mengetahui kapan hasil impor tersedia dan dapat membuka transaksi hasil impor.

### 2.8 Anggaran dan simulator

- Ubah indikator kategori menjadi perbandingan nominal terpakai terhadap batas alokasi.
- Tampilkan ringkasan nilai sebelum dan sesudah saat simulasi diterapkan.
- Beri penjelasan ketika pendapatan simulasi berbeda dari pendapatan aktual.

Kriteria selesai — pengguna dapat memahami dampak perubahan sebelum mengonfirmasi.

### 2.9 Navigasi dan status data

- Tambahkan tombol **Hari ini** pada kalender.
- Tampilkan waktu pembaruan terakhir dan tombol muat ulang pada halaman yang relevan.
- Bedakan transaksi menunggu dan dibatalkan dari transaksi terkonfirmasi.

Kriteria selesai — pengguna dapat kembali ke tanggal sekarang dan mengetahui kapan data terakhir dimuat.

## 3. Prioritas rendah

### 3.1 Bahasa dan istilah

Gunakan istilah yang konsisten untuk menu, tombol, dan status. Pertimbangkan padanan **Kalender Keuangan**, **Akun Saya**, dan **Simulator Anggaran**.

### 3.2 Target wishlist

Pertimbangkan estimasi kontribusi bulanan berdasarkan sisa target dan tanggal tujuan. Jelaskan asumsi perhitungan serta tangani tanggal yang sudah lewat.

### 3.3 Build dan ukuran aplikasi

Rapikan impor komponen halaman agar pemisahan bundle bekerja sesuai tujuan. Tinjau ukuran hasil build dan ukur waktu muat pada perangkat yang mewakili pengguna.

### 3.4 Penyempurnaan laporan

Pertimbangkan ringkasan perubahan antarkategori dan perbandingan periode apabila pengguna membutuhkannya. Dahulukan ketepatan laporan serta ekspor CSV.

## 4. Urutan pengerjaan

1. Perbaiki input nominal, status tagihan, identitas akun, dan kelengkapan laporan.
2. Rapikan pemuatan data, pencarian, serta kalender lintas periode.
3. Tambahkan ekspor CSV dan uji hasil berkas dengan filter yang berbeda.
4. Perbaiki pengalaman pengguna baru, status impor, dan konteks periode.
5. Tambahkan animasi ringan, perbaiki tampilan mobile, dan konsistenkan bahasa.
6. Jalankan build serta tes frontend dan backend finansial. Periksa alur utama di desktop dan HP dengan data contoh.

## 5. Checklist sebelum publikasi

- [ ] Nominal input dan hasil perhitungan sesuai.
- [ ] Total laporan cocok dengan transaksi terkonfirmasi.
- [ ] Tagihan dibatalkan tidak dapat dibayar dari UI.
- [ ] Kalender menampilkan data lintas periode yang benar.
- [ ] Pencarian dan halaman transaksi tetap responsif dengan riwayat besar.
- [ ] Ekspor CSV sesuai filter dan dapat dibuka di aplikasi spreadsheet.
- [ ] Animasi tidak mengganggu penggunaan dan menghormati preferensi gerakan.
- [ ] Alur utama diuji pada lingkungan deployment yang akan dipakai.
- [ ] Tampilan desktop dan HP diperiksa dengan data contoh.

## 6. Rekomendasi rilis

Mulai dengan beta terbatas setelah masalah prioritas tinggi terselesaikan dan alur finansial diverifikasi di lingkungan deployment. Fitur tambahan dapat dilanjutkan bertahap berdasarkan masukan pengguna.
