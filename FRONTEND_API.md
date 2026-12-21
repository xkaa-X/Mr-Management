# Integrasi API frontend

Frontend saat ini memakai adapter demo di `resources/js/store.js`. Endpoint berikut merupakan rencana berdasarkan playbook. Kontrak akhir perlu diselaraskan dengan backend saat tersedia. Tidak ada koneksi API aktif dalam implementasi ini.

| Bagian | Lokasi UI | Endpoint yang perlu disambungkan |
| --- | --- | --- |
| Profil dan autentikasi | `pages/Entry.vue`, `pages/Workspace.vue` | POST /api/register, POST /api/login, POST /api/logout, GET /api/user; pembaruan profil perlu kontrak tersendiri |
| Periode | `pages/Dashboard.vue` | GET /api/financial-periods, POST /api/financial-periods |
| Ringkasan | `pages/Dashboard.vue`, `components/CashChart.vue`, laporan | GET /api/dashboard |
| Alokasi | `pages/Workspace.vue`, `components/FinanceDialog.vue`, simulator | GET /api/budget-allocations, POST /api/budget-allocations, PATCH /api/budget-allocations/{id} |
| Transaksi | `pages/Workspace.vue`, `components/FinanceDialog.vue` | GET/POST /api/transactions, GET/PATCH/DELETE /api/transactions/{id} |
| Tagihan | `pages/Workspace.vue`, `components/FinanceDialog.vue` | GET/POST /api/recurring-expenses; pembayaran dan jadwal aktual memerlukan kontrak tambahan |
| Kalender | `pages/Workspace.vue` | GET /api/calendar |
| Wishlist | `pages/Workspace.vue`, `components/FinanceDialog.vue` | GET/POST /api/wishlists, POST /api/wishlists/{id}/contributions; edit target memerlukan endpoint yang disepakati |
| Akun manual | `pages/Workspace.vue` | GET/POST /api/accounts sebagai usulan |
| Impor CSV | `components/CsvImport.vue` | POST /api/imports/csv, GET /api/imports/{id} |

Path pada kolom UI relatif terhadap `resources/js/`. Pemetaan awal juga tercatat di `resources/js/services/finance.js`.

Saat kontrak tersedia, buat adapter HTTP di `resources/js/services/`, lalu ganti aksi demo pada store dengan pemanggilan adapter. Ambil data ketika periode atau halaman berubah. Tampilkan status loading, hasil kosong, dan pesan gagal pada setiap permintaan. Gunakan nilai dan status yang dikembalikan server sebagai sumber data utama.

Nominal menggunakan bilangan bulat rupiah. Transfer dikecualikan dari pemasukan dan pengeluaran. Tagihan menjadi pengeluaran setelah pembayaran dicatat. Refund merujuk transaksi asal. Kontribusi wishlist mengubah progres tanpa mencatat pembelian. Validasi frontend membantu pengguna dan aturan bisnis tetap perlu diterapkan di backend.
