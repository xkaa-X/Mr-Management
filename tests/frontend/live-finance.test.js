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
