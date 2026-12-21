# Integrasi frontend

Pemetaan endpoint finansial terdapat di `resources/js/services/finance-api.js`. Pemuatan dan perubahan state berada di `resources/js/live-finance.js`. Kontrak backend dijelaskan dalam `BACKEND_API.md`.

| Tampilan | API |
| --- | --- |
| Dashboard dan periode | GET /api/dashboard, /api/financial-periods, /api/financial-periods/active |
| Profil keuangan | GET/PATCH /api/financial-profile |
| Akun | GET/POST /api/accounts |
| Anggaran | GET /api/budget-categories, GET /api/budget-allocations, POST /api/budget-simulator/apply |
| Transaksi | GET/POST /api/transactions, PATCH/DELETE /api/transactions/{id} |
| Tagihan | POST /api/recurring-expenses, GET /api/scheduled-expenses, POST /api/scheduled-expenses/{id}/pay |
| Wishlist | GET/POST /api/wishlists, PATCH /api/wishlists/{id}, POST /api/wishlists/{id}/contributions |
| Kalender | GET /api/calendar |
| CSV | POST /api/imports/csv/preview, POST /api/imports/csv, GET /api/imports/{id} |

Transport default dan titik penggantian berada di `resources/js/services/finance-transport.js`. Integrasi masuk pengguna belum tersedia. Pengujian browser dengan transport sintetis tidak membuktikan koneksi backend nyata.
