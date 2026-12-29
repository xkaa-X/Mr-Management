// Laravel and the standalone frontend may be hosted at different origins.
export function backendUrl(path, origin = import.meta.env?.VITE_API_BASE_URL || globalThis.location?.origin) {
    return origin ? new URL(path, origin).href : path;
}

export function backendAssetUrl(path) {
    return path ? backendUrl(path) : null;
}
