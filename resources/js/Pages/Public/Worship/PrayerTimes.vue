<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import RegionPickerModal from '@/Components/Worship/RegionPickerModal.vue';
import ImsakiyahCalendarPanel from '@/Components/Worship/ImsakiyahCalendarPanel.vue';
import { useOnlineStatus } from '@/Composables/useOnlineStatus';
import { ROUTES } from '@/Config/routes';
import {
    MONTH_OPTIONS_ID,
    PRIMARY_PRAYER_FIELDS,
    SECONDARY_PRAYER_FIELDS,
    WORSHIP_ENDPOINTS,
    clampHijriOffset,
    fetchWorshipData,
    formatCountdown,
    formatEstimatedHijriDate,
    formatIndonesianDate,
    formatRetrievedAt,
    getLocalDateKey,
    getMonthAdjacent,
    parseIsoDateKey,
    parseTimeToSeconds,
    resolveNextPrayerState,
} from '@/Services/worship/worshipUtils';
import { clearWorshipPrefs, loadWorshipPrefs, saveWorshipPrefs } from '@/Services/indexeddb/worshipStorage';

const props = defineProps({
    policy: {
        type: Object,
        default: () => ({
            content_cache_allowed: false,
            offline_allowed: false,
            attribution: { name: 'EQuran.id', url: 'https://equran.id' },
        }),
    },
    defaultPeriod: {
        type: Object,
        default: () => ({
            month: new Date().getMonth() + 1,
            year: new Date().getFullYear(),
        }),
    },
    initialTab: {
        type: String,
        default: 'salat',
    },
    meta: {
        type: Object,
        required: true,
    },
});

const { isOnline } = useOnlineStatus();

const SHORT_MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const PRAYER_META = {
    imsak: { icon: 'moon', badge: 'Pra-Subuh', iconTint: 'bg-[#FDF3DC] text-[#7A5812]' },
    subuh: { icon: 'sunrise', badge: null, iconTint: 'bg-[#E1F5EE] text-[#075B48]' },
    dzuhur: { icon: 'sun', badge: null, iconTint: 'bg-[#FEF3C7] text-[#92400E]' },
    ashar: { icon: 'cloud-sun', badge: null, iconTint: 'bg-[#E7EFE9] text-[#25312B]' },
    maghrib: { icon: 'sunset', badge: null, iconTint: 'bg-[#FDE8D8] text-[#9A3412]' },
    isya: { icon: 'moon', badge: null, iconTint: 'bg-[#142E2A]/12 text-[#142E2A]' },
    terbit: { icon: 'sunrise', badge: null, iconTint: 'bg-[#FDF3DC] text-[#7A5812]' },
    dhuha: { icon: 'cloud-sun', badge: null, iconTint: 'bg-[#FEF3C7] text-[#92400E]' },
};

const activeTab = ref(props.initialTab === 'imsakiyah' ? 'imsakiyah' : 'salat');
const now = ref(new Date());
const prefsReady = ref(false);

const prayerRegion = ref(null);
const imsakiyahRegion = ref(null);
const hijriOffset = ref(0);

const prayerModalOpen = ref(false);
const prayerProvincesCache = ref([]);
const showImsakInfo = ref(false);
const showClockInfo = ref(false);
const showMonthly = ref(false);
const monthlyViewMode = ref('calendar'); // 'calendar' | 'list'

const activeMonth = ref(props.defaultPeriod?.month || new Date().getMonth() + 1);
const activeYear = ref(props.defaultPeriod?.year || new Date().getFullYear());
const selectedDateKey = ref(getLocalDateKey(new Date()));

const loading = ref(false);
const errorState = ref(null);
const retryCountdown = ref(0);
const scheduleData = ref(null);

let abortController = null;
let retryTimer = null;
let clockTimer = null;

const todayKey = computed(() => getLocalDateKey(now.value));
const isCurrentPeriod = computed(() => {
    const d = now.value;
    return activeMonth.value === d.getMonth() + 1 && activeYear.value === d.getFullYear();
});

const periodLabel = computed(() => {
    const monthName = SHORT_MONTHS_ID[activeMonth.value - 1] || MONTH_OPTIONS_ID[activeMonth.value - 1]?.label || '';
    return `${monthName} ${activeYear.value}`;
});

