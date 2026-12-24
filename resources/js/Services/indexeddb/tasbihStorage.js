import { LOCAL_STORES, isIndexedDbSupported, runLocalTransaction } from '@/Services/indexeddb/db';
import {
    CUSTOM_PRESET_ID,
    DEFAULT_PRESET_ID,
    MAX_SAVED_SESSIONS,
    ZIKIR_PRESETS,
    clampNonNegativeInt,
    clampTarget,
    sanitizeCustomZikir,
    sanitizeText,
} from '@/Services/tasbih/tasbihConfig';

const TASBIH_STATE_KEY = 'tasbih_state';
const TASBIH_ACTIVITY_TYPE = 'tasbih_session';

export const DEFAULT_TASBIH_STATE = Object.freeze({
    active_preset_id: DEFAULT_PRESET_ID,
    custom_zikir: null,
    target: 100,
    round: 1,
    count: 0,
    total_taps: 0,
    elapsed_seconds: 0,
    vibration_enabled: false,
    updated_at: null,
});

function createSessionId() {
    const rand = typeof crypto !== 'undefined' && crypto.randomUUID
        ? crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
    return `tasbih_${rand}`;
}

function normalizePresetId(id, customZikir) {
    if (id === CUSTOM_PRESET_ID && customZikir) return CUSTOM_PRESET_ID;
    if (ZIKIR_PRESETS.some((item) => item.id === id)) return id;
    return DEFAULT_PRESET_ID;
}

export function normalizeTasbihState(raw) {
    if (!raw || typeof raw !== 'object') {
        return { ...DEFAULT_TASBIH_STATE };
    }

    const customZikir = sanitizeCustomZikir(raw.custom_zikir);
    const activePresetId = normalizePresetId(raw.active_preset_id, customZikir);
    const target = raw.target === undefined ? 100 : clampTarget(raw.target);
    const round = Math.max(1, clampNonNegativeInt(raw.round, 99999));
    const count = clampNonNegativeInt(raw.count);
    const totalTaps = Math.max(count, clampNonNegativeInt(raw.total_taps));
    const elapsedSeconds = clampNonNegativeInt(raw.elapsed_seconds, 864000);

    return {
        active_preset_id: activePresetId,
        custom_zikir: customZikir,
        target,
        round,
        count,
        total_taps: totalTaps,
        elapsed_seconds: elapsedSeconds,
        vibration_enabled: Boolean(raw.vibration_enabled),
        updated_at: typeof raw.updated_at === 'string' ? raw.updated_at : null,
    };
}

function normalizeSessionRow(row) {
    if (!row || typeof row !== 'object' || row.activity_type !== TASBIH_ACTIVITY_TYPE) {
        return null;
    }

    const meta = row.meta && typeof row.meta === 'object' ? row.meta : {};
    const id = typeof row.id === 'string' && row.id.startsWith('tasbih_') ? row.id : '';
    if (!id) return null;

    return {
        id,
        occurred_at: typeof row.occurred_at === 'string' ? row.occurred_at : '',
        amount: clampNonNegativeInt(row.amount),
        preset_id: sanitizeText(meta.preset_id, 60),
        title: sanitizeText(meta.title, 80) || 'Zikir',
        arabic: sanitizeText(meta.arabic, 200),
        transliteration: sanitizeText(meta.transliteration, 80),
        target: clampTarget(meta.target),
        round: Math.max(1, clampNonNegativeInt(meta.round, 99999)),
        current_count: clampNonNegativeInt(meta.current_count),
        completed_rounds: clampNonNegativeInt(meta.completed_rounds, 99999),
        duration_seconds: clampNonNegativeInt(meta.duration_seconds, 864000),
    };
}

export async function loadTasbihState() {
    if (!isIndexedDbSupported()) {
        return { supported: false, state: { ...DEFAULT_TASBIH_STATE } };
    }

    const row = await runLocalTransaction(LOCAL_STORES.preferences, 'readonly', (store) =>
        store.get(TASBIH_STATE_KEY),
    );

    return {
        supported: true,
        state: normalizeTasbihState(row?.value),
    };
}

