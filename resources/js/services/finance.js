// API integration points. Replace the demo adapter with the Laravel API adapter
// when the backend contract is available. All amounts are integer rupiah.
export const categories = [
    { key: 'needs', label: 'Kebutuhan Pokok', short: 'Kebutuhan', color: '#35a994', icon: 'House' },
    { key: 'wants', label: 'Keinginan', short: 'Keinginan', color: '#9270df', icon: 'Heart' },
    { key: 'savings', label: 'Tabungan', short: 'Tabungan', color: '#6488ed', icon: 'PiggyBank' },
    { key: 'reserve', label: 'Dana Cadangan', short: 'Cadangan', color: '#e6a04e', icon: 'Shield' },
];
export const money = n => 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(Number(n) || 0));
export const formatDots = n => {
    const digits = String(n ?? '').replace(/\D/g, '');
    if (!digits) return '';
    return Number(digits).toLocaleString('id-ID');
};
export const parseDots = value => {
    const digits = String(value ?? '').replace(/\D/g, '');
    return digits ? Number(digits) : 0;
};
export function parseRupiahStrict(raw) {
    const text = String(raw ?? '').trim();
    if (text === '') return { ok: true, value: '' };
    if (text.includes('-')) return { ok: false, error: 'Nominal tidak boleh negatif.' };
    if (text.includes(',') || /\.\d{1,2}$/.test(text.replace(/\.\d{3}/g, ''))) {
        return { ok: false, error: 'Gunakan bilangan bulat rupiah tanpa desimal.' };
    }
    const stripped = text.replace(/\./g, '');
    if (!/^\d+$/.test(stripped)) {
        return { ok: false, error: 'Masukkan hanya angka rupiah yang valid.' };
    }
    const num = Number(stripped);
    if (!Number.isSafeInteger(num)) {
        return { ok: false, error: 'Nominal melebihi batas maksimum.' };
    }
    return { ok: true, value: num };
}
export const dateLabel = (value, options = { day: 'numeric', month: 'short', year: 'numeric' }) =>
    value && !Number.isNaN(Date.parse(value)) ? new Intl.DateTimeFormat('id-ID', options).format(new Date(value + 'T12:00:00')) : '—';
export const today = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date()).reduce((a,p) => (a[p.type] = p.value,a), {});
export function isoToday() { const d = today(); return `${d.year}-${d.month}-${d.day}`; }
export function shiftDate(date, days) {
    const d = new Date(date + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + days); return d.toISOString().slice(0,10);
}
export function periodFor(date, payday = 25) {
    const d = new Date(date + 'T12:00:00Z');
    const at = (y,m) => new Date(Date.UTC(y,m,Math.min(payday, new Date(Date.UTC(y,m+1,0)).getUTCDate()),12));
    let start = at(d.getUTCFullYear(), d.getUTCMonth());
    if (d < start) start = at(d.getUTCFullYear(),d.getUTCMonth()-1);
    const next = at(start.getUTCFullYear(), start.getUTCMonth()+1);
    return { start: start.toISOString().slice(0,10), end: shiftDate(next.toISOString().slice(0,10),-1) };
}
// Future API mapping (see FRONTEND_API.md). No requests are made in demo mode.
export const endpoints = {
    profile: '/api/user', periods: '/api/financial-periods', allocations: '/api/budget-allocations',
    transactions: '/api/transactions', bills: '/api/recurring-expenses', goals: '/api/wishlists',
    accounts: '/api/accounts', dashboard: '/api/dashboard', import: '/api/imports/csv',
};
