import {
    LOCAL_STORES,
    getStorageEstimate,
    isIndexedDbSupported,
    requestToPromise,
    runLocalTransaction,
    runMultiStoreTransaction,
} from '@/Services/indexeddb/db';
import {
    ACTIVITY_TYPES,
    MEMORIZATION_STATUS_VALUES,
    getLocalDateKey,
    normalizeNonNegativeInt,
    normalizePositiveInt,
    validateKhatamGoalInput,
    validateReadingGoalInput,
    validateSurahAyahRange,
} from '@/Services/learning/calculations';

const LEARNING_PREFS_KEY = 'learning_prefs';
const DAILY_GOAL_ID = 'daily_reading_active';
const MAX_ACTIVITY_HISTORY = 1500;
const LEARNING_ACTIVITY_TYPES = Object.values(ACTIVITY_TYPES);
const LEARNING_ACTIVITY_TYPE_SET = new Set(LEARNING_ACTIVITY_TYPES);

function generateLocalId(prefix) {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return `${prefix}_${crypto.randomUUID()}`;
    }

    return `${prefix}_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

function assertNonEmptyId(id, message) {
    if (typeof id !== 'string' || id.trim() === '') {
        throw new Error(message);
    }

    return id.trim();
}

export function buildMemorizationId(surahNumber, ayahNumber) {
    return `s:${surahNumber}:a:${ayahNumber}`;
}

function buildActivityEvent({
    activityType,
    surahNumber = null,
    ayahNumber = null,
    unitType = null,
    amount = 1,
    meta = null,
    now = new Date(),
}) {
    return {
        id: generateLocalId('act'),
        activity_type: activityType,
        surah_number: surahNumber,
        ayah_number: ayahNumber,
        unit_type: unitType,
        amount,
        meta,
        local_date: getLocalDateKey(now),
        occurred_at: now.toISOString(),
    };
}

function sortByDescIso(items, field) {
    return [...items].sort((a, b) => String(b?.[field] || '').localeCompare(String(a?.[field] || '')));
}

export async function loadLearningSnapshot() {
    if (!isIndexedDbSupported()) {
        return {
            supported: false,
            memorizationRecords: [],
            readingGoal: null,
            khatamGoals: [],
            activities: [],
            lastRead: null,
            preferences: null,
            storageEstimate: null,
        };
    }

    const raw = await runMultiStoreTransaction(
        [
            LOCAL_STORES.memorizationProgress,
            LOCAL_STORES.readingGoals,
            LOCAL_STORES.khatamGoals,
            LOCAL_STORES.localActivity,
            LOCAL_STORES.lastRead,
            LOCAL_STORES.preferences,
        ],
        'readonly',
        (stores) => ({
            memorizationReq: stores[LOCAL_STORES.memorizationProgress].getAll(),
            readingGoalsReq: stores[LOCAL_STORES.readingGoals].getAll(),
            khatamGoalsReq: stores[LOCAL_STORES.khatamGoals].getAll(),
            activitiesReq: stores[LOCAL_STORES.localActivity].getAll(),
            lastReadReq: stores[LOCAL_STORES.lastRead].getAll(),
            prefsReq: stores[LOCAL_STORES.preferences].get(LEARNING_PREFS_KEY),
        }),
    );

    const readingGoals = raw.readingGoalsReq.result || [];
    const activeReadingGoal = readingGoals.find((g) => g?.active) || null;
    const khatamGoals = sortByDescIso(raw.khatamGoalsReq.result || [], 'updated_at');
    const activities = sortByDescIso(
        (raw.activitiesReq.result || []).filter((item) => LEARNING_ACTIVITY_TYPE_SET.has(item?.activity_type)),
        'occurred_at',
    ).slice(0, MAX_ACTIVITY_HISTORY);
    const lastReadRows = sortByDescIso(raw.lastReadReq.result || [], 'updated_at');

    return {
        supported: true,
        memorizationRecords: sortByDescIso(raw.memorizationReq.result || [], 'updated_at'),
        readingGoal: activeReadingGoal,
        khatamGoals,
        activities,
        lastRead: lastReadRows[0] || null,
        preferences: raw.prefsReq.result?.value || null,
        storageEstimate: await getStorageEstimate(),
    };
}

export async function upsertMemorizationStatus({
    surahNumber,
    ayahNumber,
    surahSlug,
    surahLatinName,
    status,
    note = null,
}) {
    const validSurah = normalizePositiveInt(surahNumber, { min: 1, max: 114 });
    const validAyah = normalizePositiveInt(ayahNumber, { min: 1, max: 300 });
    if (validSurah === null || validAyah === null) {
        throw new Error('Identitas surat atau ayat tidak valid.');
    }
    if (!MEMORIZATION_STATUS_VALUES.includes(status)) {
        throw new Error('Status hafalan tidak valid.');
    }

    const id = buildMemorizationId(validSurah, validAyah);
    const now = new Date();
    const cleanNote = typeof note === 'string' ? note.trim().slice(0, 160) : null;

    return runMultiStoreTransaction(
        [LOCAL_STORES.memorizationProgress, LOCAL_STORES.localActivity],
        'readwrite',
        (stores) => {
            const memStore = stores[LOCAL_STORES.memorizationProgress];
            const actStore = stores[LOCAL_STORES.localActivity];
            const getReq = memStore.get(id);
            const outcome = { record: null, activity: null };

            getReq.onsuccess = () => {
                const existing = getReq.result;
                const record = {
                    id,
                    surah_number: validSurah,
                    ayah_number: validAyah,
                    surah_slug: String(surahSlug || existing?.surah_slug || '').slice(0, 80),
                    surah_latin_name: String(surahLatinName || existing?.surah_latin_name || `Surat ${validSurah}`).slice(0, 80),
                    status,
                    repeat_count: Number(existing?.repeat_count) > 0 ? Number(existing.repeat_count) : 0,
                    note: cleanNote !== null ? cleanNote : (existing?.note ?? ''),
                    updated_at: now.toISOString(),
                };

                memStore.put(record);
                outcome.record = record;

                if (existing?.status !== status) {
                    const event = buildActivityEvent({
                        activityType: ACTIVITY_TYPES.memorizationStatus,
                        surahNumber: validSurah,
                        ayahNumber: validAyah,
                        amount: 1,
                        meta: { from: existing?.status || 'belum', to: status },
                        now,
                    });
                    actStore.put(event);
                    outcome.activity = event;
                }
            };

            return outcome;
        },
    );
}

export async function incrementAyahRepeat({
    surahNumber,
    ayahNumber,
    surahSlug,
    surahLatinName,
    delta = 1,
}) {
    const validSurah = normalizePositiveInt(surahNumber, { min: 1, max: 114 });
    const validAyah = normalizePositiveInt(ayahNumber, { min: 1, max: 300 });
    const invalidDelta = delta === null
        || delta === undefined
        || typeof delta === 'boolean'
        || (typeof delta === 'string' && delta.trim() === '');
    const step = invalidDelta ? Number.NaN : Number(delta);

    if (validSurah === null || validAyah === null || !Number.isInteger(step) || step === 0 || Math.abs(step) > 100) {
        throw new Error('Parameter pengulangan ayat tidak valid.');
    }

    const id = buildMemorizationId(validSurah, validAyah);
    const now = new Date();

    return runMultiStoreTransaction(
        [LOCAL_STORES.memorizationProgress, LOCAL_STORES.localActivity],
        'readwrite',
        (stores) => {
            const memStore = stores[LOCAL_STORES.memorizationProgress];
            const actStore = stores[LOCAL_STORES.localActivity];
            const getReq = memStore.get(id);
            const outcome = { record: null, activity: null };

            getReq.onsuccess = () => {
                const existing = getReq.result;
                const currentCount = Number(existing?.repeat_count) > 0 ? Number(existing.repeat_count) : 0;
                const nextCount = Math.max(0, Math.min(100000, currentCount + step));

                const record = {
                    id,
                    surah_number: validSurah,
                    ayah_number: validAyah,
                    surah_slug: String(surahSlug || existing?.surah_slug || '').slice(0, 80),
                    surah_latin_name: String(surahLatinName || existing?.surah_latin_name || `Surat ${validSurah}`).slice(0, 80),
                    status: MEMORIZATION_STATUS_VALUES.includes(existing?.status) ? existing.status : 'belum',
                    repeat_count: nextCount,
                    note: existing?.note ?? '',
                    updated_at: now.toISOString(),
                };

                memStore.put(record);
                outcome.record = record;

                if (step > 0 && nextCount > currentCount) {
                    const event = buildActivityEvent({
                        activityType: ACTIVITY_TYPES.memorizationRepeat,
                        surahNumber: validSurah,
                        ayahNumber: validAyah,
                        amount: nextCount - currentCount,
                        now,
                    });
                    actStore.put(event);
                    outcome.activity = event;
                }
            };

            return outcome;
        },
    );
}

export async function applyRangeStatus({
    surahNumber,
    startAyah,
    endAyah,
    maxAyah,
    surahSlug,
    surahLatinName,
    status,
}) {
    const validSurah = normalizePositiveInt(surahNumber, { min: 1, max: 114 });
    if (validSurah === null) {
        throw new Error('Nomor surat tidak valid.');
    }
    if (!MEMORIZATION_STATUS_VALUES.includes(status)) {
        throw new Error('Status hafalan tidak valid.');
    }
    const range = validateSurahAyahRange(startAyah, endAyah, maxAyah);
    if (!range.valid) {
        throw new Error(range.message);
    }

    const now = new Date();

    return runMultiStoreTransaction(
        [LOCAL_STORES.memorizationProgress, LOCAL_STORES.localActivity],
        'readwrite',
        (stores) => {
            const memStore = stores[LOCAL_STORES.memorizationProgress];
            const actStore = stores[LOCAL_STORES.localActivity];
            const updatedRecords = [];
            let remaining = range.count;
            let changedCount = 0;

            for (let ayah = range.startAyah; ayah <= range.endAyah; ayah += 1) {
                const id = buildMemorizationId(validSurah, ayah);
                const getReq = memStore.get(id);

                getReq.onsuccess = () => {
                    const existing = getReq.result;
                    if (existing?.status !== status) {
                        changedCount += 1;
                    }

                    const record = {
                        id,
                        surah_number: validSurah,
                        ayah_number: ayah,
                        surah_slug: String(surahSlug || existing?.surah_slug || '').slice(0, 80),
                        surah_latin_name: String(surahLatinName || existing?.surah_latin_name || `Surat ${validSurah}`).slice(0, 80),
                        status,
                        repeat_count: Number(existing?.repeat_count) > 0 ? Number(existing.repeat_count) : 0,
                        note: existing?.note ?? '',
                        updated_at: now.toISOString(),
                    };

                    memStore.put(record);
                    updatedRecords.push(record);

                    remaining -= 1;
                    if (remaining === 0 && changedCount > 0) {
                        actStore.put(buildActivityEvent({
                            activityType: ACTIVITY_TYPES.memorizationStatus,
                            surahNumber: validSurah,
                            ayahNumber: range.startAyah,
                            amount: changedCount,
                            meta: { range_start: range.startAyah, range_end: range.endAyah, to: status },
                            now,
                        }));
                    }
                };
            }

            return updatedRecords;
        },
    );
}

export async function deleteMemorizationRecord(surahNumber, ayahNumber) {
    const validSurah = normalizePositiveInt(surahNumber, { min: 1, max: 114 });
    const validAyah = normalizePositiveInt(ayahNumber, { min: 1, max: 300 });
    if (validSurah === null || validAyah === null) {
        throw new Error('Identitas ayat tidak valid.');
    }

    await runLocalTransaction(
        LOCAL_STORES.memorizationProgress,
        'readwrite',
        (store) => store.delete(buildMemorizationId(validSurah, validAyah)),
    );
}

export async function saveReadingGoal(input) {
    const validated = validateReadingGoalInput(input);
    if (!validated.valid) {
        throw new Error(validated.message);
    }

    const now = new Date().toISOString();
    const record = {
        id: DAILY_GOAL_ID,
        target_type: validated.value.targetType,
        target_value: validated.value.targetValue,
        period: 'daily',
        note: validated.value.note,
        started_at: now,
        updated_at: now,
        active: true,
    };

    return runLocalTransaction(LOCAL_STORES.readingGoals, 'readwrite', (store) => {
        store.put(record);
        return record;
    });
}

export async function deleteReadingGoal(goalId = DAILY_GOAL_ID) {
    const cleanId = assertNonEmptyId(goalId, 'ID target bacaan tidak valid.');
    await runLocalTransaction(LOCAL_STORES.readingGoals, 'readwrite', (store) => store.delete(cleanId));
}

export async function logReadingProgress({ amount, unitType, surahNumber = null, ayahNumber = null, note = '' }) {
    const validAmount = normalizePositiveInt(amount, { min: 1, max: 6236 });
    if (validAmount === null) {
        throw new Error('Jumlah bacaan yang dicatat harus bilangan bulat minimal 1.');
    }
    if (!['ayah', 'page', 'minutes'].includes(unitType)) {
        throw new Error('Satuan bacaan tidak valid.');
    }

    const event = buildActivityEvent({
        activityType: ACTIVITY_TYPES.readingLog,
        surahNumber: normalizePositiveInt(surahNumber, { min: 1, max: 114 }),
        ayahNumber: normalizePositiveInt(ayahNumber, { min: 1, max: 300 }),
        unitType,
        amount: validAmount,
        meta: typeof note === 'string' && note.trim() ? { note: note.trim().slice(0, 120) } : null,
    });

    return runLocalTransaction(LOCAL_STORES.localActivity, 'readwrite', (store) => {
        store.put(event);
        return event;
    });
}

export async function saveKhatamGoal(input, existingId = null) {
    const validated = validateKhatamGoalInput(input);
    if (!validated.valid) {
        throw new Error(validated.message);
    }

    const id = existingId !== null
        ? assertNonEmptyId(existingId, 'ID target khatam tidak valid.')
        : generateLocalId('khatam');
    const now = new Date().toISOString();

    return runLocalTransaction(LOCAL_STORES.khatamGoals, 'readwrite', (store) => {
        const record = {
            id,
            plan_type: validated.value.planType,
            unit_label: validated.value.unitLabel,
            total_units: validated.value.totalUnits,
            label: validated.value.label,
            start_date: validated.value.startDate,
            target_date: validated.value.targetDate,
            progress_state: {
                completed_units: validated.value.completedUnits,
            },
            active: true,
            updated_at: now,
        };
        store.put(record);
        return record;
    });
}

export async function updateKhatamProgress(goalId, completedUnits) {
    const cleanGoalId = assertNonEmptyId(goalId, 'ID target khatam tidak valid.');
    const now = new Date();

    const outcome = await runMultiStoreTransaction(
        [LOCAL_STORES.khatamGoals, LOCAL_STORES.localActivity],
        'readwrite',
        (stores) => {
            const goalStore = stores[LOCAL_STORES.khatamGoals];
            const actStore = stores[LOCAL_STORES.localActivity];
            const getReq = goalStore.get(cleanGoalId);
            const result = { goal: null, activity: null, error: null };

            getReq.onsuccess = () => {
                const existing = getReq.result;
                if (!existing) {
                    result.error = new Error('Target khatam tidak ditemukan.');
                    return;
                }

                const maxUnits = Number(existing.total_units) || 1;
                const nextCompleted = normalizeNonNegativeInt(completedUnits, { max: maxUnits });
                if (nextCompleted === null) {
                    result.error = new Error(`Progres khatam harus bilangan bulat antara 0 sampai ${maxUnits}.`);
                    return;
                }

                const prevCompleted = Number(existing.progress_state?.completed_units ?? 0);
                const updated = {
                    ...existing,
                    progress_state: {
                        ...(existing.progress_state || {}),
                        completed_units: nextCompleted,
                    },
                    updated_at: now.toISOString(),
                };

                goalStore.put(updated);
                result.goal = updated;

                if (nextCompleted > prevCompleted) {
                    const event = buildActivityEvent({
                        activityType: ACTIVITY_TYPES.khatamLog,
                        unitType: existing.plan_type,
                        amount: nextCompleted - prevCompleted,
                        meta: { goal_id: cleanGoalId, total_units: maxUnits, completed_units: nextCompleted },
                        now,
                    });
                    actStore.put(event);
                    result.activity = event;
                }
            };

            return result;
        },
    );

    if (outcome?.error) {
        throw outcome.error;
    }

    return { goal: outcome.goal, activity: outcome.activity };
}

export async function deleteKhatamGoal(goalId) {
    const cleanId = assertNonEmptyId(goalId, 'ID target khatam tidak valid.');
    await runLocalTransaction(LOCAL_STORES.khatamGoals, 'readwrite', (store) => store.delete(cleanId));
}

export async function deleteActivityEvent(activityId) {
    const cleanId = assertNonEmptyId(activityId, 'ID aktivitas tidak valid.');
    await runLocalTransaction(LOCAL_STORES.localActivity, 'readwrite', (store) => store.delete(cleanId));
}

export async function saveLearningPreferences(prefs) {
    const lastStartAyah = normalizePositiveInt(prefs?.lastStartAyah, { min: 1, max: 300 }) ?? 1;
    const rawEndAyah = normalizePositiveInt(prefs?.lastEndAyah, { min: 1, max: 300 }) ?? 7;

    const safePrefs = {
        lastSurahSlug: typeof prefs?.lastSurahSlug === 'string' ? prefs.lastSurahSlug.slice(0, 80) : null,
        lastSurahNumber: normalizePositiveInt(prefs?.lastSurahNumber, { min: 1, max: 114 }),
        lastSurahLatinName: typeof prefs?.lastSurahLatinName === 'string' ? prefs.lastSurahLatinName.slice(0, 80) : null,
        lastStartAyah,
        lastEndAyah: Math.max(lastStartAyah, rawEndAyah),
        hideArabicDefault: Boolean(prefs?.hideArabicDefault),
        hideTranslationDefault: Boolean(prefs?.hideTranslationDefault),
        hideTransliterationDefault: Boolean(prefs?.hideTransliterationDefault),
        repeatTarget: normalizePositiveInt(prefs?.repeatTarget, { min: 1, max: 100 }) ?? 3,
        updatedAt: new Date().toISOString(),
    };

    await runLocalTransaction(LOCAL_STORES.preferences, 'readwrite', (store) => {
        store.put({ key: LEARNING_PREFS_KEY, value: safePrefs });
    });

    return safePrefs;
}

export async function clearAllLearningData() {
    // Hanya membersihkan data & log modul Pembelajaran; bookmark, last_read, dan log baca/bookmark Al-Qur'an tetap utuh.
    await runMultiStoreTransaction(
        [
            LOCAL_STORES.memorizationProgress,
            LOCAL_STORES.readingGoals,
            LOCAL_STORES.khatamGoals,
            LOCAL_STORES.localActivity,
            LOCAL_STORES.preferences,
        ],
        'readwrite',
        (stores) => {
            stores[LOCAL_STORES.memorizationProgress].clear();
            stores[LOCAL_STORES.readingGoals].clear();
            stores[LOCAL_STORES.khatamGoals].clear();
            stores[LOCAL_STORES.preferences].delete(LEARNING_PREFS_KEY);

            const actStore = stores[LOCAL_STORES.localActivity];
            if (typeof IDBKeyRange !== 'undefined' && actStore.indexNames.contains('by_activity_type')) {
                const typeIndex = actStore.index('by_activity_type');
                for (const activityType of LEARNING_ACTIVITY_TYPES) {
                    const cursorReq = typeIndex.openCursor(IDBKeyRange.only(activityType));
                    cursorReq.onsuccess = (event) => {
                        const cursor = event.target.result;
                        if (!cursor) return;
                        cursor.delete();
                        cursor.continue();
                    };
                }
            } else {
                const cursorReq = actStore.openCursor();
                cursorReq.onsuccess = (event) => {
                    const cursor = event.target.result;
                    if (!cursor) return;
                    if (LEARNING_ACTIVITY_TYPE_SET.has(cursor.value?.activity_type)) {
                        cursor.delete();
                    }
                    cursor.continue();
                };
            }
        },
    );
}

export async function countMemorizationBySurah(surahNumber) {
    const validSurah = normalizePositiveInt(surahNumber, { min: 1, max: 114 });
    if (validSurah === null) return [];

    return runLocalTransaction(LOCAL_STORES.memorizationProgress, 'readonly', (store) => {
        const index = store.index('by_surah');
        return index.getAll(validSurah);
    });
}

export { requestToPromise };