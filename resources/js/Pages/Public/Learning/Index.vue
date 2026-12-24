<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import MemorizationPracticePanel from '@/Components/Learning/MemorizationPracticePanel.vue';
import TargetsAndStatsPanel from '@/Components/Learning/TargetsAndStatsPanel.vue';
import {
    computeDailyReadingSummary,
    computeKhatamSummary,
    computeLocalStats,
    getLocalDateKey,
    normalizePositiveInt,
} from '@/Services/learning/calculations';
import {
    applyRangeStatus,
    buildMemorizationId,
    clearAllLearningData,
    deleteActivityEvent,
    deleteKhatamGoal,
    deleteMemorizationRecord,
    deleteReadingGoal,
    incrementAyahRepeat,
    loadLearningSnapshot,
    logReadingProgress,
    saveKhatamGoal,
    saveLearningPreferences,
    saveReadingGoal,
    updateKhatamProgress,
    upsertMemorizationStatus,
} from '@/Services/indexeddb/learningRepo';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    meta: { type: Object, required: true },
    features: {
        type: Object,
        default: () => ({
            display_transliteration: true,
            display_translation: true,
            audio_streaming: true,
            content_cache_allowed: false,
            offline_allowed: false,
            audio_download_allowed: false,
            msi_page_mode_enabled: false,
        }),
    },
});

const todayKey = ref(getLocalDateKey());
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true);
const activeSection = ref('practice'); // 'practice' | 'daily' | 'khatam' | 'stats'

// State penyimpanan lokal
const storageLoading = ref(true);
const storageSupported = ref(true);
const storageError = ref('');
const storageEstimate = ref(null);
const memorizationRecords = ref([]);
const readingGoal = ref(null);
const khatamGoals = ref([]);
const activities = ref([]);
const lastRead = ref(null);
const preferences = ref(null);
const busyKeys = ref({});

// State API Al-Qur'an untuk latihan
const surahs = ref([]);
const surahsLoading = ref(false);
const surahsError = ref('');
const surahsRetryable = ref(false);
const surahsRetryAfter = ref(null);

const activeSurahDetail = ref(null);
const surahLoading = ref(false);
const surahError = ref('');
const surahRetryable = ref(false);
const surahRetryAfter = ref(null);
const lastRequestedSurah = ref(null);

// Feedback & modal konfirmasi hapus
const feedbackMessage = ref('');
const feedbackType = ref('success');
const showClearModal = ref(false);
const clearingData = ref(false);

let feedbackTimer = null;
let surahsController = null;
let detailController = null;

function notify(message, type = 'success') {
    feedbackMessage.value = message;
    feedbackType.value = type;
    if (feedbackTimer) clearTimeout(feedbackTimer);
    feedbackTimer = setTimeout(() => {
        feedbackMessage.value = '';
    }, 3800);
}

function setBusy(key, value) {
    busyKeys.value = {
        ...busyKeys.value,
        [key]: value,
    };
}

function handleOnline() {
    isOnline.value = true;
    if (surahs.value.length === 0 && !surahsLoading.value) {
        fetchSurahs();
    }
}

function handleOffline() {
    isOnline.value = false;
}

onMounted(async () => {
    window.addEventListener('online', handleOnline);
    window.addEventListener('offline', handleOffline);

    await refreshLocalSnapshot();
    await fetchSurahs();
});

onBeforeUnmount(() => {
    window.removeEventListener('online', handleOnline);
    window.removeEventListener('offline', handleOffline);
    if (feedbackTimer) clearTimeout(feedbackTimer);
    surahsController?.abort();
    detailController?.abort();
});

