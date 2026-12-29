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
export const accountProviders = [
    // Bank Nasional & BUMN / Swasta Indonesia
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank BCA' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank BRI' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Mandiri' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank BNI' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Syariah Indonesia (BSI)' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank BTN' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'CIMB Niaga' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Danamon' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Permata' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'OCBC Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Panin' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Maybank Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Mega' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Mega Syariah' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'KB Bank (Bukopin)' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Sinarmas' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Muamalat' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank BCA Syariah' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank BTPN / Jenius' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank DBS Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'HSBC Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'UOB Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Standard Chartered Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Mayapada' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Artha Graha' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Ina Perdana' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Sahabat Sampoerna' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Ganesha' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Victoria' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Nobu Bank' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Mestika' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Maspion' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Woori Saudara' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Shinhan Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Hana Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank IBK Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank JTrust Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Bumi Arta' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Index Selindo' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Capital Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Oke Indonesia' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank MNC Internasional' },
    { group: 'Bank Indonesia', type: 'Bank', name: 'Bank Amar Indonesia' },
    // Bank Digital Indonesia
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'SeaBank Indonesia' },
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'Bank Jago' },
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'blu by BCA Digital' },
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'Bank Neo Commerce (BNC)' },
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'Allo Bank' },
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'Bank Raya Indonesia' },
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'Bank Aladin Syariah' },
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'Krom Bank Indonesia' },
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'Superbank' },
    { group: 'Bank Digital Indonesia', type: 'Bank', name: 'HIBANK' },
    // Bank Pembangunan Daerah (BPD) Indonesia
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank DKI' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank BJB' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank BJB Syariah' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Jateng' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Jatim' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank BPD DIY' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank BPD Bali' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Aceh Syariah' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Sumut' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Nagari (Sumbar)' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Riau Kepri Syariah' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Jambi' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Sumsel Babel' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Bengkulu' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Lampung' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Banten' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Kalbar' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Kalteng' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Kalsel' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Kaltimtara' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Sulselbar' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank SulutGo' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Sulteng' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Sultra' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank NTB Syariah' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank NTT' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Maluku Malut' },
    { group: 'Bank Daerah (BPD)', type: 'Bank', name: 'Bank Papua' },
    // E-Wallet Indonesia
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'DANA' },
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'GoPay' },
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'OVO' },
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'ShopeePay' },
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'LinkAja' },
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'AstraPay' },
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'i.saku' },
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'Sakuku' },
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'DOKU' },
    { group: 'E-Wallet Indonesia', type: 'E-wallet', name: 'MotionPay' },
    // E-Wallet Internasional
    { group: 'E-Wallet Internasional', type: 'E-wallet', name: 'PayPal' },
    // Tunai
    { group: 'Tunai', type: 'Cash', name: 'Tunai' },
];
export function parseRupiahStrict(raw) {
    const text = String(raw ?? '').trim();
    if (text === '') return { ok: true, value: '' };
    if (text.includes('-')) return { ok: false, error: 'Nominal tidak boleh negatif.' };
    if (text.includes(',')) {
        return { ok: false, error: 'Gunakan bilangan bulat rupiah tanpa desimal.' };
    }
    const stripped = text.replace(/\./g, '');
    if (stripped === '') return { ok: true, value: '' };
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
export const today = (timeZone = 'Asia/Jakarta') => new Intl.DateTimeFormat('en-CA', { timeZone: timeZone || 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date()).reduce((a,p) => (a[p.type] = p.value,a), {});
export function isoToday(timeZone = 'Asia/Jakarta') { const d = today(timeZone); return `${d.year}-${d.month}-${d.day}`; }
export function createImageThumbnail(file, maxWidth = 480) {
    if (typeof document === 'undefined' || typeof createImageBitmap !== 'function') return Promise.resolve(null);
    return createImageBitmap(file).then(bitmap => {
        const scale = Math.min(1, maxWidth / Math.max(1, bitmap.width));
        const width = Math.max(1, Math.round(bitmap.width * scale));
        const height = Math.max(1, Math.round(bitmap.height * scale));
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) { bitmap.close?.(); return null; }
        ctx.drawImage(bitmap, 0, 0, width, height);
        bitmap.close?.();
        return new Promise(resolve => {
            canvas.toBlob(blob => {
                if (!blob) return resolve(null);
                resolve(new File([blob], 'thumb.webp', { type: 'image/webp' }));
            }, 'image/webp', 0.82);
        });
    }).catch(() => null);
}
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