export async function saveTasbihState(partial) {
    if (!isIndexedDbSupported()) {
        throw new Error('Penyimpanan lokal IndexedDB tidak didukung di browser ini.');
    }

    const next = normalizeTasbihState({
        ...partial,
        updated_at: new Date().toISOString(),
    });

    await runLocalTransaction(LOCAL_STORES.preferences, 'readwrite', (store) => {
        store.put({ key: TASBIH_STATE_KEY, value: next });
    });

    return next;
}

export async function loadTasbihSessions(limit = MAX_SAVED_SESSIONS) {
    if (!isIndexedDbSupported()) {
        return { supported: false, sessions: [] };
    }

    const rows = await runLocalTransaction(LOCAL_STORES.localActivity, 'readonly', (store) =>
        store.getAll(),
    );

    const sessions = (Array.isArray(rows) ? rows : [])
        .map(normalizeSessionRow)
        .filter(Boolean)
        .sort((a, b) => String(b.occurred_at).localeCompare(String(a.occurred_at)))
        .slice(0, limit);

    return { supported: true, sessions };
}

/**
 * Menyimpan snapshot sesi tasbih ke local_activity.
 * Sengaja tidak menulis `local_date` agar tidak memengaruhi streak modul Belajar Al-Qur'an.
 */
export async function saveTasbihSession(snapshot) {
    if (!isIndexedDbSupported()) {
        throw new Error('Penyimpanan lokal tidak tersedia pada browser ini.');
    }

    const amount = clampNonNegativeInt(snapshot?.totalTaps);
    if (amount <= 0) {
        throw new Error('Belum ada hitungan zikir untuk disimpan.');
    }

    const nowIso = new Date().toISOString();
    const record = {
        id: createSessionId(),
        activity_type: TASBIH_ACTIVITY_TYPE,
        surah_number: null,
        ayah_number: null,
        unit_type: 'count',
        amount,
        occurred_at: nowIso,
        meta: {
            preset_id: sanitizeText(snapshot?.presetId, 60),
            title: sanitizeText(snapshot?.title, 80) || 'Zikir',
            arabic: sanitizeText(snapshot?.arabic, 200),
            transliteration: sanitizeText(snapshot?.transliteration, 80),
            target: clampTarget(snapshot?.target),
            round: Math.max(1, clampNonNegativeInt(snapshot?.round, 99999)),
            current_count: clampNonNegativeInt(snapshot?.currentCount),
            completed_rounds: clampNonNegativeInt(snapshot?.completedRounds, 99999),
            duration_seconds: clampNonNegativeInt(snapshot?.durationSeconds, 864000),
        },
    };

    await runLocalTransaction(LOCAL_STORES.localActivity, 'readwrite', (store) => {
        store.put(record);

        // Bersihkan hanya entri tasbih_session tertua jika melampaui batas maksimum
        const req = store.getAll();
        req.onsuccess = () => {
            const tasbihRows = (Array.isArray(req.result) ? req.result : [])
                .filter((item) => item?.activity_type === TASBIH_ACTIVITY_TYPE && typeof item?.id === 'string')
                .sort((a, b) => String(b.occurred_at || '').localeCompare(String(a.occurred_at || '')));

            for (let i = MAX_SAVED_SESSIONS; i < tasbihRows.length; i += 1) {
                store.delete(tasbihRows[i].id);
            }
        };
    });

    return normalizeSessionRow(record);
}

export async function deleteTasbihSession(id) {
    if (!isIndexedDbSupported()) {
        throw new Error('Penyimpanan lokal tidak tersedia pada browser ini.');
    }

    if (typeof id !== 'string' || !id.startsWith('tasbih_')) {
        throw new Error('Identitas sesi tasbih tidak valid.');
    }

    await runLocalTransaction(LOCAL_STORES.localActivity, 'readwrite', (store) => {
        store.delete(id);
    });
}