async function refreshLocalSnapshot() {
    storageLoading.value = true;
    storageError.value = '';
    try {
        const snapshot = await loadLearningSnapshot();
        storageSupported.value = snapshot.supported;
        memorizationRecords.value = snapshot.memorizationRecords;
        readingGoal.value = snapshot.readingGoal;
        khatamGoals.value = snapshot.khatamGoals;
        activities.value = snapshot.activities;
        lastRead.value = snapshot.lastRead;
        preferences.value = snapshot.preferences;
        storageEstimate.value = snapshot.storageEstimate;
        todayKey.value = getLocalDateKey();

        if (!snapshot.supported) {
            storageError.value = 'Browser ini belum mendukung penyimpanan otomatis. Anda tetap dapat membaca ayat saat online, namun progres tidak dapat disimpan.';
        }
    } catch (err) {
        storageSupported.value = false;
        storageError.value = err?.message || 'Penyimpanan browser tidak dapat diakses saat ini.';
    } finally {
        storageLoading.value = false;
    }
}

async function fetchSurahs() {
    surahsController?.abort();
    surahsController = new AbortController();

    surahsLoading.value = true;
    surahsError.value = '';
    surahsRetryable.value = false;
    surahsRetryAfter.value = null;

    if (!isOnline.value) {
        surahsLoading.value = false;
        surahsError.value = 'Anda sedang offline. Daftar surat memerlukan koneksi internet; target dan catatan Anda tetap dapat dibuka.';
        surahsRetryable.value = true;
        return;
    }

    try {
        const res = await fetch('/belajar-al-quran/surat', {
            headers: { Accept: 'application/json' },
            signal: surahsController.signal,
        });
        const payload = await res.json().catch(() => null);

        if (!res.ok || payload?.status !== 'ok' || !Array.isArray(payload?.data?.surahs)) {
            surahsError.value = payload?.message || 'Gagal memuat daftar surat. Silakan coba lagi.';
            surahsRetryable.value = payload?.retryable ?? res.status >= 500;
            surahsRetryAfter.value = payload?.retry_after_seconds ?? null;
            return;
        }

        surahs.value = payload.data.surahs;
    } catch (err) {
        if (err?.name === 'AbortError') return;
        surahsError.value = 'Koneksi terganggu saat memuat daftar surat. Silakan coba lagi nanti.';
        surahsRetryable.value = true;
    } finally {
        surahsLoading.value = false;
    }
}

async function handleLoadSurah({ slug, number, latinName, startAyah = 1, endAyah = 7 }) {
    if (!slug) return;
    activeSection.value = 'practice';
    lastRequestedSurah.value = { slug, number, latinName, startAyah, endAyah };

    detailController?.abort();
    detailController = new AbortController();

    surahLoading.value = true;
    surahError.value = '';
    surahRetryable.value = false;
    surahRetryAfter.value = null;

    if (!isOnline.value) {
        surahLoading.value = false;
        surahError.value = 'Anda sedang offline. Membuka ayat memerlukan koneksi internet; target dan catatan Anda tetap dapat diubah.';
        surahRetryable.value = true;
        return;
    }

    try {
        const res = await fetch(`/belajar-al-quran/surah/${encodeURIComponent(slug)}`, {
            headers: { Accept: 'application/json' },
            signal: detailController.signal,
        });
        const payload = await res.json().catch(() => null);

        if (!res.ok || payload?.status !== 'ok' || !payload?.data?.surah || !Array.isArray(payload?.data?.verses)) {
            surahError.value = payload?.message || 'Gagal memuat ayat surat. Silakan coba lagi.';
            surahRetryable.value = payload?.retryable ?? res.status >= 500;
            surahRetryAfter.value = payload?.retry_after_seconds ?? null;
            return;
        }

        activeSurahDetail.value = payload.data;

        if (storageSupported.value) {
            try {
                const maxAyah = payload.data.surah.ayah_count;
                const safeStart = normalizePositiveInt(startAyah, { min: 1, max: maxAyah }) ?? 1;
                const safeEnd = normalizePositiveInt(endAyah, { min: safeStart, max: maxAyah }) ?? Math.min(maxAyah, safeStart + 6);
                preferences.value = await saveLearningPreferences({
                    ...(preferences.value || {}),
                    lastSurahSlug: payload.data.surah.slug,
                    lastSurahNumber: payload.data.surah.number,
                    lastSurahLatinName: payload.data.surah.latin_name,
                    lastStartAyah: safeStart,
                    lastEndAyah: safeEnd,
                });
            } catch (prefErr) {
                notify(prefErr?.message || 'Gagal menyimpan pilihan surat.', 'error');
            }
        }
    } catch (err) {
        if (err?.name === 'AbortError') return;
        surahError.value = 'Koneksi terganggu saat memuat ayat. Silakan coba lagi.';
        surahRetryable.value = true;
    } finally {
        surahLoading.value = false;
    }
}

