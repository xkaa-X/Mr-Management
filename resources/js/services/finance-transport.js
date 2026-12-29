import { backendUrl } from './backend-url.js';

// A replaceable transport keeps financial operations independent of the hosting environment.
const TOKEN_KEY = 'mr_management_token';

export function getAuthToken() {
    try {
        return typeof globalThis.localStorage !== 'undefined' ? globalThis.localStorage.getItem(TOKEN_KEY) : null;
    } catch {
        return null;
    }
}

export function setAuthToken(token) {
    try {
        if (typeof globalThis.localStorage !== 'undefined' && token) {
            globalThis.localStorage.setItem(TOKEN_KEY, token);
        }
    } catch { /* ignore storage errors */ }
}

export function clearAuthToken() {
    try {
        if (typeof globalThis.localStorage !== 'undefined') {
            globalThis.localStorage.removeItem(TOKEN_KEY);
        }
    } catch { /* ignore storage errors */ }
}

export async function financeRequest(method, path, { query = {}, body } = {}) {
    if (typeof globalThis.mrManagementRequest === 'function') {
        const result = await globalThis.mrManagementRequest(method, path, { query, body });
        if (result?.success === false) {
            throw new Error(Object.values(result.errors || {}).flat().find(Boolean) || result.message || 'Layanan keuangan belum tersedia.');
        }
        return result;
    }
    const url = new URL(backendUrl(path));
    for (const [key, value] of Object.entries(query || {})) {
        if (value !== undefined && value !== null && value !== '') url.searchParams.set(key, value);
    }
    const multipart = typeof FormData !== 'undefined' && body instanceof FormData;
    const token = getAuthToken();
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
            ...(!multipart && body !== undefined ? { 'Content-Type': 'application/json' } : {}),
        },
        ...(body !== undefined ? { body: multipart ? body : JSON.stringify(body) } : {}),
    });
    let result;
    try { result = await response.json(); }
    catch { throw new Error('Respons layanan tidak dapat dibaca.'); }
    if (response.status === 401) {
        clearAuthToken();
        const err = new Error(result.message || 'Sesi berakhir. Silakan masuk kembali.');
        err.status = 401;
        throw err;
    }
    if (!response.ok || result.success === false) {
        const first = Object.values(result.errors || {}).flat().find(Boolean);
        const err = new Error(first || result.message || 'Layanan keuangan belum tersedia.');
        err.status = response.status;
        throw err;
    }
    return result;
}
