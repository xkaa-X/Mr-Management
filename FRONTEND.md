# Mr. Management — Frontend

Antarmuka Vue 3, Vue Router, Pinia, dan Vite mengikuti referensi visual serta alur pada playbook. Grafik menggunakan SVG ringan dan ikon Lucide. Tampilan responsif mendukung navigasi desktop dan seluler, mode terang/gelap, serta manifest PWA.

## Menjalankan

Dari folder `Mr_Management`, gunakan Node.js 22.18+ dan dependensi PHP proyek yang sudah tersedia.

```sh
npm ci
npm run build
php artisan serve
```

Buka alamat yang ditampilkan oleh Laravel. Untuk pengembangan, jalankan `npm run dev` di terminal kedua bersama `php artisan serve`.

```sh
node --test tests/frontend/*.test.js
npm run build
```

## Data demo

Seluruh perubahan disimpan dalam memori selama halaman terbuka. Memuat ulang halaman mengembalikan data contoh. Login, registrasi, dan onboarding merupakan simulasi antarmuka. Tidak ada permintaan API finansial atau autentikasi yang dikirim. Akun dicatat manual dan tidak terhubung ke bank. Jangan masukkan data keuangan atau password asli.

## Titik integrasi

Lihat [FRONTEND_API.md](FRONTEND_API.md) untuk pemetaan endpoint yang perlu disepakati ketika backend tersedia.

## PWA

Manifest dan ikon tersedia di `public/`. Service worker hanya didaftarkan pada build produksi dan menyimpan aset statis serta halaman offline. Halaman dan respons finansial tetap memerlukan jaringan. Pemasangan bergantung pada dukungan browser dan konteks HTTPS atau localhost. Versi cache dapat diperbarui di `public/finance-sw.js` ketika daftar aset statis berubah.