function retryLastSurah() {
    if (lastRequestedSurah.value) {
        handleLoadSurah(lastRequestedSurah.value);
    }
}

async function handleSavePrefs(prefs) {
    if (!storageSupported.value) return;
    try {
        preferences.value = await saveLearningPreferences(prefs);
    } catch (err) {
        notify(err?.message || 'Gagal menyimpan preferensi latihan.', 'error');
    }
}

function applySavedRecord(record, activity = null) {
    const idx = memorizationRecords.value.findIndex((r) => r.id === record.id);
    if (idx >= 0) {
        memorizationRecords.value.splice(idx, 1, record);
    } else {
        memorizationRecords.value.unshift(record);
    }
    if (activity) {
        activities.value.unshift(activity);
    }
}

async function handleSetStatus({ surahNumber, ayahNumber, surahSlug, surahLatinName, status }) {
    const key = buildMemorizationId(surahNumber, ayahNumber);
    setBusy(key, true);
    try {
        const { record, activity } = await upsertMemorizationStatus({
            surahNumber,
            ayahNumber,
            surahSlug,
            surahLatinName,
            status,
            note: null,
        });
        applySavedRecord(record, activity);
    } catch (err) {
        notify(err?.message || 'Gagal menyimpan status hafalan.', 'error');
    } finally {
        setBusy(key, false);
    }
}

async function handleSaveNote({ surahNumber, ayahNumber, surahSlug, surahLatinName, status, note }) {
    const key = buildMemorizationId(surahNumber, ayahNumber);
    setBusy(key, true);
    try {
        const { record, activity } = await upsertMemorizationStatus({
            surahNumber,
            ayahNumber,
            surahSlug,
            surahLatinName,
            status,
            note,
        });
        applySavedRecord(record, activity);
        notify('Catatan ayat tersimpan.');
    } catch (err) {
        notify(err?.message || 'Gagal menyimpan catatan ayat.', 'error');
    } finally {
        setBusy(key, false);
    }
}

async function handleRepeatAyah({ surahNumber, ayahNumber, surahSlug, surahLatinName, delta }) {
    const key = buildMemorizationId(surahNumber, ayahNumber);
    setBusy(key, true);
    try {
        const { record, activity } = await incrementAyahRepeat({
            surahNumber,
            ayahNumber,
            surahSlug,
            surahLatinName,
            delta,
        });
        applySavedRecord(record, activity);
    } catch (err) {
        notify(err?.message || 'Gagal memperbarui hitungan pengulangan.', 'error');
    } finally {
        setBusy(key, false);
    }
}

async function handleApplyRangeStatus(payload) {
    setBusy('bulk', true);
    try {
        await applyRangeStatus(payload);
        await refreshLocalSnapshot();
        notify(`Status ${payload.startAyah}–${payload.endAyah} berhasil diperbarui.`);
    } catch (err) {
        notify(err?.message || 'Gagal memperbarui status rentang ayat.', 'error');
    } finally {
        setBusy('bulk', false);
    }
}

