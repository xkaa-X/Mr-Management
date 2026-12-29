import { createFinanceApi, transactionFromResource, transactionToPayload } from './services/finance-api.js';
import { clearAuthToken, financeRequest, getAuthToken, setAuthToken } from './services/finance-transport.js';
import { categories, isoToday } from './services/finance.js';
import { backendAssetUrl } from './services/backend-url.js';

const api = createFinanceApi(financeRequest);
const data = response => response?.data?.data ?? response?.data ?? [];
const asList = response => Array.isArray(data(response)) ? data(response) : [];
const accountType = value => ({ bank:'Bank', cash:'Cash', 'e-wallet':'E-wallet' })[value] || value;
const period = row => ({ id:row.id, start:row.start_date, end:row.end_date, label:row.label, status:row.status });

async function allTransactions(periodId) {
    const rows = [];
    let page = 1, last = 1;
    do {
        const response = await api.transactions({ period_id:periodId, per_page:100, page });
        rows.push(...asList(response));
        last = Number(response.meta?.last_page || 1);
        page++;
    } while (page <= last && page <= 1000);
    if (page <= last) throw new Error('Riwayat terlalu besar untuk dimuat sekaligus.');
    return rows;
}

export const liveActions = {
    async loginUser(credentials) {
        const result = await api.login(credentials);
        const token = result?.data?.token;
        if (!token) throw new Error('Token autentikasi tidak diterima.');
        setAuthToken(token);
        await this.loadLive();
        this.notify('Berhasil masuk');
    },
    async registerUser(payload) {
        const result = await api.register(payload);
        const token = result?.data?.token;
        if (!token) throw new Error('Token autentikasi tidak diterima.');
        setAuthToken(token);
        return result.data;
    },
    async completeOnboarding({ accountName, accountType, openingBalance, initialIncome, allocations }) {
        const active = await api.activePeriod();
        const activePeriodId = data(active).id;
        const accRes = await api.createAccount({
            name: accountName,
            type: accountType.toLowerCase(),
            opening_balance: Number(openingBalance) || 0,
        });
        const accId = data(accRes).id;
        if (Number(initialIncome) > 0 && accId) {
            await api.createTransaction({
                financial_period_id: activePeriodId,
                financial_account_id: accId,
                type: 'income',
                status: 'confirmed',
                amount: Number(initialIncome),
                description: 'Pendapatan awal',
                transaction_at: isoToday(),
            });
            const catsRes = await api.categories();
            const cats = asList(catsRes);
            const rows = categories
                .map(c => {
                    const cat = cats.find(k => k.kind === c.key && k.is_preset) || cats.find(k => k.kind === c.key);
                    return cat ? { budget_category_id: cat.id, planned_amount: Number(allocations[c.key]) || 0 } : null;
                })
                .filter(Boolean);
            const totalAlloc = rows.reduce((n, r) => n + r.planned_amount, 0);
            if (rows.length && totalAlloc > 0) {
                await api.applySimulation({ confirmed: true, financial_period_id: activePeriodId, allocations: rows });
            }
        }
        await this.loadLive();
        this.notify('Akun & profil keuangan siap digunakan');
    },
    async logoutUser() {
        try { await api.logout(); } catch { /* ignore if token already expired */ }
        clearAuthToken();
        this.remoteStatus = 'unauthenticated';
        this.remoteError = '';
        this.transactions = [];
        this.accounts = [];
        this.bills = [];
        this.goals = [];
        this.remotePeriods = [];
        this.remoteAllocations = [];
        this.remoteSummary = {};
        this.remoteEvents = [];
        this.profile = { name: 'Pengguna', email: '', payday: 25, currency: 'IDR' };
        this.notify('Anda telah keluar');
    },
    async loadLive(periodId = this.pinnedPeriodId) {
        if (typeof globalThis.mrManagementRequest !== 'function' && !getAuthToken()) {
            this.remoteStatus = 'unauthenticated';
            this.remoteError = '';
            return;
        }
        const sequence = ++this.loadSequence;
        this.remoteStatus = 'loading'; this.remoteError = '';
        try {
            // The active-period endpoint can create or roll over a period on first use.
            const active = await api.activePeriod();
            const [user, profileResponse, periods, accounts, cats, goals] = await Promise.all([
                financeRequest('GET','/api/user'), api.profile(), api.periods(), api.accounts(), api.categories(), api.wishlists(),
            ]);
            const p = data(profileResponse);
            const activeData = data(active);
            const selected = (periodId ? asList(periods).find(x => x.id === periodId) : null) || activeData;
            this.pinnedPeriodId = selected.id === activeData.id ? null : selected.id;
            const [dashboard, allocation, transactionsPage, bills, calendar] = await Promise.all([
                api.dashboard(selected.id),
                api.allocations(selected.id),
                api.transactions({ period_id: selected.id, per_page: 25, page: 1 }),
                api.bills(selected.id),
                api.calendar({ period_id: selected.id }),
            ]);
            if (sequence !== this.loadSequence) return;
            const u = data(user), summary = data(dashboard);
            this.profile = { name:u.name || 'Pengguna', email:u.email || '', payday:p.payday_day, currency:p.currency_code, timezone:p.timezone || 'Asia/Jakarta' };
            this.activePeriod = period(selected);
            this.remotePeriods = asList(periods).map(period);
            this.remoteCategories = asList(cats);
            this.remoteSummary = {
                ...(summary.summary || {}),
                category_breakdown: summary.category_breakdown || [],
                biggest_expense: summary.biggest_expense || null,
            };
            this.remoteEvents = data(calendar).events || [];
            this.accounts = asList(accounts).map(a => ({
                id:a.id, name:a.name, type:accountType(a.type), opening:a.opening_balance,
                balance:a.current_balance ?? summary.accounts?.find(x=>x.id===a.id)?.balance ?? a.opening_balance,
                suffix:a.masked_number || '',
            }));
            const billList = asList(bills);
            this.transactions = asList(transactionsPage).map(t => ({
                ...transactionFromResource(t),
                billId: billList.find(b => b.transaction_id === t.id)?.id,
            }));
            this.txMeta = {
                current_page: Number(transactionsPage.meta?.current_page || 1),
                last_page: Number(transactionsPage.meta?.last_page || 1),
                total: Number(transactionsPage.meta?.total ?? this.transactions.length),
            };
            const allocations = data(allocation).allocations || [];
            this.remoteAllocations = allocations;
            this.allocations = Object.fromEntries(categories.map(c => [c.key, allocations.filter(a=>a.category?.kind===c.key || this.remoteCategories.find(k=>k.id===a.budget_category_id)?.kind===c.key).reduce((n,a)=>n+Number(a.planned_amount),0)]));
            this.bills = billList.map(b => ({
                id:b.id, name:b.template?.title || 'Tagihan', amount:b.expected_amount, due:b.due_date,
                status:b.status, category:b.template?.category?.kind || '',
                transactionId:b.transaction_id || null,
                accountId:b.template?.financial_account_id || this.accounts[0]?.id || null,
                account:b.template?.account?.name || this.accounts.find(a=>a.id===b.template?.financial_account_id)?.name || this.accounts[0]?.name || '',
            }));
            this.goals = asList(goals).map(g => ({
                id:g.id, name:g.name, target:g.target_amount, saved:g.saved_amount, date:g.target_date,
                imageUrl: backendAssetUrl(g.image_url),
                thumbnailUrl: backendAssetUrl(g.thumbnail_url || g.image_url),
                icon:g.icon || 'Target', contributions:(g.contributions || []).map(c=>({...c,date:c.contributed_at})),
            }));
            this.lastSyncedAt = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            this.remoteStatus = 'ready';
        } catch (error) {
            if (sequence === this.loadSequence) {
                if (error.status === 401) {
                    clearAuthToken();
                    this.remoteStatus = 'unauthenticated';
                    this.remoteError = '';
                } else {
                    this.remoteStatus = 'error';
                    this.remoteError = error.message || 'Data keuangan gagal dimuat.';
                }
            }
            throw error;
        }
    },
    async mutate(operation, message) {
        await operation();
        this.close();
        try { await this.loadLive(); this.notify(message); }
        catch { this.notify('Perubahan tersimpan. Muat ulang untuk melihat data terbaru.'); }
    },
    categoryId(kind) {
        return this.remoteCategories.find(c=>c.kind===kind && c.is_preset)?.id || this.remoteCategories.find(c=>c.kind===kind)?.id;
    },
    accountId(nameOrId) {
        return this.accounts.find(a => a.id === nameOrId || a.name === nameOrId)?.id;
    },
    accountBalance(nameOrId) {
        return Number(this.accounts.find(a => a.id === nameOrId || a.name === nameOrId)?.balance || 0);
    },
    async loadTransactionsPage(page = 1, filters = {}) {
        const query = {
            period_id: this.activePeriod?.id,
            per_page: 25,
            page,
            ...(filters.type && filters.type !== 'all' ? { type: filters.type } : {}),
            ...(filters.search ? { search: filters.search } : {}),
        };
        const res = await api.transactions(query);
        this.transactions = asList(res).map(t => ({
            ...transactionFromResource(t),
            billId: this.bills.find(b => b.transactionId === t.id)?.id,
        }));
        this.txMeta = {
            current_page: Number(res.meta?.current_page || page),
            last_page: Number(res.meta?.last_page || 1),
            total: Number(res.meta?.total ?? this.transactions.length),
        };
    },
    async exportAllTransactions(filters = {}) {
        const rows = [];
        let page = 1;
        let last = 1;
        do {
            const res = await api.transactions({
                period_id: this.activePeriod?.id,
                per_page: 100,
                page,
                ...(filters.type && filters.type !== 'all' ? { type: filters.type } : {}),
                ...(filters.search ? { search: filters.search } : {}),
            });
            rows.push(...asList(res).map(t => transactionFromResource(t)));
            last = Number(res.meta?.last_page || 1);
            page++;
        } while (page <= last && page <= 1000);
        if (page <= last) {
            throw new Error('Data melebihi batas maksimum 100.000 baris. Gunakan filter atau pencarian untuk mempersempit hasil ekspor.');
        }
        return rows;
    },
    async loadCalendarRange(startDate, endDate) {
        const overlapping = this.remotePeriods.filter(p => startDate <= p.end && endDate >= p.start);
        const requests = overlapping.length
            ? overlapping.map(p => api.calendar({ period_id: p.id, start_date: startDate, end_date: endDate }))
            : [api.calendar({ start_date: startDate, end_date: endDate })];
        const responses = await Promise.all(requests);
        const merged = new Map();
        for (const res of responses) {
            for (const ev of (data(res).events || [])) {
                if (!merged.has(ev.id)) {
                    merged.set(ev.id, ev);
                }
            }
        }
        this.remoteEvents = Array.from(merged.values()).sort((a, b) => String(a.date).localeCompare(String(b.date)));
    },
    async selectPeriod(id) {
        this.periodOffset = 0;
        this.pinnedPeriodId = id;
        try { await this.loadLive(id); } catch { /* visible error state */ }
    },
    saveTransaction(row) {
        const payload = transactionToPayload({
            ...row,
            accountId: row.accountId || this.accountId(row.account),
            counterAccountId: row.counterAccountId || this.accountId(row.toAccount),
            categoryId: row.category === this.selected?.category ? (row.categoryId || this.categoryId(row.category)) : this.categoryId(row.category),
        });
        return this.mutate(() => row.id ? api.updateTransaction(row.id,payload) : api.createTransaction(payload), 'Transaksi berhasil disimpan');
    },
    deleteTransaction(id) { return this.mutate(()=>api.deleteTransaction(id),'Transaksi dihapus'); },
    saveBill(row) {
        return this.mutate(()=>api.createTemplate({
            title:row.name, amount:row.amount, budget_category_id:this.categoryId(row.category),
            financial_account_id: row.accountId || this.accountId(row.account), due_day:Number(row.due.slice(-2)),
            frequency:row.frequency, next_due_date:row.due,
        }), 'Tagihan ditambahkan');
    },
    payBill(row) { return this.mutate(()=>api.payBill(row.id,{ financial_account_id: row.accountId || this.accountId(row.account), paid_at:isoToday() }),'Pembayaran dicatat'); },
    saveGoal(row) {
        let body = { name:row.name, target_amount:row.target, target_date:row.date };
        if (row.imageFile) {
            body = new FormData();
            body.append('name', row.name);
            body.append('target_amount', String(row.target));
            if (row.date) body.append('target_date', row.date);
            body.append('image', row.imageFile);
            if (row.thumbnailFile) body.append('thumbnail', row.thumbnailFile);
        }
        return this.mutate(()=>api.createWishlist(body),'Wishlist ditambahkan');
    },
    updateGoal(goal,row) {
        let body = { name:row.name, target_amount:row.target, target_date:row.date };
        if (row.imageFile) {
            body = new FormData();
            body.append('name', row.name);
            body.append('target_amount', String(row.target));
            if (row.date) body.append('target_date', row.date);
            body.append('image', row.imageFile);
            if (row.thumbnailFile) body.append('thumbnail', row.thumbnailFile);
        }
        return this.mutate(()=>api.updateWishlist(goal.id, body),'Wishlist diperbarui');
    },
    contribute(goal, payload) {
        const amount = typeof payload === 'object' ? Number(payload.amount) : Number(payload);
        const accountId = typeof payload === 'object' ? (payload.accountId || this.accountId(payload.account)) : this.accounts[0]?.id;
        return this.mutate(() => api.contribute(goal.id, {
            amount,
            ...(accountId ? { financial_account_id: accountId } : {}),
            source: 'earmark',
            contributed_at: isoToday(),
        }), 'Kontribusi tabungan & transaksi dicatat');
    },
    saveAccount(row) {
        return this.mutate(()=>api.createAccount({ name:row.name, type:row.type.toLowerCase(), provider_name:row.provider || null, masked_number:row.suffix || null, opening_balance:row.opening }),'Akun ditambahkan');
    },
    saveAllocations(alloc) {
        const rows=categories.map(c=>{
            const id=this.categoryId(c.key);
            if(!id) throw new Error('Kategori anggaran belum tersedia.');
            const other=this.remoteAllocations.filter(a=>a.budget_category_id!==id && (a.category?.kind || this.remoteCategories.find(k=>k.id===a.budget_category_id)?.kind)===c.key).reduce((n,a)=>n+Number(a.planned_amount),0);
            if(alloc[c.key]<other) throw new Error('Alokasi kategori khusus melebihi total kelompok.');
            return {budget_category_id:id,planned_amount:alloc[c.key]-other};
        });
        return this.mutate(()=>api.applySimulation({confirmed:true,financial_period_id:this.activePeriod.id,allocations:rows}),'Pembagian keuangan disimpan');
    },
    saveProfile(row) {
        return this.mutate(()=>api.updateProfile({payday_day:row.payday}),'Profil keuangan diperbarui');
    },
};
