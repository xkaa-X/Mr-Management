// Financial API operations. The caller supplies the application's request transport.
// Responses use the backend's { success, data, message, meta } envelope.
export function createFinanceApi(request) {
    const get = (path, query = {}) => request('GET', path, { query });
    const post = (path, body = {}) => request('POST', path, { body });
    const patch = (path, body) => request('PATCH', path, { body });
    const remove = path => request('DELETE', path, {});
    const idPath = (path, id) => `${path}/${encodeURIComponent(id)}`;
    return {
        register: body => post('/api/register', body),
        login: body => post('/api/login', body),
        logout: () => post('/api/logout', {}),
        profile: () => get('/api/financial-profile'),
        updateProfile: body => patch('/api/financial-profile', body),
        periods: () => get('/api/financial-periods'),
        activePeriod: () => get('/api/financial-periods/active'),
        createPeriod: body => post('/api/financial-periods', body),
        dashboard: periodId => get('/api/dashboard', periodId ? { period_id: periodId } : {}),
        accounts: () => get('/api/accounts', { only_active: 1 }),
        createAccount: body => post('/api/accounts', body),
        updateAccount: (id, body) => patch(idPath('/api/accounts', id), body),
        deleteAccount: id => remove(idPath('/api/accounts', id)),
        categories: () => get('/api/budget-categories'),
        createCategory: body => post('/api/budget-categories', body),
        allocations: periodId => get('/api/budget-allocations', { period_id: periodId }),
        createAllocation: body => post('/api/budget-allocations', body),
        updateAllocation: (id, body) => patch(idPath('/api/budget-allocations', id), body),
        deleteAllocation: id => remove(idPath('/api/budget-allocations', id)),
        simulate: body => post('/api/budget-simulator/simulate', body),
        applySimulation: body => post('/api/budget-simulator/apply', body),
        transactions: query => get('/api/transactions', query),
        transaction: id => get(idPath('/api/transactions', id)),
        createTransaction: body => post('/api/transactions', body),
        updateTransaction: (id, body) => patch(idPath('/api/transactions', id), body),
        deleteTransaction: id => remove(idPath('/api/transactions', id)),
        templates: () => get('/api/recurring-expenses'),
        createTemplate: body => post('/api/recurring-expenses', body),
        updateTemplate: (id, body) => patch(idPath('/api/recurring-expenses', id), body),
        deleteTemplate: id => remove(idPath('/api/recurring-expenses', id)),
        bills: periodId => get('/api/scheduled-expenses', { period_id: periodId }),
        generateBills: periodId => post('/api/scheduled-expenses/generate', { period_id: periodId }),
        payBill: (id, body) => post(idPath('/api/scheduled-expenses', id) + '/pay', body),
        cancelBill: id => post(idPath('/api/scheduled-expenses', id) + '/cancel'),
        wishlists: () => get('/api/wishlists'),
        wishlist: id => get(idPath('/api/wishlists', id)),
        createWishlist: body => post('/api/wishlists', body),
        updateWishlist: (id, body) => {
            if (typeof FormData !== 'undefined' && body instanceof FormData) {
                body.append('_method', 'PATCH');
                return post(idPath('/api/wishlists', id), body);
            }
            return patch(idPath('/api/wishlists', id), body);
        },
        deleteWishlist: id => remove(idPath('/api/wishlists', id)),
        contribute: (id, body) => post(idPath('/api/wishlists', id) + '/contributions', body),
        calendar: query => get('/api/calendar', query),
        previewCsv: file => post('/api/imports/csv/preview', file),
        importCsv: form => post('/api/imports/csv', form),
        importStatus: id => get(idPath('/api/imports', id)),
    };
}

export function transactionFromResource(row) {
    return {
        id: row.id,
        name: row.description,
        amount: Number(row.amount),
        type: row.type,
        date: row.transaction_at,
        account: row.account?.name ?? '',
        accountId: row.financial_account_id,
        toAccount: row.counter_account?.name ?? '',
        counterAccountId: row.counter_account_id,
        category: row.category?.kind ?? '',
        categoryId: row.budget_category_id,
        originalId: row.original_transaction_id,
        status: row.status,
    };
}

export function transactionToPayload(row) {
    return {
        financial_account_id: row.accountId,
        ...(row.type === 'transfer' ? { counter_account_id: row.counterAccountId } : {}),
        ...(row.type === 'expense' ? { budget_category_id: row.categoryId } : {}),
        ...(row.type === 'refund' ? { original_transaction_id: row.originalId } : {}),
        type: row.type,
        ...(row.status ? { status:row.status } : {}),
        amount: Number(row.amount),
        description: row.name,
        transaction_at: row.date,
    };
}