async function handleDeleteRecord({ surahNumber, ayahNumber }) {
    const key = buildMemorizationId(surahNumber, ayahNumber);
    setBusy(key, true);
    try {
        await deleteMemorizationRecord(surahNumber, ayahNumber);
        memorizationRecords.value = memorizationRecords.value.filter((r) => r.id !== key);
        notify(`Catatan ayat ${ayahNumber} direset.`);
    } catch (err) {
        notify(err?.message || 'Gagal mereset catatan ayat.', 'error');
    } finally {
        setBusy(key, false);
    }
}

async function handleSaveReadingGoal({ targetType, targetValue, note, onError }) {
    try {
        readingGoal.value = await saveReadingGoal({ targetType, targetValue, note });
        notify('Target bacaan harian tersimpan.');
    } catch (err) {
        onError?.(err?.message || 'Gagal menyimpan target harian.');
    }
}

async function handleDeleteReadingGoal(goalId) {
    try {
        await deleteReadingGoal(goalId);
        readingGoal.value = null;
        notify('Target bacaan harian dihapus.');
    } catch (err) {
        notify(err?.message || 'Gagal menghapus target harian.', 'error');
    }
}

async function handleLogReading({ amount, unitType, note, onSuccess, onError }) {
    try {
        const event = await logReadingProgress({ amount, unitType, note });
        activities.value.unshift(event);
        onSuccess?.();
        notify('Bacaan hari ini dicatat.');
    } catch (err) {
        onError?.(err?.message || 'Gagal mencatat bacaan.');
    }
}

async function handleSaveKhatamGoal({ existingId, input, onSuccess, onError }) {
    try {
        await saveKhatamGoal(input, existingId);
        await refreshLocalSnapshot();
        onSuccess?.();
        notify(existingId ? 'Rencana khatam diperbarui.' : 'Rencana khatam dibuat.');
    } catch (err) {
        onError?.(err?.message || 'Gagal menyimpan rencana khatam.');
    }
}

async function handleUpdateKhatamProgress({ goalId, completedUnits, onSuccess, onError }) {
    try {
        const { goal, activity } = await updateKhatamProgress(goalId, completedUnits);
        const idx = khatamGoals.value.findIndex((g) => g.id === goal.id);
        if (idx >= 0) khatamGoals.value.splice(idx, 1, goal);
        if (activity) activities.value.unshift(activity);
        onSuccess?.(goal);
        notify('Progres khatam disimpan.');
    } catch (err) {
        onError?.(err?.message || 'Gagal memperbarui progres khatam.');
    }
}

async function handleDeleteKhatamGoal(goalId) {
    try {
        await deleteKhatamGoal(goalId);
        khatamGoals.value = khatamGoals.value.filter((g) => g.id !== goalId);
        notify('Rencana khatam dihapus.');
    } catch (err) {
        notify(err?.message || 'Gagal menghapus rencana khatam.', 'error');
    }
}

async function handleDeleteActivity(activityId) {
    try {
        await deleteActivityEvent(activityId);
        activities.value = activities.value.filter((a) => a.id !== activityId);
        notify('Entri aktivitas dihapus.');
    } catch (err) {
        notify(err?.message || 'Gagal menghapus aktivitas.', 'error');
    }
}

async function confirmClearAllLearning() {
    clearingData.value = true;
    try {
        await clearAllLearningData();
        activeSurahDetail.value = null;
        await refreshLocalSnapshot();
        showClearModal.value = false;
        notify('Riwayat belajar berhasil dihapus. Bookmark dan bacaan terakhir Anda tetap tersimpan.');
    } catch (err) {
        notify(err?.message || 'Gagal menghapus riwayat belajar.', 'error');
    } finally {
        clearingData.value = false;
    }
}

function resumeFromCard() {
    activeSection.value = 'practice';
    if (preferences.value?.lastSurahSlug) {
        handleLoadSurah({
            slug: preferences.value.lastSurahSlug,
            number: preferences.value.lastSurahNumber,
            latinName: preferences.value.lastSurahLatinName,
            startAyah: preferences.value.lastStartAyah || 1,
            endAyah: preferences.value.lastEndAyah || 7,
        });
    }
}

