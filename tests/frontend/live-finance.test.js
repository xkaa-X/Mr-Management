import test from 'node:test';
import assert from 'node:assert/strict';
import { createPinia, setActivePinia } from 'pinia';
import { useFinance } from '../../resources/js/store.js';
import { liveActions } from '../../resources/js/live-finance.js';
import { createFixtureTransport } from './fixtures/finance-fixture.js';

test('live workspace loads server values and submits mapped transactions', async () => {
    const transport=createFixtureTransport();
    globalThis.mrManagementRequest=transport;
    setActivePinia(createPinia());
    const store=useFinance();
    store.liveMode=true;
    Object.assign(store,liveActions);
    try {
        await store.loadLive();
        assert.equal(store.remoteStatus,'ready');
        assert.equal(store.profile.name,'Demo');
        assert.equal(store.income,1000000);
        assert.equal(store.accounts[0].name,'Tunai');
        await store.saveTransaction({name:'Makan',type:'expense',amount:25000,date:'2026-12-02',account:'Tunai',category:'needs'});
        const call=transport.calls.find(c=>c.method==='POST' && c.path==='/api/transactions');
        assert.equal(call.body.financial_account_id,1);
        assert.equal(call.body.budget_category_id,1);
        assert.equal(store.transactions.length,2);
    } finally {
        clearTimeout(store._toastTimer);
        delete globalThis.mrManagementRequest;
    }
});

test('live load exposes an error instead of falling back to demo data', async () => {
    globalThis.mrManagementRequest=async()=>{throw new Error('Layanan tidak tersedia');};
    setActivePinia(createPinia());
    const store=useFinance(); store.liveMode=true; Object.assign(store,liveActions);
    try {
        await assert.rejects(store.loadLive(),/Layanan tidak tersedia/);
        assert.equal(store.remoteStatus,'error');
        assert.equal(store.remoteError,'Layanan tidak tersedia');
    } finally { delete globalThis.mrManagementRequest; }
});

test('exportAllTransactions fetches all pages and loadCalendarRange merges overlapping periods', async () => {
    globalThis.mrManagementRequest = async (method, path, { query } = {}) => {
        if (path === '/api/transactions') {
            const p = Number(query.page || 1);
            return {
                success: true,
                data: [{ id: p, description: 'Tx ' + p, amount: p * 10000, type: 'expense', transaction_at: '2026-12-0' + p, status: 'confirmed' }],
                meta: { current_page: p, last_page: 2, total: 2 },
            };
        }
        if (path === '/api/calendar') {
            const pid = Number(query.period_id);
            return {
                success: true,
                data: {
                    events: [
                        { id: 'shared-1', title: 'Gajian', date: '2026-11-25', marker: 'planned', amount: null },
                        { id: 'ev-' + pid, title: 'Tagihan ' + pid, date: '2026-12-05', marker: 'planned', amount: 50000 },
                    ],
                },
            };
        }
        return { success: true, data: {} };
    };
    setActivePinia(createPinia());
    const store = useFinance();
    store.liveMode = true;
    Object.assign(store, liveActions);
    store.activePeriod = { id: 1, start: '2026-11-25', end: '2026-12-24' };
    store.remotePeriods = [
        { id: 1, start: '2026-11-25', end: '2026-12-24' },
        { id: 2, start: '2026-12-25', end: '2027-01-24' },
    ];
    try {
        const exported = await store.exportAllTransactions({ type: 'all', search: '' });
        assert.equal(exported.length, 2);
        assert.equal(exported[1].name, 'Tx 2');

        await store.loadCalendarRange('2026-12-01', '2026-12-31');
        assert.equal(store.remoteEvents.length, 3);

        // If one overlapping period request fails, loadCalendarRange rejects clearly
        globalThis.mrManagementRequest = async (method, path, { query } = {}) => {
            if (path === '/api/calendar' && Number(query.period_id) === 2) {
                throw new Error('Gagal memuat periode 2');
            }
            return { success: true, data: { events: [] } };
        };
        await assert.rejects(store.loadCalendarRange('2026-12-01', '2026-12-31'), /Gagal memuat periode 2/);
    } finally {
        delete globalThis.mrManagementRequest;
    }
});