const scheduleDays = computed(() => (Array.isArray(scheduleData.value?.days) ? scheduleData.value.days : []));

const activeDay = computed(() => {
    if (scheduleDays.value.length === 0) return null;
    return (
        scheduleDays.value.find((item) => item.date === selectedDateKey.value) ||
        scheduleDays.value.find((item) => item.date === todayKey.value) ||
        scheduleDays.value[0]
    );
});

const todayRow = computed(() => scheduleDays.value.find((item) => item.date === todayKey.value) || null);

const nextPrayer = computed(() => resolveNextPrayerState(scheduleDays.value, now.value));

const estimatedHijri = computed(() => formatEstimatedHijriDate(now.value, hijriOffset.value));

const dayProgressPercent = computed(() => {
    const row = todayRow.value;
    if (!row) return 0;
    const startSec = parseTimeToSeconds(row.imsak);
    const endSec = parseTimeToSeconds(row.isya);
    if (startSec === null || endSec === null || endSec <= startSec) return 0;
    const nowSec = now.value.getHours() * 3600 + now.value.getMinutes() * 60 + now.value.getSeconds();
    if (nowSec <= startSec) return 0;
    if (nowSec >= endSec) return 100;
    return Math.round(((nowSec - startSec) / (endSec - startSec)) * 100);
});

const formattedRetrieved = computed(() => formatRetrievedAt(scheduleData.value?.source?.retrieved_at));

function formatShortDate(isoDate) {
    const parsed = parseIsoDateKey(isoDate);
    if (!parsed) return '';
    return `${parsed.getDate()} ${SHORT_MONTHS_ID[parsed.getMonth()]}`;
}

function formatShortDay(dayName) {
    if (typeof dayName !== 'string') return '';
    return dayName.trim().slice(0, 3);
}

function startRetryCountdown(seconds) {
    clearInterval(retryTimer);
    retryCountdown.value = seconds;
    retryTimer = setInterval(() => {
        retryCountdown.value -= 1;
        if (retryCountdown.value <= 0) {
            clearInterval(retryTimer);
            retryTimer = null;
        }
    }, 1000);
}

function selectTab(tab) {
    if (activeTab.value === tab) return;
    activeTab.value = tab;

    if (typeof window !== 'undefined') {
        const url = new URL(window.location.href);
        if (tab === 'imsakiyah') {
            url.searchParams.set('tab', 'imsakiyah');
        } else {
            url.searchParams.delete('tab');
        }
        window.history.replaceState(window.history.state, '', url.toString());
    }
}

async function fetchSchedule(region, month = activeMonth.value, year = activeYear.value) {
    if (!region?.province || !region?.regency) return;

    if (!isOnline.value) {
        errorState.value = {
            message: 'Offline. Cek koneksi.',
            retryable: true,
        };
        return;
    }

    abortController?.abort();
    abortController = new AbortController();
    loading.value = true;
    errorState.value = null;

    const result = await fetchWorshipData(
        WORSHIP_ENDPOINTS.prayerSchedule,
        {
            provinsi: region.province,
            kabkota: region.regency,
            bulan: month,
            tahun: year,
        },
        { signal: abortController.signal },
    );

    if (result.aborted) return;
    loading.value = false;

    if (!result.ok) {
        scheduleData.value = null;
        errorState.value = result.error;
        if (result.error?.retryAfterSeconds) {
            startRetryCountdown(result.error.retryAfterSeconds);
        }
        return;
    }

    scheduleData.value = result.data;
    const loaded = Array.isArray(result.data?.days) ? result.data.days : [];
    const matchToday = loaded.find((item) => item.date === todayKey.value);
    selectedDateKey.value = matchToday ? matchToday.date : (loaded[0]?.date || todayKey.value);
}

async function handlePrayerRegionSelected(region) {
    prayerRegion.value = { ...region };
    await saveWorshipPrefs({ prayer_region: region }).catch(() => {});
    fetchSchedule(region, activeMonth.value, activeYear.value);
}

async function handleImsakiyahRegionChanged(region) {
    imsakiyahRegion.value = { ...region };
    await saveWorshipPrefs({ imsakiyah_region: region }).catch(() => {});
}

