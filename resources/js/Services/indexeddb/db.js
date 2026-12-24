export const DB_NAME = 'nurtala_local_db';
export const DB_VERSION = 2;

// Sesuai ERD.md §3 — tanpa cached_provider_data (menunggu clearance P-001..P-004).
// Jangan pernah menyimpan password, token, session credential, atau secret di sini.
export const LOCAL_STORES = Object.freeze({
    bookmarks: 'bookmarks',
    lastRead: 'last_read',
    readingGoals: 'reading_goals',
    khatamGoals: 'khatam_goals',
    memorizationProgress: 'memorization_progress',
    localActivity: 'local_activity',
    preferences: 'preferences',
});

export function isIndexedDbSupported() {
    return typeof indexedDB !== 'undefined';
}

export function mapStorageError(err) {
    const name = err?.name || '';

    if (name === 'QuotaExceededError') {
        return new Error('Ruang penyimpanan browser penuh. Progres belum tersimpan.');
    }
    if (name === 'SecurityError') {
        return new Error('Akses penyimpanan browser sedang dibatasi (misalnya mode privat atau pengaturan privasi). Progres belum tersimpan.');
    }
    if (name === 'InvalidStateError') {
        return new Error('Penyimpanan di browser tidak tersedia pada sesi ini. Progres belum tersimpan.');
    }
    if (name === 'VersionError') {
        return new Error('Versi data di browser lebih baru dari halaman ini. Muat ulang halaman lalu coba lagi.');
    }
    if (name === 'AbortError') {
        return new Error('Proses penyimpanan di browser terhenti sebelum selesai. Progres belum tersimpan.');
    }
    if (err instanceof Error && err.message) {
        return err;
    }

    return new Error('Data di browser belum dapat diakses. Progres mungkin belum tersimpan.');
}

function ensureStore(db, tx, name, options, indexes = []) {
    const store = db.objectStoreNames.contains(name)
        ? tx.objectStore(name)
        : db.createObjectStore(name, options);

    indexes.forEach(({ name: indexName, keyPath, options: indexOptions }) => {
        if (!store.indexNames.contains(indexName)) {
            store.createIndex(indexName, keyPath, indexOptions);
        }
    });

    return store;
}

function upgradeSchema(db, tx) {
    // v1 & v2 migration bersifat idempoten tanpa menghapus data lokal existing.
    ensureStore(db, tx, LOCAL_STORES.bookmarks, { keyPath: 'id' }, [
        { name: 'by_surah_ayah', keyPath: ['surah_number', 'ayah_number'], options: { unique: true } },
    ]);

    ensureStore(db, tx, LOCAL_STORES.lastRead, { keyPath: 'id' });
    ensureStore(db, tx, LOCAL_STORES.readingGoals, { keyPath: 'id' });
    ensureStore(db, tx, LOCAL_STORES.khatamGoals, { keyPath: 'id' });

    // Jangan mengindeks boolean (tidak valid sebagai key IndexedDB)
    ensureStore(db, tx, LOCAL_STORES.memorizationProgress, { keyPath: 'id' }, [
        { name: 'by_surah', keyPath: 'surah_number', options: { unique: false } },
        { name: 'by_status', keyPath: 'status', options: { unique: false } },
    ]);

    ensureStore(db, tx, LOCAL_STORES.localActivity, { keyPath: 'id' }, [
        { name: 'by_occurred_at', keyPath: 'occurred_at', options: { unique: false } },
        { name: 'by_local_date', keyPath: 'local_date', options: { unique: false } },
        { name: 'by_activity_type', keyPath: 'activity_type', options: { unique: false } },
    ]);

    ensureStore(db, tx, LOCAL_STORES.preferences, { keyPath: 'key' });
}

export function openNurtalaDb() {
    return new Promise((resolve, reject) => {
        if (!isIndexedDbSupported()) {
            reject(new Error('Browser ini belum mendukung penyimpanan data di perangkat.'));
            return;
        }

        let request;
        try {
            request = indexedDB.open(DB_NAME, DB_VERSION);
        } catch (err) {
            reject(mapStorageError(err));
            return;
        }

        request.onupgradeneeded = (event) => {
            try {
                const db = event.target.result;
                const tx = event.target.transaction;
                upgradeSchema(db, tx);
            } catch (err) {
                event.target.transaction?.abort();
                reject(mapStorageError(err));
            }
        };

        request.onsuccess = () => {
            const db = request.result;
            // Tutup koneksi saat tab lain meminta upgrade agar tidak memicu blocked state
            db.onversionchange = () => db.close();
            resolve(db);
        };

        request.onblocked = () => {
            reject(new Error('Pembaruan data sedang tertahan oleh tab NURTALA lain. Tutup tab lain lalu muat ulang halaman.'));
        };

        request.onerror = () => {
            reject(mapStorageError(request.error));
        };
    });
}

export function requestToPromise(request) {
    return new Promise((resolve, reject) => {
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(mapStorageError(request.error));
    });
}

function isIdbRequest(value) {
    return Boolean(value && typeof value === 'object' && 'onsuccess' in value && 'readyState' in value);
}

export async function runMultiStoreTransaction(storeNames, mode, callback) {
    let db;
    try {
        db = await openNurtalaDb();
        return await new Promise((resolve, reject) => {
            const tx = db.transaction(storeNames, mode);
            const stores = {};
            const names = Array.isArray(storeNames) ? storeNames : [storeNames];

            for (const name of names) {
                stores[name] = tx.objectStore(name);
            }

            let rawResult;
            let settled = false;

            const fail = (err) => {
                if (settled) return;
                settled = true;
                reject(mapStorageError(err));
            };

            try {
                rawResult = callback(stores, tx);
            } catch (err) {
                try {
                    tx.abort();
                } catch {
                    // Abaikan bila transaksi sudah selesai/batal
                }
                fail(err);
                return;
            }

            tx.oncomplete = () => {
                if (settled) return;
                settled = true;
                resolve(isIdbRequest(rawResult) ? rawResult.result : rawResult);
            };
            tx.onabort = () => fail(tx.error || new Error('Proses penyimpanan di browser dibatalkan. Progres belum tersimpan.'));
            tx.onerror = () => fail(tx.error || new Error('Data belum berhasil disimpan di browser.'));
        });
    } catch (err) {
        throw mapStorageError(err);
    } finally {
        db?.close();
    }
}

export function runLocalTransaction(storeName, mode, callback) {
    return runMultiStoreTransaction([storeName], mode, (stores, tx) => callback(stores[storeName], tx));
}

export async function getStorageEstimate() {
    if (typeof navigator === 'undefined' || !navigator.storage?.estimate) {
        return null;
    }

    try {
        const estimate = await navigator.storage.estimate();
        return {
            usageBytes: typeof estimate.usage === 'number' ? estimate.usage : null,
            quotaBytes: typeof estimate.quota === 'number' ? estimate.quota : null,
        };
    } catch {
        return null;
    }
}