// Computed summaries
const memorizationMap = computed(() => {
    const map = {};
    for (const record of memorizationRecords.value) {
        map[record.id] = record;
    }
    return map;
});

const dailySummary = computed(() => computeDailyReadingSummary(readingGoal.value, activities.value, todayKey.value));
const stats = computed(() => computeLocalStats(memorizationRecords.value, activities.value, todayKey.value));
const primaryKhatamSummary = computed(() => (
    khatamGoals.value.length > 0 ? computeKhatamSummary(khatamGoals.value[0], todayKey.value) : null
));

// Progres utama pada header emerald (mengikuti acuan 03-learning-mobile.png tanpa angka fiktif)
const headerProgress = computed(() => {
    if (stats.value.totalTrackedAyahs > 0) {
        return {
            title: 'Progres Hafalan',
            percent: stats.value.trackedCompletionPercent,
            subtitle: `${stats.value.memorizedCount} hafal · ${stats.value.reviewCount} murajaah · ${stats.value.learningCount} proses`,
        };
    }
    if (dailySummary.value.hasGoal) {
        return {
            title: 'Target Bacaan Hari Ini',
            percent: dailySummary.value.percent,
            subtitle: `${dailySummary.value.completedToday} / ${dailySummary.value.targetValue} ${dailySummary.value.unitLabel}`,
        };
    }
    return {
        title: 'Progres Belajar Anda',
        percent: 0,
        subtitle: 'Mulai catat hafalan atau atur target bacaan harian.',
    };
});

const safeLastReadUrl = computed(() => {
    const slug = lastRead.value?.surah_slug || lastRead.value?.slug;
    if (typeof slug !== 'string' || !/^[a-z0-9-]+$/.test(slug)) return null;
    return `/quran/surah/${encodeURIComponent(slug)}`;
});

const storageEstimateText = computed(() => {
    const usage = storageEstimate.value?.usageBytes;
    if (typeof usage !== 'number') return '';
    if (usage < 1024 * 1024) return `${(usage / 1024).toFixed(1)} KB`;
    return `${(usage / (1024 * 1024)).toFixed(2)} MB`;
});

const navSections = computed(() => [
    {
        id: 'practice',
        title: 'Latihan Hafalan',
        desc: stats.value.totalTrackedAyahs > 0 ? `${stats.value.totalTrackedAyahs} ayat` : 'Mulai latihan',
        accent: 'bg-[#E1F5EE] text-[#075B48]',
    },
    {
        id: 'daily',
        title: 'Target Harian',
        desc: dailySummary.value.hasGoal ? `${dailySummary.value.percent}% hari ini` : 'Atur target',
        accent: 'bg-[#FDF3DC] text-[#7A5812]',
    },
    {
        id: 'khatam',
        title: 'Target Khatam',
        desc: primaryKhatamSummary.value ? `${primaryKhatamSummary.value.percent}% berjalan` : 'Buat rencana',
        accent: 'bg-[#E6F4F3] text-[#087E78]',
    },
    {
        id: 'stats',
        title: 'Statistik',
        desc: stats.value.todayRepeats > 0 ? `${stats.value.todayRepeats}x hari ini` : 'Lihat ringkasan',
        accent: 'bg-sage-soft text-ink-primary',
    },
]);
</script>

