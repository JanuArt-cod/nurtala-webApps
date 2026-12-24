import { LOCAL_STORES, isIndexedDbSupported, runLocalTransaction } from '@/Services/indexeddb/db';
import { getLocalDateKey, normalizePositiveInt } from '@/Services/learning/calculations';

const LAST_READ_ID = 'current';
const READER_PREFS_KEY = 'quran_reader';

export const DEFAULT_READER_PREFS = Object.freeze({
    show_transliteration: true,
    show_translation: true,
    arabic_scale: 'md', // 'sm' | 'md' | 'lg'
    reciter_id: null,
    auto_next_audio: true,
});

function createActivityId() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return `act_${crypto.randomUUID()}`;
    }
    return `act_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

function sortBookmarksDesc(rows) {
    if (!Array.isArray(rows)) return [];
    return [...rows].sort((a, b) => String(b?.created_at || '').localeCompare(String(a?.created_at || '')));
}

function normalizeReaderPrefs(raw) {
    const src = raw && typeof raw === 'object' ? raw : {};
    const scale = ['sm', 'md', 'lg'].includes(src.arabic_scale) ? src.arabic_scale : 'md';
    return {
        show_transliteration: src.show_transliteration !== false,
        show_translation: src.show_translation !== false,
        arabic_scale: scale,
        reciter_id: typeof src.reciter_id === 'string' && src.reciter_id.trim() !== ''
            ? src.reciter_id.trim().slice(0, 32)
            : null,
        auto_next_audio: src.auto_next_audio !== false,
    };
}

export async function getAllBookmarks() {
    if (!isIndexedDbSupported()) return [];
    const rows = await runLocalTransaction(LOCAL_STORES.bookmarks, 'readonly', (store) => store.getAll());
    return sortBookmarksDesc(rows);
}

export async function getBookmarksForSurah(surahNumber) {
    if (!isIndexedDbSupported()) return [];
    const validSurah = normalizePositiveInt(surahNumber, { min: 1, max: 114 });
    if (validSurah === null) return [];

    const rows = await runLocalTransaction(LOCAL_STORES.bookmarks, 'readonly', (store) => {
        if (typeof IDBKeyRange !== 'undefined' && store.indexNames.contains('by_surah_ayah')) {
            const index = store.index('by_surah_ayah');
            return index.getAll(IDBKeyRange.bound([validSurah, 0], [validSurah, Number.MAX_SAFE_INTEGER]));
        }
        return store.getAll();
    });

    const filtered = Array.isArray(rows)
        ? rows.filter((item) => Number(item?.surah_number) === validSurah)
        : [];
    return sortBookmarksDesc(filtered);
}

export function makeAyahBookmarkId(surahNumber, ayahNumber) {
    return `${Number(surahNumber)}:${Number(ayahNumber)}`;
}

export function makeSurahBookmarkId(surahNumber) {
    return `surah:${Number(surahNumber)}`;
}

export async function toggleAyahBookmark({ surahNumber, ayahNumber, surahSlug, surahName }) {
    const validSurah = normalizePositiveInt(surahNumber, { min: 1, max: 114 });
    const validAyah = normalizePositiveInt(ayahNumber, { min: 1, max: 300 });
    if (validSurah === null || validAyah === null) {
        throw new Error('Identitas surat atau ayat bookmark tidak valid.');
    }

    const id = makeAyahBookmarkId(validSurah, validAyah);
    const outcome = await runLocalTransaction(LOCAL_STORES.bookmarks, 'readwrite', (store) => {
        const result = { saved: false, added: false };
        const getReq = store.get(id);

        getReq.onsuccess = () => {
            if (getReq.result) {
                store.delete(id);
                result.saved = false;
                result.added = false;
                return;
            }

            store.put({
                id,
                target_type: 'ayah',
                surah_number: validSurah,
                ayah_number: validAyah,
                surah_slug: String(surahSlug || '').slice(0, 80),
                surah_name: String(surahName || `Surat ${validSurah}`).slice(0, 80),
                note: '',
                created_at: new Date().toISOString(),
            });
            result.saved = true;
            result.added = true;
        };

        return result;
    });

    if (outcome.added) {
        await recordLocalActivity('bookmark_added', validSurah, validAyah);
    }

    return outcome.saved;
}

export async function toggleSurahBookmark({ surahNumber, surahSlug, surahName }) {
    const validSurah = normalizePositiveInt(surahNumber, { min: 1, max: 114 });
    if (validSurah === null) {
        throw new Error('Identitas surat bookmark tidak valid.');
    }

    const id = makeSurahBookmarkId(validSurah);
    const outcome = await runLocalTransaction(LOCAL_STORES.bookmarks, 'readwrite', (store) => {
        const result = { saved: false, added: false };
        const getReq = store.get(id);

        getReq.onsuccess = () => {
            if (getReq.result) {
                store.delete(id);
                result.saved = false;
                result.added = false;
                return;
            }

            // Konvensi lokal: ayah_number = 0 menandai bookmark tingkat surat (bukan ayat Al-Qur'an).
            store.put({
                id,
                target_type: 'surah',
                surah_number: validSurah,
                ayah_number: 0,
                surah_slug: String(surahSlug || '').slice(0, 80),
                surah_name: String(surahName || `Surat ${validSurah}`).slice(0, 80),
                note: '',
                created_at: new Date().toISOString(),
            });
            result.saved = true;
            result.added = true;
        };

        return result;
    });

    if (outcome.added) {
        await recordLocalActivity('bookmark_added', validSurah, 0);
    }

    return outcome.saved;
}

export async function removeBookmarkById(id) {
    if (typeof id !== 'string' || id.trim() === '') {
        throw new Error('ID bookmark tidak valid.');
    }
    await runLocalTransaction(LOCAL_STORES.bookmarks, 'readwrite', (store) => store.delete(id.trim()));
}

export async function getLastRead() {
    if (!isIndexedDbSupported()) return null;
    const record = await runLocalTransaction(LOCAL_STORES.lastRead, 'readonly', (store) => store.get(LAST_READ_ID));
    return record || null;
}

export async function saveLastRead({ surahNumber, ayahNumber, surahSlug, surahName, mode = 'list' }) {
    const validSurah = normalizePositiveInt(surahNumber, { min: 1, max: 114 });
    const validAyah = normalizePositiveInt(ayahNumber, { min: 1, max: 300 });
    if (validSurah === null || validAyah === null) {
        throw new Error('Identitas surat atau ayat terakhir dibaca tidak valid.');
    }

    const record = {
        id: LAST_READ_ID,
        surah_number: validSurah,
        ayah_number: validAyah,
        surah_slug: String(surahSlug || '').slice(0, 80),
        surah_name: String(surahName || `Surat ${validSurah}`).slice(0, 80),
        mode: String(mode || 'list').slice(0, 24),
        updated_at: new Date().toISOString(),
    };

    await runLocalTransaction(LOCAL_STORES.lastRead, 'readwrite', (store) => store.put(record));
    await recordLocalActivity('quran_read', validSurah, validAyah);
    return record;
}

export async function getReaderPreferences() {
    if (!isIndexedDbSupported()) return { ...DEFAULT_READER_PREFS };
    const stored = await runLocalTransaction(LOCAL_STORES.preferences, 'readonly', (store) => store.get(READER_PREFS_KEY));
    if (!stored || typeof stored !== 'object') {
        return { ...DEFAULT_READER_PREFS };
    }

    return normalizeReaderPrefs(stored);
}

export async function saveReaderPreferences(partialPrefs) {
    const current = await getReaderPreferences();
    const incoming = partialPrefs && typeof partialPrefs === 'object' ? partialPrefs : {};
    const next = normalizeReaderPrefs({
        show_transliteration: 'show_transliteration' in incoming ? incoming.show_transliteration : current.show_transliteration,
        show_translation: 'show_translation' in incoming ? incoming.show_translation : current.show_translation,
        arabic_scale: 'arabic_scale' in incoming ? incoming.arabic_scale : current.arabic_scale,
        reciter_id: 'reciter_id' in incoming ? incoming.reciter_id : current.reciter_id,
        auto_next_audio: 'auto_next_audio' in incoming ? incoming.auto_next_audio : current.auto_next_audio,
    });

    await runLocalTransaction(LOCAL_STORES.preferences, 'readwrite', (store) =>
        store.put({
            key: READER_PREFS_KEY,
            ...next,
            updated_at: new Date().toISOString(),
        }),
    );

    return next;
}

async function recordLocalActivity(activityType, surahNumber, ayahNumber) {
    try {
        const now = new Date();
        await runLocalTransaction(LOCAL_STORES.localActivity, 'readwrite', (store) =>
            store.put({
                id: createActivityId(),
                activity_type: String(activityType),
                surah_number: Number(surahNumber),
                ayah_number: Number(ayahNumber),
                unit_type: null,
                amount: 1,
                meta: null,
                local_date: getLocalDateKey(now),
                occurred_at: now.toISOString(),
            }),
        );
    } catch {
        // Log aktivitas bersifat sekunder; tidak menggagalkan operasi utama bookmark/last-read.
    }
}