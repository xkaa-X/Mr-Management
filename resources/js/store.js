import { defineStore } from 'pinia';
import { categories, isoToday, periodFor, shiftDate } from './services/finance.js';
import { liveActions } from './live-finance.js';
import { getAuthToken } from './services/finance-transport.js';
export const liveMode = import.meta.env?.VITE_FINANCE_MODE === 'demo'
    ? false
    : import.meta.env?.VITE_FINANCE_MODE === 'live' || Boolean(import.meta.env?.PROD);

const now = isoToday();
const current = periodFor(now, 25);
const within = n => [shiftDate(current.start,n), now].sort()[0];
const seed = [
    ['Sewa kos', 1500000, 'needs', 0, 'Bank BCA'],
    ['Belanja bulanan', 425000, 'needs', 2, 'Bank BCA'],
    ['Makan siang', 35000, 'needs', 3, 'DANA'],
    ['Transportasi', 45000, 'needs', 4, 'DANA'],
    ['Internet rumah', 300000, 'needs', 5, 'Bank BCA'],
    ['Listrik', 250000, 'needs', 7, 'Bank BCA'],
    ['Makan malam', 75000, 'needs', 9, 'DANA'],
    ['Belanja bahan makanan', 300000, 'needs', 12, 'Bank BCA'],
    ['Transportasi harian', 100000, 'needs', 15, 'DANA'],
    ['Makan & minum', 215000, 'needs', 19, 'DANA'],
    ['Kopi susu', 28000, 'wants', 2, 'DANA'],
    ['Streaming', 69000, 'wants', 4, 'Bank BCA'],
    ['Belanja fashion', 350000, 'wants', 8, 'Bank BCA'],
    ['Nonton film', 85000, 'wants', 13, 'DANA'],
    ['Makan di luar', 163000, 'wants', 17, 'DANA'],
];
const id = () => globalThis.crypto?.randomUUID?.() || Math.random().toString(36).slice(2);
export const useFinance = defineStore('finance', {
    state: () => ({
        profile: { name: 'Kaa', email: 'kaa@example.com', payday: 25, currency: 'IDR', timezone: 'Asia/Jakarta' },
        theme: 'light', activePeriod: current, periodOffset: 0, allocationsByPeriod: {},
        allocations: { needs: 5000000, wants: 1500000, savings: 2000000, reserve: 1500000 },
        transactions: [
            { id: 'salary', name: 'Gaji bulanan', amount: 8000000, type: 'income', category: 'income', date: current.start, account: 'Bank BCA', status: 'confirmed' },
            { id: 'freelance', name: 'Proyek freelance', amount: 1200000, type: 'income', category: 'income', date: within(12), account: 'Bank BCA', status: 'confirmed' },
            { id: 'bonus', name: 'Bonus proyek', amount: 800000, type: 'income', category: 'income', date: within(21), account: 'Bank BCA', status: 'confirmed' },
            ...seed.map(([name,amount,category,day,account],i) => ({ id: 'seed-'+i, name, amount, category, date: within(day), account, type: 'expense', status: 'confirmed' })),
        ],
        accounts: [
            { id: 'bca', name: 'Bank BCA', type: 'Bank', suffix: '1234', opening: 3200000 },
            { id: 'dana', name: 'DANA', type: 'E-wallet', suffix: '5678', opening: 420000 },
            { id: 'cash', name: 'Tunai', type: 'Cash', suffix: '', opening: 150000 },
        ],
        bills: [
            { id: 'internet', name: 'Internet rumah', amount: 300000, category: 'needs', due: shiftDate(now,3), status: 'planned', account: 'Bank BCA' },
            { id: 'rent', name: 'Sewa kos', amount: 1500000, category: 'needs', due: shiftDate(now,7), status: 'planned', account: 'Bank BCA' },
            { id: 'stream', name: 'Streaming', amount: 69000, category: 'wants', due: shiftDate(now,10), status: 'planned', account: 'Bank BCA' },
        ],
        templates: [],
        goals: [
            { id: 'phone', name: 'iPhone baru', target: 6000000, saved: 2000000, date: shiftDate(now,120), icon: 'Smartphone', contributions: [] },
            { id: 'laptop', name: 'Laptop kerja', target: 12000000, saved: 1500000, date: shiftDate(now,240), icon: 'Laptop', contributions: [] },
        ],
        toast: '', modal: '', selected: null,
        liveMode, remoteStatus: liveMode ? (getAuthToken() ? 'loading' : 'unauthenticated') : 'demo', remoteError:'',
        loadSequence:0, pinnedPeriodId:null, remotePeriods:[], remoteCategories:[], remoteAllocations:[], remoteSummary:{}, remoteEvents:[],
        txMeta: { current_page: 1, last_page: 1, total: 0 }, txFilters: { type: 'all', search: '' }, lastSyncedAt: '',
        ...(liveMode ? {
            profile:{name:'Pengguna',email:'',payday:25,currency:'IDR',timezone:'Asia/Jakarta'},
            activePeriod:{id:null,start:current.start,end:current.end}, allocations:{needs:0,wants:0,savings:0,reserve:0},
            transactions:[], accounts:[], bills:[], templates:[], goals:[],
        } : {}),
    }),
    getters: {
        periodTransactions: s => s.transactions.filter(t => t.date >= s.activePeriod.start && t.date <= s.activePeriod.end && t.status === 'confirmed'),
        income() { if(this.liveMode) return Number(this.remoteSummary.monthly_income || 0); return this.periodTransactions.filter(t => t.type === 'income').reduce((a,t) => a+t.amount,0); },
        expense() { if(this.liveMode) return Number(this.remoteSummary.total_expenses || 0); return this.periodTransactions.reduce((a,t) => a+(t.type === 'expense' ? t.amount : t.type === 'refund' ? -t.amount : 0),0); },
        allocated: s => s.liveMode ? Number(s.remoteSummary.allocated_budget || 0) : Object.values(s.allocations).reduce((a,b) => a+b,0),
        categorySpend() {
            if (this.liveMode && Array.isArray(this.remoteSummary.category_breakdown)) {
                const map = Object.fromEntries(categories.map(c => [c.key, 0]));
                for (const row of this.remoteSummary.category_breakdown) {
                    if (row.kind && map[row.kind] !== undefined) {
                        map[row.kind] += Number(row.actual_amount || 0);
                    }
                }
                const categorizedSum = Object.values(map).reduce((a, b) => a + b, 0);
                map.uncategorized = Math.max(0, Number(this.remoteSummary.total_expenses || 0) - categorizedSum);
                return map;
            }
            const map = Object.fromEntries(categories.map(c => [c.key, this.periodTransactions.reduce((a, t) => a + (t.category === c.key ? t.type === 'expense' ? t.amount : t.type === 'refund' ? -t.amount : 0 : 0), 0)]));
            map.uncategorized = this.periodTransactions.reduce((a, t) => a + (!categories.some(c => c.key === t.category) ? (t.type === 'expense' ? t.amount : t.type === 'refund' ? -t.amount : 0) : 0), 0);
            return map;
        },
        balance() { if(this.liveMode) return Number(this.remoteSummary.total_balance || 0); return this.accounts.reduce((a,acc) => a+this.accountBalance(acc.name),0); },
        upcoming: s => s.bills.filter(b => b.status === 'planned' || b.status === 'overdue').sort((a,b) => a.due.localeCompare(b.due)),
    },
    actions: {
        notify(message) { this.toast = message; clearTimeout(this._toastTimer); this._toastTimer = setTimeout(() => { this.toast = ''; },3500); },
        open(modal, selected = null) { this.selected = selected; this.modal = modal; },
        openTransaction(t) {
            const linked=t.billId || this.transactions.some(r=>r.type==='refund' && r.originalId===t.id);
            this.open(linked?'detail':'transaction',t);
        },
        close() { this.modal = ''; this.selected = null; },
        accountBalance(nameOrId) {
            const acc = this.accounts.find(a => a.id === nameOrId || a.name === nameOrId);
            if (this.liveMode && acc && acc.balance !== undefined) return Number(acc.balance || 0);
            const opening = acc?.opening || 0;
            const matchName = acc?.name ?? nameOrId;
            return opening + this.transactions.filter(t => t.status === 'confirmed').reduce((a,t) => {
                if (t.type === 'transfer') return a+((t.accountId === acc?.id || t.account === matchName) ? -t.amount : 0)+((t.counterAccountId === acc?.id || t.toAccount === matchName) ? t.amount : 0);
                return a+((t.accountId === acc?.id || t.account === matchName) ? (t.type === 'expense' ? -t.amount : t.amount) : 0);
            },0);
        },
        setPeriod(offset) {
            this.periodOffset = offset;
            this.allocationsByPeriod[this.activePeriod.start] = { ...this.allocations };
            let p = periodFor(isoToday(),this.profile.payday);
            if (offset < 0) for (let i=0;i>offset;i--) p = periodFor(shiftDate(p.start,-1),this.profile.payday);
            if (offset > 0) for (let i=0;i<offset;i++) p = periodFor(shiftDate(p.end,1),this.profile.payday);
            this.activePeriod = p;
            this.allocations = { ...(this.allocationsByPeriod[p.start] || { needs:0,wants:0,savings:0,reserve:0 }) };
            this.generateBills(p);
        },
        saveTransaction(data) {
            if (data.id) Object.assign(this.transactions.find(t => t.id === data.id),data);
            else this.transactions.push({ ...data, id: id(), status: data.status || 'confirmed' });
            this.close(); this.notify('Transaksi berhasil disimpan');
        },
        importTransactions(rows) {
            for(const row of rows) this.transactions.push({...row,id:id(),status:'confirmed'});
        },
        deleteTransaction(key) { this.transactions = this.transactions.filter(t => t.id !== key); this.close(); this.notify('Transaksi dihapus'); },
        saveBill(data) {
            const template = { ...data, id: id() };
            this.templates.push(template);
            this.bills.push({ ...data, id: id(), templateId:template.id, status:'planned' });
            this.generateBills(this.activePeriod);
            this.close(); this.notify('Tagihan ditambahkan');
        },
        generateBills(period) {
            for (const t of this.templates) {
                for (let i=0;i<1200;i++) {
                    let due;
                    if (t.frequency==='weekly') due=shiftDate(t.due,i*7);
                    else {
                        const d=new Date(t.due+'T12:00:00Z');
                        const day=d.getUTCDate();
                        d.setUTCDate(1); d.setUTCMonth(d.getUTCMonth()+i);
                        d.setUTCDate(Math.min(day,new Date(Date.UTC(d.getUTCFullYear(),d.getUTCMonth()+1,0)).getUTCDate()));
                        due=d.toISOString().slice(0,10);
                    }
                    if (due>period.end) break;
                    if (due>=period.start && !this.bills.some(b=>b.templateId===t.id && b.due===due))
                        this.bills.push({ ...t, id:id(), templateId:t.id, due, status:'planned' });
                }
            }
        },
        payBill(b) {
            if (b.status === 'paid') return;
            const tid = id();
            this.transactions.push({ id: tid, name: b.name, amount: b.amount, category: b.category, type: 'expense', account: b.account, date: isoToday(), status: 'confirmed', billId: b.id });
            b.status = 'paid'; b.transactionId = tid; this.close(); this.notify('Tagihan ditandai lunas dan dicatat sebagai transaksi');
        },
        updateGoal(goal,data) { Object.assign(goal,{ ...data, ...(data.imagePreview ? { imageUrl: data.imagePreview } : {}) }); this.close(); this.notify('Wishlist diperbarui'); },
        saveGoal(data) { this.goals.push({ ...data, id: id(), saved: 0, imageUrl: data.imagePreview || null, icon: 'Target', contributions: [] }); this.close(); this.notify('Wishlist ditambahkan'); },
        contribute(goal,payload) {
            const amount = typeof payload === 'object' ? Number(payload.amount) : Number(payload);
            const account = (typeof payload === 'object' && payload.account) ? payload.account : (this.accounts[0]?.name || 'Tunai');
            goal.saved += amount;
            goal.contributions.push({ amount, date: isoToday() });
            this.transactions.push({ id: id(), name: 'Tabungan Wishlist: ' + goal.name, amount, type: 'expense', category: 'savings', date: isoToday(), account, status: 'confirmed' });
            this.close(); this.notify('Kontribusi tabungan & transaksi dicatat');
        },
        saveAccount(data) { this.accounts.push({ ...data, id: id() }); this.close(); this.notify('Akun ditambahkan'); },
        ...(liveMode ? liveActions : {}),
    },
});
