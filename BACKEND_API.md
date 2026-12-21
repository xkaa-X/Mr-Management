# Mr. Management — Backend & API Documentation

Dokumentasi lengkap arsitektur backend, fitur, keamanan, dan kontrak REST API untuk **Mr. Management** (Laravel 13 + Sanctum + MySQL).

---

## 1. Arsitektur & Struktur Folder

Backend dibangun menggunakan arsitektur **Modular Monolith** dengan pemisahan layer yang ketat dan folder per-fitur di setiap layer:

- `app/Contracts/<Feature>/` — Interface untuk Repository & Service (di-bind di `AppServiceProvider`).
- `app/Repositories/<Feature>/` — Akses database & query ter-scope `user_id` (mencegah N+1 dan kebocoran data lintas user).
- `app/Services/<Feature>/` — Seluruh business logic, perhitungan keuangan (`BIGINT` rupiah), `DB::transaction`, dan cache invalidation.
- `app/Traits/<Feature>/` — Trait reusable (`ApiResponseTrait`, `AuthorizesUserOwnershipTrait`, `SanitizesCsvTrait`, `CalculatesPaydayPeriodTrait`, `CachesDashboardTrait`).
- `app/Http/Requests/<Feature>/` — Validasi input ketat menggunakan Laravel `FormRequest`.
- `app/Http/Resources/<Feature>/` — Transformasi JSON response yang konsisten & menyembunyikan field sensitif.
- `app/Http/Controllers/Api/<Feature>/` — **Zero business logic**, hanya meneruskan request tervalidasi ke Service dan mengembalikan response via `ApiResponseTrait`.
- `app/Policies/` — Otorisasi kepemilikan resource.
- `app/Jobs/` — Background queue jobs (`ImportTransactionsJob`, `GenerateRecurringExpensesJob`).

---

## 2. Fitur Utama & Keamanan

### Fitur Backend
1. **Auth & Onboarding**: Register (otomatis membuat `FinancialProfile` & `FinancialPeriod` aktif pertama), Login (Sanctum Bearer Token), Logout (single device / all devices).
2. **Financial Profile**: Pengaturan mata uang (`IDR`), tanggal gajian (`payday_day` 1–31), perkiraan pendapatan bulanan, timezone, dan preferensi sumber data.
3. **Financial Periods**: Perhitungan periode gajian otomatis termasuk kasus tepi bulan pendek (tanggal 29–31 pada Februari / tahun kabisat).
4. **Financial Accounts**: Manajemen akun Cash, Bank, E-wallet dengan masking nomor rekening (`****1234`) dan kalkulasi saldo real-time (`opening_balance + income + refund - expense ± transfer`).
5. **Budget Categories, Allocations & Simulator**:
   - Kategori preset (`needs`, `wants`, `savings`, `reserve`) + kategori kustom user.
   - Validasi ketat: total alokasi periode tidak boleh melebihi pendapatan aktual `confirmed`.
   - **Budget Simulator**: Simulasi alokasi tanpa mengubah data asli, lalu `apply` dengan konfirmasi eksplisit.
6. **Transactions Ledger**: Satu tabel pusat untuk `income`, `expense`, `transfer` (dengan `transfer_group_id`, dikecualikan dari income/expense), dan `refund` (terhubung ke `original_transaction_id`, mengurangi net expense).
7. **Recurring Expenses & Scheduled Bills**: Template tagihan rutin (`monthly`/`weekly`/`yearly`), auto-generate jadwal per periode tanpa duplikasi, dan pembayaran atomik (`pay`) yang otomatis membuat transaksi `confirmed` serta menautkan `transaction_id`.
8. **Wishlist & Saving Goals**: Target tabungan dengan riwayat kontribusi (`earmark`/`transfer`) yang tidak mengurangi saldo/menambah expense, progres otomatis ter-clamp `0–100%`.
9. **Dashboard Summary (Cached)**: Ringkasan ter-cache 5 menit (otomatis di-invalidate saat mutasi data) berisi `monthly_income`, `total_expenses`, `allocated_budget`, `unallocated_income`, `remaining_budget`, `biggest_expense`, `category_breakdown`, `upcoming_bills`, `accounts`, dan `wishlists`.
10. **Financial Calendar**: Menggabungkan marker `payday` (planned), `scheduled_bill` (planned/overdue/paid), dan `transaction` (actual).
11. **CSV Import & Mock Wallet Sync**: Preview CSV, antrean background `ImportTransactionsJob` dengan retry/backoff, deteksi duplikat (`external_reference`), dan sinkronisasi Mock Wallet yang idempoten.

