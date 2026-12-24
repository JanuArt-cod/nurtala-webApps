import { LOCAL_STORES, isIndexedDbSupported, runLocalTransaction } from '@/Services/indexeddb/db';
import { clampHijriOffset } from '@/Services/worship/worshipUtils';

const WORSHIP_PREFS_KEY = 'worship_prefs';

export const DEFAULT_WORSHIP_PREFS = Object.freeze({
    prayer_region: null,
    imsakiyah_region: null,
    hijri_offset_days: 0,
    updated_at: null,
});

function sanitizeRegion(region) {
    if (!region || typeof region !== 'object') return null;
    const province = typeof region.province === 'string' ? region.province.trim() : '';
    const regency = typeof region.regency === 'string' ? region.regency.trim() : '';

    if (!province || !regency || province.length > 120 || regency.length > 120) {
        return null;
    }

    return { province, regency };
}

function normalizePrefs(raw) {
    if (!raw || typeof raw !== 'object') {
        return { ...DEFAULT_WORSHIP_PREFS };
    }

    return {
        prayer_region: sanitizeRegion(raw.prayer_region),
        imsakiyah_region: sanitizeRegion(raw.imsakiyah_region),
        hijri_offset_days: clampHijriOffset(raw.hijri_offset_days),
        updated_at: typeof raw.updated_at === 'string' ? raw.updated_at : null,
    };
}

export async function loadWorshipPrefs() {
    if (!isIndexedDbSupported()) {
        return { ...DEFAULT_WORSHIP_PREFS };
    }

    const row = await runLocalTransaction(LOCAL_STORES.preferences, 'readonly', (store) =>
        store.get(WORSHIP_PREFS_KEY),
    );

    return normalizePrefs(row?.value);
}

export async function saveWorshipPrefs(partial) {
    const current = await loadWorshipPrefs().catch(() => ({ ...DEFAULT_WORSHIP_PREFS }));
    const next = normalizePrefs({
        ...current,
        ...partial,
        updated_at: new Date().toISOString(),
    });

    await runLocalTransaction(LOCAL_STORES.preferences, 'readwrite', (store) => {
        store.put({ key: WORSHIP_PREFS_KEY, value: next });
    });

    return next;
}

export async function clearWorshipPrefs() {
    if (!isIndexedDbSupported()) return;

    await runLocalTransaction(LOCAL_STORES.preferences, 'readwrite', (store) => {
        store.delete(WORSHIP_PREFS_KEY);
    });
}