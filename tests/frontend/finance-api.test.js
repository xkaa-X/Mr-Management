import test from 'node:test';
import assert from 'node:assert/strict';
import { createFinanceApi, transactionFromResource, transactionToPayload } from '../../resources/js/services/finance-api.js';

test('financial operations preserve period and resource identifiers', async () => {
    const calls = [];
    const api = createFinanceApi(async (...args) => { calls.push(args); return { success: true, data: [] }; });
    await api.dashboard(4);
    await api.payBill(8, { financial_account_id: 2 });
    await api.contribute(3, { amount: 10000, source: 'earmark' });
    assert.deepEqual(calls, [
        ['GET', '/api/dashboard', { query: { period_id: 4 } }],
        ['POST', '/api/scheduled-expenses/8/pay', { body: { financial_account_id: 2 } }],
        ['POST', '/api/wishlists/3/contributions', { body: { amount: 10000, source: 'earmark' } }],
    ]);
});

test('transaction resource and form fields map to backend names', () => {
    const row = transactionFromResource({
        id: 4, description: 'Makan', amount: 25000, type: 'expense',
        transaction_at: '2026-12-21', financial_account_id: 2, budget_category_id: 3,
        account: { name: 'Tunai' }, category: { kind: 'needs' }, status: 'confirmed',
    });
    assert.equal(row.name, 'Makan');
    assert.equal(row.category, 'needs');
    assert.deepEqual(transactionToPayload(row), {
        financial_account_id: 2, budget_category_id: 3, type: 'expense', status: 'confirmed',
        amount: 25000, description: 'Makan', transaction_at: '2026-12-21',
    });
});