async function stepHijriOffset(delta) {
    const next = clampHijriOffset(hijriOffset.value + delta);
    if (next === hijriOffset.value) return;
    hijriOffset.value = next;
    await saveWorshipPrefs({ hijri_offset_days: next }).catch(() => {});
}

function shiftMonth(delta) {
    const next = getMonthAdjacent(activeMonth.value, activeYear.value, delta);
    if (!next || !prayerRegion.value) return;
    activeMonth.value = next.month;
    activeYear.value = next.year;
    fetchSchedule(prayerRegion.value, next.month, next.year);
}

function jumpToToday() {
    const d = now.value;
    const month = d.getMonth() + 1;
    const year = d.getFullYear();
    activeMonth.value = month;
    activeYear.value = year;
    selectedDateKey.value = getLocalDateKey(d);
    if (prayerRegion.value) {
        fetchSchedule(prayerRegion.value, month, year);
    }
}

async function resetRegionPrefs() {
    prayerRegion.value = null;
    imsakiyahRegion.value = null;
    hijriOffset.value = 0;
    scheduleData.value = null;
    errorState.value = null;
    await clearWorshipPrefs().catch(() => {});
}

onMounted(async () => {
    clockTimer = setInterval(() => {
        now.value = new Date();
    }, 1000);

    try {
        const prefs = await loadWorshipPrefs();
        prayerRegion.value = prefs.prayer_region;
        imsakiyahRegion.value = prefs.imsakiyah_region;
        hijriOffset.value = prefs.hijri_offset_days;
    } catch {
        // Biarkan kosong bila penyimpanan browser tidak tersedia
    } finally {
        prefsReady.value = true;
    }

    if (prayerRegion.value) {
        fetchSchedule(prayerRegion.value, activeMonth.value, activeYear.value);
    }
});

onUnmounted(() => {
    clearInterval(clockTimer);
    clearInterval(retryTimer);
    abortController?.abort();
});
</script>

