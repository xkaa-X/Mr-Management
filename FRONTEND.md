# Mr. Management — Frontend

Vue 3, Pinia, Vue Router, Vite, dan ikon Lucide. Grafik menggunakan SVG. Halaman sekunder dimuat saat diperlukan.

## Build

Jalankan dari folder `Mr_Management` dengan Node.js 22.18+.

```sh
npm ci
npm run build
php artisan serve
```

Untuk pengembangan, jalankan `npm run dev` di terminal lain bersama Laravel. Mode pengembangan menggunakan data demo secara default. Atur `VITE_FINANCE_MODE=live` sebelum menjalankan Vite untuk memakai API. Build produksi menggunakan mode live secara default. `VITE_FINANCE_MODE=demo` hanya untuk demonstrasi.

## Integrasi

Operasi finansial berada di `resources/js/services/finance-api.js` dan pemetaan state di `resources/js/live-finance.js`. Transport bawaan memakai permintaan HTTP same-origin. Hosting dapat menyediakan fungsi `globalThis.mrManagementRequest(method, path, { query, body })` yang mengembalikan envelope API sebelum aplikasi dimuat. Transport harus menangani kontrak akses layanan yang digunakan backend. UI live menampilkan keadaan gagal dan tombol coba lagi jika layanan tidak tersedia. Alur masuk pengguna belum terintegrasi dalam frontend ini sehingga akses langsung ke API yang memerlukan sesi belum siap untuk pengguna akhir.

Data demo berada di memori dan direset saat halaman dimuat ulang. Mode live tidak menggunakan data demo ketika permintaan gagal.

## Verifikasi

```sh
node tests/frontend/finance.test.js
node tests/frontend/finance-api.test.js
node tests/frontend/live-finance.test.js
npm run build
```

Tes frontend memakai data sintetis. Verifikasi menyeluruh masih memerlukan layanan backend dan lingkungan database yang tersedia.

## PWA

Manifest dan ikon berada di `public/`. Service worker pada build produksi menyimpan aset statis dan halaman offline. Data finansial tidak disimpan oleh service worker. Pemasangan bergantung pada dukungan browser dan HTTPS atau localhost.
