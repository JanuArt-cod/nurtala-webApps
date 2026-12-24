import { LOCAL_STORES, isIndexedDbSupported, runLocalTransaction } from '@/Services/indexeddb/db';
import { isSafeDakwahPath } from '@/Services/dakwah/formatters';

// Disimpan sebagai entri terpisah di store preferences agar tidak mengubah DB_VERSION,
// tidak bercampur dengan bookmark Al-Qur'an, dan tidak terhapus oleh clearAllLearningData().
const DAKWAH_BOOKMARKS_KEY = 'dakwah_bookmarks';
const VALID_TYPES = Object.freeze(['article', 'hadith', 'study_event']);
const MAX_DAKWAH_BOOKMARKS = 200;

export function makeDakwahBookmarkId(type, slug) {
    return `${String(type)}:${String(slug)}`;
}

function sanitizeStoredItems(raw) {
    if (!Array.isArray(raw)) return [];
    return raw
        .filter((item) => (
            item
            && typeof item === 'object'
            && VALID_TYPES.includes(item.type)
            && typeof item.slug === 'string'
            && item.slug.trim() !== ''
            && isSafeDakwahPath(item.url)
        ))
        .map((item) => ({
            id: makeDakwahBookmarkId(item.type, item.slug.trim()),
            type: item.type,
            slug: item.slug.trim(),
            title: String(item.title || '').slice(0, 180),
            subtitle: String(item.subtitle || '').slice(0, 140),
            url: item.url.trim(),
            saved_at: typeof item.saved_at === 'string' ? item.saved_at : '',
        }))
        .sort((a, b) => String(b.saved_at).localeCompare(String(a.saved_at)));
}

export async function getDakwahBookmarks() {
    if (!isIndexedDbSupported()) return [];
    const stored = await runLocalTransaction(LOCAL_STORES.preferences, 'readonly', (store) => (
        store.get(DAKWAH_BOOKMARKS_KEY)
    ));
    return sanitizeStoredItems(stored?.items);
}

/**
 * Toggle bookmark secara atomik dalam satu transaksi readwrite.
 * Tidak menyimpan isi teks panjang; hanya penunjuk ringan ke halaman kanonik.
 */
export async function toggleDakwahBookmark({ type, slug, title, subtitle = '', url }) {
    if (!isIndexedDbSupported()) {
        throw new Error('Browser ini belum mendukung penyimpanan bookmark otomatis.');
    }
    if (!VALID_TYPES.includes(type) || typeof slug !== 'string' || slug.trim() === '' || !isSafeDakwahPath(url)) {
        throw new Error('Data konten tidak valid untuk disimpan.');
    }

    const cleanSlug = slug.trim();
    const id = makeDakwahBookmarkId(type, cleanSlug);
    const outcome = { bookmarked: false, items: [] };

    return runLocalTransaction(LOCAL_STORES.preferences, 'readwrite', (store) => {
        const getReq = store.get(DAKWAH_BOOKMARKS_KEY);
        getReq.onsuccess = () => {
            const current = sanitizeStoredItems(getReq.result?.items);
            const exists = current.some((entry) => entry.id === id);

            let next;
            if (exists) {
                next = current.filter((entry) => entry.id !== id);
                outcome.bookmarked = false;
            } else {
                const record = {
                    id,
                    type,
                    slug: cleanSlug,
                    title: String(title || '').trim().slice(0, 180),
                    subtitle: String(subtitle || '').trim().slice(0, 140),
                    url: url.trim(),
                    saved_at: new Date().toISOString(),
                };
                next = [record, ...current].slice(0, MAX_DAKWAH_BOOKMARKS);
                outcome.bookmarked = true;
            }

            outcome.items = next;
            store.put({
                key: DAKWAH_BOOKMARKS_KEY,
                items: next,
                updated_at: new Date().toISOString(),
            });
        };
        return outcome;
    });
}

export async function removeDakwahBookmarkById(id) {
    if (!isIndexedDbSupported()) {
        throw new Error('Browser ini belum mendukung penyimpanan bookmark otomatis.');
    }
    const targetId = String(id || '');
    const outcome = { items: [] };

    return runLocalTransaction(LOCAL_STORES.preferences, 'readwrite', (store) => {
        const getReq = store.get(DAKWAH_BOOKMARKS_KEY);
        getReq.onsuccess = () => {
            const current = sanitizeStoredItems(getReq.result?.items);
            const next = current.filter((entry) => entry.id !== targetId);
            outcome.items = next;
            store.put({
                key: DAKWAH_BOOKMARKS_KEY,
                items: next,
                updated_at: new Date().toISOString(),
            });
        };
        return outcome;
    });
}