<template>
    <Head>
        <title>{{ meta.title }}</title>
        <meta name="description" :content="meta.description" />
        <link rel="canonical" :href="meta.canonical" />
    </Head>

    <PublicLayout>
        <!-- Header Emerald dengan Animasi Bulan & Bintang Halus -->
        <section class="relative overflow-hidden bg-gradient-to-br from-dark-brand via-emerald-brand to-teal-brand text-warm-white pt-5 pb-12 px-4 lg:px-6">
            <span class="pointer-events-none absolute -top-2 right-5 text-gold-brand/20 worship-float" aria-hidden="true">
                <AppIcon name="moon-stars" :size="68" />
            </span>
            <span class="pointer-events-none absolute bottom-10 left-8 text-gold-brand/30 worship-twinkle" aria-hidden="true">
                <AppIcon name="sparkles" :size="18" />
            </span>

            <div class="relative z-10 mx-auto max-w-[1000px] space-y-4">
                <!-- Top Bar -->
                <div class="flex items-center justify-between gap-2 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <Link
                            :href="ROUTES.worship"
                            class="w-9 h-9 rounded-full bg-white/12 hover:bg-white/22 flex items-center justify-center transition-colors shrink-0"
                            aria-label="Kembali ke Ibadah Harian"
                        >
                            <AppIcon name="back" :size="19" />
                        </Link>
                        <h1 class="text-base sm:text-xl font-bold truncate">
                            Salat &amp; Imsakiyah
                        </h1>
                    </div>

                    <button
                        v-if="activeTab === 'salat'"
                        type="button"
                        class="interactive-card inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/14 hover:bg-white/24 text-warm-white text-xs font-semibold max-w-[130px] sm:max-w-[220px] shrink-0 cursor-pointer"
                        @click="prayerModalOpen = true"
                    >
                        <AppIcon name="map-pin" :size="14" class="text-gold-brand" />
                        <span class="truncate">{{ prayerRegion ? prayerRegion.regency : 'Wilayah' }}</span>
                    </button>
                </div>

                <!-- Segmented Tab Switcher (Sliding Animated Pill) -->
                <div
                    class="relative grid grid-cols-2 p-1 rounded-full bg-black/25 max-w-sm mx-auto"
                    role="tablist"
                    aria-label="Pilih jadwal"
                >
                    <span
                        aria-hidden="true"
                        class="absolute top-1 bottom-1 left-1 w-[calc(50%-4px)] rounded-full bg-warm-white shadow-md transition-transform duration-300"
                        :style="{ transform: activeTab === 'imsakiyah' ? 'translateX(100%)' : 'translateX(0)' }"
                    />
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'salat'"
                        class="relative z-10 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-full text-xs font-bold transition-colors cursor-pointer"
                        :class="activeTab === 'salat' ? 'text-emerald-brand' : 'text-warm-white/85'"
                        @click="selectTab('salat')"
                    >
                        <AppIcon name="clock" :size="15" />
                        <span>Salat</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'imsakiyah'"
                        class="relative z-10 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-full text-xs font-bold transition-colors cursor-pointer"
                        :class="activeTab === 'imsakiyah' ? 'text-emerald-brand' : 'text-warm-white/85'"
                        @click="selectTab('imsakiyah')"
                    >
                        <AppIcon name="moon-stars" :size="15" />
                        <span>Ramadhan</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Konten Utama -->
        <div class="curved-sheet -mt-6 px-3.5 sm:px-4 lg:px-6 pt-5 pb-8">
            <div class="mx-auto max-w-[1000px] min-w-0">
                <Transition name="worship-swap" mode="out-in">
                    <!-- TAB 1: WAKTU SALAT & IMSAK -->
                    <div v-if="activeTab === 'salat'" key="tab-salat" class="space-y-4 min-w-0">
                        <!-- State Belum Ada Wilayah -->
                        <div
                            v-if="prefsReady && !prayerRegion"
                            class="nurtala-card bg-white rounded-[var(--radius-lg)] p-6 border border-black/5 shadow-[var(--shadow-card)] flex flex-col items-center text-center gap-3"
                        >
                            <div class="w-16 h-16 rounded-2xl bg-sage-soft text-emerald-brand flex items-center justify-center worship-float">
                                <AppIcon name="map-pin" :size="30" />
                            </div>
                            <p class="text-sm font-bold text-ink-primary">Pilih wilayah jadwal</p>
                            <button
                                type="button"
                                class="interactive-card inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-emerald-brand text-warm-white text-xs font-semibold cursor-pointer"
                                @click="prayerModalOpen = true"
                            >
                                <AppIcon name="map-pin" :size="15" />
                                Pilih Wilayah
                            </button>
                        </div>

                        <!-- Loading Skeleton -->
                        <div v-else-if="!prefsReady || loading" class="space-y-3" aria-live="polite">
                            <div class="skeleton h-32 rounded-[var(--radius-lg)]" />
                            <div class="grid grid-cols-2 min-[420px]:grid-cols-3 gap-2.5">
                                <div v-for="n in 6" :key="n" class="skeleton h-20 rounded-[var(--radius-md)]" />
                            </div>
                        </div>

                        <!-- Error State -->
                        <div
                            v-else-if="errorState"
                            class="rounded-[var(--radius-lg)] bg-[#FDECEC] text-[#9B1C1C] p-5 flex flex-col items-center text-center gap-3"
                            role="alert"
                        >
                            <AppIcon name="info" :size="26" />
                            <p class="text-xs font-medium max-w-xs leading-relaxed">{{ errorState.message }}</p>
                            <button
                                v-if="errorState.retryable"
                                type="button"
                                :disabled="retryCountdown > 0"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white text-[#9B1C1C] text-xs font-semibold border border-[#9B1C1C]/20 cursor-pointer disabled:opacity-50"
                                @click="fetchSchedule(prayerRegion)"
                            >
                                <AppIcon name="refresh" :size="14" />
                                {{ retryCountdown > 0 ? `${retryCountdown}d` : 'Coba Lagi' }}
                            </button>
                        </div>

                        <template v-else-if="scheduleData && activeDay">
                            <!-- Kartu Hitung Mundur Ringkas + Progress Rentang Imsak–Isya -->
                            <div class="nurtala-card bg-gradient-to-br from-dark-brand to-emerald-brand text-warm-white rounded-[var(--radius-lg)] p-4 sm:p-5 shadow-[var(--shadow-card)] space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="relative flex h-2.5 w-2.5 shrink-0" aria-hidden="true">
                                                <span class="worship-beacon absolute inline-flex h-full w-full rounded-full bg-gold-brand opacity-75" />
                                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-gold-brand" />
                                            </span>
                                            <p class="text-xs font-semibold text-gold-brand truncate">
                                                <template v-if="nextPrayer.status === 'upcoming' || nextPrayer.status === 'tomorrow'">
                                                    {{ nextPrayer.label }} · {{ nextPrayer.time }}
                                                </template>
                                                <template v-else-if="nextPrayer.status === 'not_today'">
                                                    {{ periodLabel }}
                                                </template>
                                                <template v-else>
                                                    Selesai hari ini
                                                </template>
                                            </p>
                                        </div>

                                        <p
                                            v-if="nextPrayer.remainingSeconds !== null"
                                            class="text-3xl sm:text-4xl font-bold tabular-nums tracking-tight leading-none"
                                        >
                                            {{ formatCountdown(nextPrayer.remainingSeconds) }}
                                        </p>
                                        <button
                                            v-else-if="nextPrayer.status === 'not_today'"
                                            type="button"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/14 hover:bg-white/22 text-xs font-semibold cursor-pointer"
                                            @click="jumpToToday"
                                        >
                                            <AppIcon name="calendar" :size="14" />
                                            Hari Ini
                                        </button>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button
                                            type="button"
                                            class="w-8 h-8 rounded-full bg-white/12 hover:bg-white/22 flex items-center justify-center transition-colors cursor-pointer"
                                            aria-label="Muat ulang jadwal"
                                            title="Muat ulang"
                                            @click="fetchSchedule(prayerRegion)"
                                        >
                                            <AppIcon name="refresh" :size="15" />
                                        </button>
                                        <button
                                            type="button"
                                            class="w-8 h-8 rounded-full bg-white/12 hover:bg-white/22 flex items-center justify-center transition-colors cursor-pointer"
                                            aria-label="Info jam perangkat"
                                            title="Info waktu"
                                            :aria-expanded="showClockInfo"
                                            @click="showClockInfo = !showClockInfo"
                                        >
                                            <AppIcon :name="showClockInfo ? 'chevron-up' : 'info'" :size="15" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Progress Bar Harian (Imsak -> Isya aktual) -->
                                <div v-if="todayRow && isCurrentPeriod" class="space-y-1">
                                    <div class="h-1.5 w-full rounded-full bg-white/15 overflow-hidden">
                                        <div
                                            class="worship-bar-fill h-full rounded-full bg-gold-brand"
                                            :style="{ width: `${dayProgressPercent}%` }"
                                        />
                                    </div>
                                    <div class="flex items-center justify-between text-[10px] text-warm-white/70 tabular-nums">
                                        <span class="inline-flex items-center gap-1">
                                            <AppIcon name="moon" :size="11" /> {{ todayRow.imsak }}
                                        </span>
                                        <span class="inline-flex items-center gap-1">
                                            <AppIcon name="moon" :size="11" /> {{ todayRow.isya }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Baris Perkiraan Hijriah + Stepper ±2 -->
                                <div v-if="estimatedHijri" class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/12">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <AppIcon name="calendar" :size="14" class="text-gold-brand" />
                                        <span class="text-xs font-semibold truncate">{{ estimatedHijri.formatted }}</span>
                                        <span class="rounded-full bg-gold-brand/20 text-gold-brand text-[9px] font-bold px-2 py-0.5 shrink-0">
                                            Perkiraan
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0" role="group" aria-label="Penyesuaian tanggal Hijriah">
                                        <button
                                            type="button"
                                            :disabled="hijriOffset <= -2"
                                            class="w-7 h-7 rounded-full bg-white/12 hover:bg-white/22 disabled:opacity-30 flex items-center justify-center cursor-pointer disabled:cursor-not-allowed"
                                            aria-label="Kurangi 1 hari Hijriah"
                                            @click="stepHijriOffset(-1)"
                                        >
                                            <AppIcon name="minus" :size="13" />
                                        </button>
                                        <span class="w-6 text-center text-[11px] font-bold tabular-nums">
                                            {{ hijriOffset > 0 ? `+${hijriOffset}` : hijriOffset }}
                                        </span>
                                        <button
                                            type="button"
                                            :disabled="hijriOffset >= 2"
                                            class="w-7 h-7 rounded-full bg-white/12 hover:bg-white/22 disabled:opacity-30 flex items-center justify-center cursor-pointer disabled:cursor-not-allowed"
                                            aria-label="Tambah 1 hari Hijriah"
                                            @click="stepHijriOffset(1)"
                                        >
                                            <AppIcon name="plus" :size="13" />
                                        </button>
                                    </div>
                                </div>

                                <Transition name="worship-pop">
                                    <p
                                        v-if="showClockInfo"
                                        class="rounded-xl bg-white/10 px-3 py-2 text-[11px] text-warm-white/90"
                                        role="note"
                                    >
                                        Mengikuti jam perangkat ({{ prayerRegion?.regency }}).
                                    </p>
                                </Transition>
                            </div>

                            <!-- Label Tanggal Aktif -->
                            <div class="flex items-center justify-between gap-2 px-1">
                                <p class="inline-flex items-center gap-1.5 text-xs font-bold text-ink-primary min-w-0 truncate">
                                    <AppIcon name="calendar" :size="14" class="text-emerald-brand" />
                                    <span class="truncate">{{ formatIndonesianDate(activeDay.date) }}</span>
                                </p>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#7A5812] shrink-0 cursor-pointer"
                                    :aria-expanded="showImsakInfo"
                                    @click="showImsakInfo = !showImsakInfo"
                                >
                                    <AppIcon name="info" :size="13" />
                                    <span>Imsak</span>
                                </button>
                            </div>

                            <Transition name="worship-pop">
                                <p
                                    v-if="showImsakInfo"
                                    class="rounded-[var(--radius-md)] bg-[#FDF3DC] border border-gold-brand/35 px-3 py-2 text-[11px] text-[#7A5812]"
                                    role="note"
                                >
                                    Imsak: batas bersiap sebelum Subuh (terpisah dari waktu Subuh).
                                </p>
                            </Transition>

                            <!-- 6 Kartu Waktu Salat & Imsak (Ikon + Angka Besar) -->
                            <div class="grid grid-cols-2 min-[420px]:grid-cols-3 gap-2.5">
                                <article
                                    v-for="(field, idx) in PRIMARY_PRAYER_FIELDS"
                                    :key="field.key"
                                    class="worship-tile-pop rounded-[var(--radius-md)] p-3 border transition-all duration-200 flex flex-col gap-2 min-w-0"
                                    :style="{ '--tile-idx': idx }"
                                    :class="
                                        activeDay.date === todayKey && nextPrayer.activeKey === field.key
                                            ? 'bg-emerald-brand text-warm-white border-emerald-brand ring-2 ring-gold-brand shadow-[var(--shadow-card)]'
                                            : 'bg-white text-ink-primary border-black/6 shadow-[var(--shadow-card)]'
                                    "
                                >
                                    <div class="flex items-center justify-between gap-1.5">
                                        <span
                                            class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0"
                                            :class="
                                                activeDay.date === todayKey && nextPrayer.activeKey === field.key
                                                    ? 'bg-gold-brand/25 text-gold-brand worship-icon-active'
                                                    : PRAYER_META[field.key].iconTint
                                            "
                                        >
                                            <AppIcon :name="PRAYER_META[field.key].icon" :size="16" />
                                        </span>
                                        <AppIcon
                                            v-if="activeDay.date === todayKey && nextPrayer.activeKey === field.key"
                                            name="sparkles"
                                            :size="14"
                                            class="text-gold-brand worship-twinkle"
                                        />
                                        <span
                                            v-else-if="PRAYER_META[field.key].badge"
                                            class="rounded-full bg-[#FDF3DC] text-[#7A5812] text-[9px] font-bold px-2 py-0.5 shrink-0"
                                        >
                                            {{ PRAYER_META[field.key].badge }}
                                        </span>
                                    </div>

                                    <div>
                                        <p
                                            class="text-[11px] font-medium"
                                            :class="activeDay.date === todayKey && nextPrayer.activeKey === field.key ? 'text-warm-white/80' : 'text-ink-muted'"
                                        >
                                            {{ field.label }}
                                        </p>
                                        <p class="text-xl font-bold tabular-nums leading-tight">
                                            {{ activeDay[field.key] }}
                                        </p>
                                    </div>
                                </article>
                            </div>

                            <!-- 2 Chip Tambahan: Terbit & Dhuha -->
                            <div class="grid grid-cols-2 gap-2.5">
                                <div
                                    v-for="field in SECONDARY_PRAYER_FIELDS"
                                    :key="field.key"
                                    class="rounded-[var(--radius-md)] bg-white border border-black/6 px-3.5 py-2.5 flex items-center justify-between gap-2 shadow-sm min-w-0"
                                >
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span
                                            class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0"
                                            :class="PRAYER_META[field.key].iconTint"
                                        >
                                            <AppIcon :name="PRAYER_META[field.key].icon" :size="14" />
                                        </span>
                                        <span class="text-xs font-semibold text-ink-muted truncate">{{ field.label }}</span>
                                    </div>
                                    <span class="text-sm font-bold tabular-nums text-ink-primary shrink-0">
                                        {{ activeDay[field.key] }}
                                    </span>
                                </div>
                            </div>

                            <!-- Kontrol Kalender Bulanan Ringkas -->
                            <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-3 sm:p-4 border border-black/5 shadow-[var(--shadow-card)] space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            class="w-8 h-8 rounded-full bg-sage-soft/80 hover:bg-sage-soft text-emerald-brand flex items-center justify-center cursor-pointer"
                                            aria-label="Bulan sebelumnya"
                                            @click="shiftMonth(-1)"
                                        >
                                            <AppIcon name="chevron-left" :size="16" />
                                        </button>
                                        <span class="min-w-[82px] text-center text-xs font-bold text-ink-primary">
                                            {{ periodLabel }}
                                        </span>
                                        <button
                                            type="button"
                                            class="w-8 h-8 rounded-full bg-sage-soft/80 hover:bg-sage-soft text-emerald-brand flex items-center justify-center cursor-pointer"
                                            aria-label="Bulan berikutnya"
                                            @click="shiftMonth(1)"
                                        >
                                            <AppIcon name="chevron-right" :size="16" />
                                        </button>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-sage-soft/80 hover:bg-sage-soft text-emerald-brand cursor-pointer"
                                            :aria-expanded="showMonthly"
                                            @click="showMonthly = !showMonthly"
                                        >
                                            <AppIcon name="calendar" :size="14" />
                                            <span>{{ showMonthly ? 'Tutup' : 'Bulanan' }}</span>
                                        </button>

                                        <button
                                            v-if="showMonthly"
                                            type="button"
                                            class="w-8 h-8 rounded-full bg-sage-soft/80 hover:bg-sage-soft text-emerald-brand flex items-center justify-center cursor-pointer"
                                            :aria-label="monthlyViewMode === 'calendar' ? 'Ubah ke daftar' : 'Ubah ke kalender'"
                                            @click="monthlyViewMode = monthlyViewMode === 'calendar' ? 'list' : 'calendar'"
                                        >
                                            <AppIcon :name="monthlyViewMode === 'calendar' ? 'list' : 'grid'" :size="14" />
                                        </button>

                                        <button
                                            type="button"
                                            class="w-8 h-8 rounded-full bg-warm-white border border-black/8 text-ink-muted hover:text-[#9B1C1C] flex items-center justify-center cursor-pointer"
                                            aria-label="Hapus pilihan wilayah tersimpan"
                                            title="Reset wilayah"
                                            @click="resetRegionPrefs"
                                        >
                                            <AppIcon name="rotate-ccw" :size="14" />
                                        </button>
                                    </div>
                                </div>

                                <Transition name="worship-swap" mode="out-in">
                                    <div v-if="showMonthly && monthlyViewMode === 'calendar'" key="m-cal" class="grid grid-cols-5 min-[420px]:grid-cols-6 md:grid-cols-7 lg:grid-cols-10 gap-1.5">
                                        <button
                                            v-for="(day, idx) in scheduleDays"
                                            :key="day.date"
                                            type="button"
                                            class="worship-tile-pop rounded-xl border min-h-[48px] py-1.5 px-1 flex flex-col items-center justify-center transition-all cursor-pointer active:scale-95"
                                            :style="{ '--tile-idx': Math.min(idx, 18) }"
                                            :class="
                                                activeDay.date === day.date
                                                    ? 'bg-emerald-brand text-warm-white border-emerald-brand ring-2 ring-gold-brand'
                                                    : day.date === todayKey
                                                      ? 'bg-[#FDF3DC] text-[#7A5812] border-gold-brand/60 font-bold'
                                                      : 'bg-warm-white text-ink-primary border-black/8 hover:bg-sage-soft/75'
                                            "
                                            @click="selectedDateKey = day.date"
                                        >
                                            <span class="text-xs font-bold tabular-nums">{{ day.day }}</span>
                                            <span
                                                class="text-[9px]"
                                                :class="activeDay.date === day.date ? 'text-warm-white/80' : 'text-ink-muted'"
                                            >
                                                {{ formatShortDay(day.day_name) }}
                                            </span>
                                        </button>
                                    </div>

                                    <div v-else-if="showMonthly && monthlyViewMode === 'list'" key="m-list" class="divide-y divide-black/6 max-h-80 overflow-y-auto overflow-x-hidden">
                                        <button
                                            v-for="day in scheduleDays"
                                            :key="day.date"
                                            type="button"
                                            class="w-full py-2 px-2 flex items-center justify-between gap-2 text-left text-xs rounded-lg transition-colors cursor-pointer"
                                            :class="activeDay.date === day.date ? 'bg-sage-soft/80 font-bold' : 'hover:bg-warm-white'"
                                            @click="selectedDateKey = day.date"
                                        >
                                            <span class="truncate text-ink-primary">
                                                {{ formatShortDay(day.day_name) }}, {{ formatShortDate(day.date) }}
                                            </span>
                                            <span class="flex items-center gap-2 tabular-nums shrink-0 text-[11px]">
                                                <span class="inline-flex items-center gap-0.5 text-[#7A5812]">
                                                    <AppIcon name="moon" :size="11" />{{ day.imsak }}
                                                </span>
                                                <span class="inline-flex items-center gap-0.5 text-emerald-brand">
                                                    <AppIcon name="sunset" :size="11" />{{ day.maghrib }}
                                                </span>
                                            </span>
                                        </button>
                                    </div>
                                </Transition>
                            </section>

                            <!-- Atribusi Ringkas -->
                            <p class="text-[11px] text-ink-muted text-center flex flex-wrap items-center justify-center gap-1">
                                <AppIcon name="info" :size="12" />
                                <a
                                    :href="scheduleData.source?.attribution?.url || policy?.attribution?.url || 'https://equran.id'"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-semibold text-emerald-brand underline underline-offset-2"
                                >{{ scheduleData.source?.attribution?.name || policy?.attribution?.name || 'EQuran.id' }}</a>
                                <template v-if="formattedRetrieved"> · {{ formattedRetrieved }}</template>
                            </p>
                        </template>
                    </div>

                    <!-- TAB 2: KALENDER IMSAKIYAH RAMADHAN -->
                    <ImsakiyahCalendarPanel
                        v-else
                        key="tab-ramadhan"
                        :is-online="isOnline"
                        :saved-region="imsakiyahRegion"
                        @region-changed="handleImsakiyahRegionChanged"
                    />
                </Transition>
            </div>
        </div>

        <RegionPickerModal
            :open="prayerModalOpen"
            title="Wilayah Jadwal Salat"
            subtitle="Pilih provinsi dan kabupaten/kota."
            :provinces-endpoint="WORSHIP_ENDPOINTS.prayerProvinces"
            :regencies-endpoint="WORSHIP_ENDPOINTS.prayerRegencies"
            :initial-province="prayerRegion?.province || ''"
            :initial-regency="prayerRegion?.regency || ''"
            :cached-provinces="prayerProvincesCache"
            :is-online="isOnline"
            @close="prayerModalOpen = false"
            @select="handlePrayerRegionSelected"
            @provinces-loaded="prayerProvincesCache = $event"
        />
    </PublicLayout>
</template>