### Lapisan Keamanan
- **Anti-IDOR**: `user_id` selalu diambil dari `$request->user()->id` (tidak pernah dari payload). Semua relasi (`financial_account_id`, `counter_account_id`, `budget_category_id`, `original_transaction_id`) diverifikasi kepemilikannya.
- **Rate Limiting**:
  - `auth` (`/register`, `/login`): maksimal 10 request/menit per IP+email.
  - `import` (`/imports/csv*`, `/wallet-connections/*/sync`): maksimal 10 request/menit per user.
  - `api` (umum): maksimal 120 request/menit per user.
- **CSV Formula Injection Protection**: Sel CSV yang diawali `=`, `+`, `-`, `@`, `\t`, `\r` otomatis dinetralkan dengan prefix `'`.
- **Security Headers & No-Cache API**: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Cache-Control: no-store` untuk semua `/api/*`.
- **Presisi Finansial**: Seluruh nominal disimpan sebagai `BIGINT` integer (rupiah bulat), tanpa `FLOAT`/`DOUBLE`.

---

## 3. Daftar Endpoint API

**Base URL**: `/api`  
**Headers Wajib (Route Terproteksi)**:
```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <TOKEN>
```

### Format Response Standar
- **Sukses**:
```json
{
  "success": true,
  "message": "OK",
  "data": { ... }
}
```
- **Error (`401`, `403`, `404`, `422`, `429`)**:
```json
{
  "success": false,
  "message": "Validasi gagal.",
  "errors": { "field": ["Pesan error"] }
}
```

### A. Auth & User
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Public | `{ "name", "email", "password", "password_confirmation", "payday_day?" }` |
| `POST` | `/api/login` | Public | `{ "email", "password", "device_name?" }` |
| `POST` | `/api/logout` | Bearer | `{ "all_devices?": false }` |
| `GET` | `/api/user` | Bearer | Ambil profil user & `financial_profile` aktif |

### B. Financial Profile
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `GET` | `/api/financial-profile` | Bearer | Ambil preferensi keuangan user |
| `PATCH` | `/api/financial-profile` | Bearer | `{ "currency_code?", "payday_day?", "default_monthly_income?", "timezone?", "data_source_preference?" }` |

### C. Financial Periods
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `GET` | `/api/financial-periods` | Bearer | Daftar semua periode milik user |
| `GET` | `/api/financial-periods/active` | Bearer | Ambil (atau buat otomatis) periode aktif saat ini |
| `POST` | `/api/financial-periods` | Bearer | `{ "start_date?", "end_date?", "reference_date?", "payday_day?", "label?", "set_active?" }` |
| `GET` | `/api/financial-periods/{id}` | Bearer | Detail periode |
| `POST` | `/api/financial-periods/{id}/close` | Bearer | Tutup periode |

### D. Financial Accounts
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `GET` | `/api/accounts` | Bearer | Daftar akun (`?only_active=1`) beserta `current_balance` |
| `POST` | `/api/accounts` | Bearer | `{ "name", "type": "cash|bank|e-wallet", "provider_name?", "masked_number?", "opening_balance?" }` |
| `GET` | `/api/accounts/{id}` | Bearer | Detail akun + `current_balance` |
| `PATCH` | `/api/accounts/{id}` | Bearer | Update data akun |
| `DELETE` | `/api/accounts/{id}` | Bearer | Soft delete akun |

### E. Budget Categories, Allocations & Simulator
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `GET` | `/api/budget-categories` | Bearer | Daftar kategori preset & kustom user |
| `POST` | `/api/budget-categories` | Bearer | `{ "name", "kind": "needs|wants|savings|reserve", "icon?", "color?" }` |
| `GET` | `/api/budget-allocations` | Bearer | Daftar alokasi periode (`?period_id=`) + `total_income`, `total_allocated`, `unallocated_income` |
| `POST` | `/api/budget-allocations` | Bearer | `{ "financial_period_id?", "budget_category_id", "planned_amount", "notes?" }` |
| `PATCH` | `/api/budget-allocations/{id}` | Bearer | `{ "planned_amount?", "notes?" }` |
| `DELETE` | `/api/budget-allocations/{id}` | Bearer | Hapus alokasi |
| `POST` | `/api/budget-simulator/simulate` | Bearer | `{ "simulated_income", "allocations": [{ "budget_category_id", "planned_amount" }] }` |
| `POST` | `/api/budget-simulator/apply` | Bearer | `{ "confirmed": true, "financial_period_id?", "allocations": [...] }` |

### F. Transactions
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `GET` | `/api/transactions` | Bearer | Pagination & filter: `?period_id=&type=&status=&account_id=&category_id=&date_from=&date_to=&search=&sort_by=&sort_dir=&per_page=20` |
| `POST` | `/api/transactions` | Bearer | `{ "financial_account_id", "counter_account_id?", "budget_category_id?", "original_transaction_id?", "type": "income|expense|transfer|refund", "amount", "description", "transaction_at": "YYYY-MM-DD", "notes?", "external_reference?" }` |
| `GET` | `/api/transactions/{id}` | Bearer | Detail transaksi |
| `PATCH` | `/api/transactions/{id}` | Bearer | Update transaksi |
| `DELETE` | `/api/transactions/{id}` | Bearer | Soft delete transaksi |

### G. Recurring Expenses & Scheduled Bills
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `GET` | `/api/recurring-expenses` | Bearer | Daftar template tagihan rutin |
| `POST` | `/api/recurring-expenses` | Bearer | `{ "budget_category_id", "financial_account_id?", "title", "amount", "due_day": 1..31, "frequency": "monthly|weekly|yearly" }` |
| `PATCH` | `/api/recurring-expenses/{id}` | Bearer | Update template |
| `DELETE` | `/api/recurring-expenses/{id}` | Bearer | Hapus template |
| `GET` | `/api/scheduled-expenses` | Bearer | Daftar tagihan terjadwal pada periode (`?period_id=`) |
| `POST` | `/api/scheduled-expenses/generate` | Bearer | Generate jadwal tagihan periode (`{ "period_id?" }`) |
| `POST` | `/api/scheduled-expenses/{scheduledId}/pay` | Bearer | Bayar tagihan terjadwal (`{ "financial_account_id?", "amount?", "paid_at?", "notes?" }`) |
| `POST` | `/api/scheduled-expenses/{scheduledId}/cancel` | Bearer | Batalkan tagihan terjadwal |

### H. Wishlists & Contributions
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `GET` | `/api/wishlists` | Bearer | Daftar wishlist + `saved_amount`, `remaining_amount`, `progress_percent` |
| `POST` | `/api/wishlists` | Bearer | `{ "name", "target_amount", "target_date?", "icon?", "image_path?" }` |
| `GET` | `/api/wishlists/{id}` | Bearer | Detail wishlist beserta riwayat kontribusi |
| `PATCH` | `/api/wishlists/{id}` | Bearer | Update wishlist |
| `DELETE` | `/api/wishlists/{id}` | Bearer | Soft delete wishlist |
| `POST` | `/api/wishlists/{id}/contributions` | Bearer | `{ "amount", "financial_account_id?", "contributed_at?", "source": "earmark|transfer", "note?" }` |

### I. Dashboard & Calendar
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `GET` | `/api/dashboard` | Bearer | Ringkasan dashboard periode (`?period_id=`) |
| `GET` | `/api/calendar` | Bearer | Event kalender gabungan (`?period_id=&start_date=&end_date=`) |

### J. CSV Import & Mock Wallet
| Method | Endpoint | Auth | Deskripsi & Payload |
| --- | --- | --- | --- |
| `POST` | `/api/imports/csv/preview` | Bearer | `multipart/form-data`: `file` (`.csv/.txt`, max 2MB) |
| `POST` | `/api/imports/csv` | Bearer | `multipart/form-data`: `file`, `financial_account_id` |
| `GET` | `/api/imports/{id}` | Bearer | Status & ringkasan hasil `ImportBatch` |
| `GET` | `/api/wallet-connections` | Bearer | Daftar koneksi wallet |
| `POST` | `/api/wallet-connections` | Bearer | `{ "financial_account_id", "provider": "mock_wallet|bri_sandbox", "external_account_ref" }` |
| `POST` | `/api/wallet-connections/{id}/sync` | Bearer | Sinkronisasi transaksi dari mock wallet (idempoten) |
| `POST` | `/api/wallet-connections/{id}/disconnect` | Bearer | Putuskan koneksi & hapus token terenkripsi |

---

## 4. Menjalankan Queue, Scheduler & Test

```sh
# Jalankan migrasi & seeder kategori preset
php artisan migrate --seed

# Jalankan queue worker untuk CSV import
php artisan queue:work

# Jalankan scheduler (atau cron setiap menit)
php artisan schedule:run

# Jalankan seluruh test suite (15 test, 96 assertions)
php artisan test
```
