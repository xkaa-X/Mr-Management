// A replaceable transport keeps financial operations independent of the hosting environment.
export async function financeRequest(method, path, { query = {}, body } = {}) {
    if (typeof globalThis.mrManagementRequest === 'function') {
        const result = await globalThis.mrManagementRequest(method, path, { query, body });
        if (result?.success === false) throw new Error(Object.values(result.errors || {}).flat().find(Boolean) || result.message || 'Layanan keuangan belum tersedia.');
        return result;
    }
    const url = new URL(path, globalThis.location.origin);
    for (const [key, value] of Object.entries(query || {})) {
        if (value !== undefined && value !== null && value !== '') url.searchParams.set(key, value);
    }
    const multipart = typeof FormData !== 'undefined' && body instanceof FormData;
    const response = await fetch(url, {
        method,
        headers: { Accept: 'application/json', ...(!multipart && body !== undefined ? { 'Content-Type': 'application/json' } : {}) },
        ...(body !== undefined ? { body: multipart ? body : JSON.stringify(body) } : {}),
    });
    let result;
    try { result = await response.json(); }
    catch { throw new Error('Respons layanan tidak dapat dibaca.'); }
    if (!response.ok || result.success === false) {
        const first = Object.values(result.errors || {}).flat().find(Boolean);
        throw new Error(first || result.message || 'Layanan keuangan belum tersedia.');
    }
    return result;
}