<template>
    <Head>
        <title>{{ meta.title }}</title>
        <meta name="description" :content="meta.description" />
        <link rel="canonical" :href="meta.canonical" />
    </Head>

    <PublicLayout>
        <!-- Header Emerald & Panel Progres Emas (mengacu 03-learning-mobile.png) -->
        <section class="bg-emerald-brand text-warm-white pt-6 pb-12 px-4 lg:px-6">
            <div class="mx-auto max-w-[1000px] space-y-5 min-w-0">
                <Link :href="ROUTES.home" class="inline-flex items-center gap-2 lg:hidden">
                    <img src="/favicon.svg" alt="" class="w-7 h-7 rounded-lg ring-1 ring-white/25 shrink-0" />
                    <span class="text-xs font-extrabold tracking-[0.12em] text-warm-white">NURTALA</span>
                </Link>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] uppercase tracking-wider text-gold-brand font-semibold mb-1">
                            Pembelajaran Al-Qur'an
                        </p>
                        <h1 class="text-xl sm:text-2xl font-bold leading-tight">Belajar Al-Qur'an</h1>
                    </div>
                    <div
                        v-if="stats.currentStreakDays > 0"
                        class="inline-flex items-center gap-1.5 rounded-full bg-dark-brand/70 border border-gold-brand/40 px-3 py-1.5 text-xs font-semibold text-gold-brand"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z" />
                        </svg>
                        <span>{{ stats.currentStreakDays }} hari beruntun</span>
                    </div>
                </div>

                <!-- Panel Progres Bar Emas -->
                <div class="rounded-[var(--radius-lg)] bg-dark-brand/45 border border-white/10 p-4 space-y-2.5">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="text-xs font-semibold text-warm-white/90">{{ headerProgress.title }}</p>
                        <p class="text-sm font-bold text-gold-brand tabular-nums">{{ headerProgress.percent }}%</p>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-white/15 overflow-hidden">
                        <div
                            class="h-full rounded-full bg-gold-brand transition-[width] duration-300 ease-out motion-reduce:transition-none"
                            :style="{ width: `${headerProgress.percent}%` }"
                        />
                    </div>
                    <p class="text-[11px] text-warm-white/80 leading-relaxed">{{ headerProgress.subtitle }}</p>
                </div>
            </div>
        </section>

        <!-- Permukaan Konten Warm White -->
        <div class="curved-sheet -mt-6 px-4 lg:px-6 pt-6 pb-8">
            <div class="mx-auto max-w-[1000px] space-y-5 min-w-0">
                <!-- Peringatan Error / Status Storage / Feedback -->
                <div
                    v-if="storageError"
                    class="rounded-[var(--radius-lg)] border border-[#E5B8B2] bg-[#FDF2F0] px-4 py-3 text-xs text-[#7D2E25] leading-relaxed"
                    role="alert"
                >
                    {{ storageError }}
                </div>

                <div
                    v-if="feedbackMessage"
                    class="rounded-[var(--radius-lg)] px-4 py-2.5 text-xs font-semibold border transition-opacity motion-reduce:transition-none"
                    :class="feedbackType === 'error'
                        ? 'bg-[#FDF2F0] border-[#E5B8B2] text-[#7D2E25]'
                        : 'bg-[#E1F5EE] border-emerald-brand/20 text-emerald-brand'"
                    role="status"
                    aria-live="polite"
                >
                    {{ feedbackMessage }}
                </div>

                <!-- Kartu Lanjutkan Latihan -->
                <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 min-w-0">
                    <div class="space-y-1.5 min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-teal-brand">Lanjutkan Latihan</p>
                        <h2 class="text-base font-bold text-ink-primary break-words">
                            <template v-if="preferences?.lastSurahLatinName">
                                {{ preferences.lastSurahLatinName }} (Ayat {{ preferences.lastStartAyah }}–{{ preferences.lastEndAyah }})
                            </template>
                            <template v-else>
                                Mulai Rutinitas Hafalan & Tilawah
                            </template>
                        </h2>
                        <p class="text-xs text-ink-muted leading-relaxed">
                            <template v-if="preferences?.lastSurahLatinName">
                                Lanjutkan dari rentang ayat terakhir yang Anda pelajari.
                            </template>
                            <template v-else>
                                Pilih surat untuk latihan hafalan, atur target harian, dan pantau perjalanan khatam Anda.
                            </template>
                        </p>
                        <p v-if="!isOnline" class="text-[11px] font-semibold text-[#7A5812]">
                            Anda sedang offline. Target dan catatan tetap dapat diubah; membuka ayat baru memerlukan koneksi internet.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <button
                            type="button"
                            class="rounded-xl bg-emerald-brand text-warm-white px-4 py-2.5 text-sm font-semibold hover:bg-dark-brand transition-colors motion-reduce:transition-none"
                            @click="resumeFromCard"
                        >
                            {{ preferences?.lastSurahSlug ? 'Lanjutkan Latihan' : 'Pilih Surat' }}
                        </button>
                        <Link
                            v-if="safeLastReadUrl"
                            :href="safeLastReadUrl"
                            class="rounded-xl bg-sage-soft text-emerald-brand px-3.5 py-2.5 text-xs font-semibold hover:bg-emerald-brand/15 transition-colors motion-reduce:transition-none"
                        >
                            Buka Terakhir Dibaca
                        </Link>
                    </div>
                </section>

                <!-- Menu 4 Jalur Belajar (Wrap 2x2 di mobile, 4 kolom di desktop — tanpa horizontal scroll) -->
                <nav aria-label="Bagian Pembelajaran Al-Qur'an" class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
                    <button
                        v-for="sec in navSections"
                        :key="sec.id"
                        type="button"
                        class="nurtala-card rounded-[var(--radius-lg)] p-3 text-left border transition-colors motion-reduce:transition-none min-w-0 flex items-center gap-2.5"
                        :class="activeSection === sec.id
                            ? 'bg-emerald-brand text-warm-white border-emerald-brand shadow-[var(--shadow-card)]'
                            : 'bg-white text-ink-primary border-black/5 hover:border-emerald-brand/40'"
                        :aria-pressed="activeSection === sec.id"
                        @click="activeSection = sec.id"
                    >
                        <span
                            class="w-8 h-8 rounded-xl shrink-0 inline-flex items-center justify-center"
                            :class="activeSection === sec.id ? 'bg-white/15 text-gold-brand' : sec.accent"
                            aria-hidden="true"
                        >
                            <!-- Ikon inline seragam -->
                            <svg v-if="sec.id === 'practice'" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25C10.5 5 8.5 4.5 6 4.5a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2c2.5 0 4.5.5 6 1.75m0-15c1.5-1.25 3.5-1.75 6-1.75a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2c-2.5 0-4.5.5-6 1.75m0-15v15" />
                            </svg>
                            <svg v-else-if="sec.id === 'daily'" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                            </svg>
                            <svg v-else-if="sec.id === 'khatam'" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                            </svg>
                            <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h16M7 16v-4m5 4V8m5 8v-6" />
                            </svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs sm:text-sm font-bold leading-tight truncate">{{ sec.title }}</span>
                            <span
                                class="block text-[10px] sm:text-[11px] truncate mt-0.5"
                                :class="activeSection === sec.id ? 'text-warm-white/80' : 'text-ink-muted'"
                            >{{ sec.desc }}</span>
                        </span>
                    </button>
                </nav>

                <!-- Konten Utama per Bagian -->
                <div v-if="storageLoading" class="nurtala-card bg-white rounded-[var(--radius-lg)] p-6 border border-black/5 text-center text-sm text-ink-muted">
                    Menyiapkan halaman belajar...
                </div>

                <MemorizationPracticePanel
                    v-else-if="activeSection === 'practice'"
                    :features="features"
                    :is-online="isOnline"
                    :storage-supported="storageSupported"
                    :surahs="surahs"
                    :surahs-loading="surahsLoading"
                    :surahs-error="surahsError"
                    :surahs-retryable="surahsRetryable"
                    :surahs-retry-after="surahsRetryAfter"
                    :active-surah-detail="activeSurahDetail"
                    :surah-loading="surahLoading"
                    :surah-error="surahError"
                    :surah-retryable="surahRetryable"
                    :surah-retry-after="surahRetryAfter"
                    :memorization-map="memorizationMap"
                    :preferences="preferences"
                    :busy-keys="busyKeys"
                    :last-read="lastRead"
                    @retry-surahs="fetchSurahs"
                    @load-surah="handleLoadSurah"
                    @retry-surah="retryLastSurah"
                    @save-prefs="handleSavePrefs"
                    @set-status="handleSetStatus"
                    @save-note="handleSaveNote"
                    @repeat-ayah="handleRepeatAyah"
                    @apply-range-status="handleApplyRangeStatus"
                    @delete-record="handleDeleteRecord"
                />

                <TargetsAndStatsPanel
                    v-else
                    :mode="activeSection"
                    :storage-supported="storageSupported"
                    :today-key="todayKey"
                    :reading-goal="readingGoal"
                    :daily-summary="dailySummary"
                    :khatam-goals="khatamGoals"
                    :stats="stats"
                    :activities="activities"
                    @save-reading-goal="handleSaveReadingGoal"
                    @delete-reading-goal="handleDeleteReadingGoal"
                    @log-reading="handleLogReading"
                    @save-khatam-goal="handleSaveKhatamGoal"
                    @update-khatam-progress="handleUpdateKhatamProgress"
                    @delete-khatam-goal="handleDeleteKhatamGoal"
                    @delete-activity="handleDeleteActivity"
                />

                <!-- Pengelolaan Data Lokal -->
                <section
                    v-if="storageSupported"
                    class="rounded-[var(--radius-lg)] bg-white border border-black/5 p-4 flex flex-wrap items-center justify-between gap-3 shadow-[var(--shadow-card)]"
                >
                    <div class="text-xs text-ink-muted min-w-0 space-y-1">
                        <p class="font-semibold text-ink-primary">Riwayat Belajar</p>
                        <p>
                            {{ stats.totalTrackedAyahs }} ayat · {{ stats.totalActivities }} aktivitas
                            <span v-if="storageEstimateText"> · {{ storageEstimateText }}</span>
                        </p>
                        <p class="text-[11px] leading-relaxed">
                            Riwayat belajar disimpan di browser perangkat ini dan dapat terhapus bila data browser dibersihkan atau perangkat diganti.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-xl border border-[#E5B8B2] text-[#7D2E25] px-3.5 py-2 text-xs font-semibold hover:bg-[#FDF2F0] transition-colors motion-reduce:transition-none shrink-0"
                        @click="showClearModal = true"
                    >
                        Hapus Riwayat
                    </button>
                </section>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Data Modul Belajar -->
        <div
            v-if="showClearModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="clear-learning-title"
            @keydown.esc="showClearModal = false"
        >
            <div class="w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-[var(--radius-lg)] bg-white p-5 space-y-4 shadow-xl">
                <div class="space-y-1.5">
                    <h2 id="clear-learning-title" class="text-base font-bold text-ink-primary">
                        Hapus Riwayat Belajar?
                    </h2>
                    <p class="text-xs text-ink-muted leading-relaxed">
                        Status hafalan, hitungan ulang, target harian, rencana khatam, dan riwayat aktivitas akan dihapus dari browser ini. <strong>Bookmark dan bacaan terakhir Anda tetap tersimpan.</strong>
                    </p>
                </div>
                <div class="flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        :disabled="clearingData"
                        class="rounded-xl bg-sage-soft text-ink-primary px-4 py-2 text-xs font-semibold"
                        @click="showClearModal = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="clearingData"
                        class="rounded-xl bg-[#7D2E25] text-white px-4 py-2 text-xs font-semibold hover:opacity-90 disabled:opacity-50"
                        @click="confirmClearAllLearning"
                    >
                        {{ clearingData ? 'Menghapus...' : 'Ya, Hapus' }}
                    </button>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
