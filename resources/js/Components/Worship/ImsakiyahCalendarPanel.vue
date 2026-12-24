<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import RegionPickerModal from '@/Components/Worship/RegionPickerModal.vue';
import {
    WORSHIP_ENDPOINTS,
    fetchWorshipData,
    formatIndonesianDate,
    formatRetrievedAt,
    getLocalDateKey,
    parseIsoDateKey,
} from '@/Services/worship/worshipUtils';

const props = defineProps({
    isOnline: { type: Boolean, default: true },
    savedRegion: { type: Object, default: null },
});

const emit = defineEmits(['region-changed']);

const SHORT_MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const DETAIL_TIME_ITEMS = [
    { key: 'subuh', label: 'Subuh', icon: 'sunrise', tint: 'bg-[#E1F5EE] text-[#075B48]' },
    { key: 'terbit', label: 'Terbit', icon: 'sunrise', tint: 'bg-[#FDF3DC] text-[#7A5812]' },
    { key: 'dhuha', label: 'Dhuha', icon: 'cloud-sun', tint: 'bg-[#FDF3DC] text-[#9A6E14]' },
    { key: 'dzuhur', label: 'Dzuhur', icon: 'sun', tint: 'bg-[#FEF3C7] text-[#92400E]' },
    { key: 'ashar', label: 'Ashar', icon: 'cloud-sun', tint: 'bg-[#E7EFE9] text-[#25312B]' },
    { key: 'isya', label: 'Isya', icon: 'moon', tint: 'bg-[#142E2A]/10 text-[#142E2A]' },
];

const modalOpen = ref(false);
const cachedProvinces = ref([]);
const viewMode = ref('calendar'); // 'calendar' | 'list'
const showEstimateInfo = ref(false);

const selectedRegion = ref(props.savedRegion ? { ...props.savedRegion } : null);
const selectedDayNum = ref(1);
const calendarRenderKey = ref(0);

const loading = ref(false);
const errorState = ref(null);
const retryCountdown = ref(0);
const imsakiyahData = ref(null);

let abortController = null;
let retryTimer = null;

const todayKey = getLocalDateKey(new Date());

const days = computed(() => (Array.isArray(imsakiyahData.value?.days) ? imsakiyahData.value.days : []));

const selectedDay = computed(() => {
    if (days.value.length === 0) return null;
    return days.value.find((item) => item.ramadan_day === selectedDayNum.value) || days.value[0];
});

const canGoPrev = computed(() => selectedDay.value && selectedDay.value.ramadan_day > 1);
const canGoNext = computed(() => selectedDay.value && selectedDay.value.ramadan_day < days.value.length);

const formattedRetrieved = computed(() => formatRetrievedAt(imsakiyahData.value?.source?.retrieved_at));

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

function getTileAccentIcon(day) {
    if (day.ramadan_day === 1) return 'moon-stars';
    if (day.ramadan_day === 15 || day.ramadan_day === days.value.length) return 'star';
    return null;
}

function pickDay(dayNum) {
    selectedDayNum.value = dayNum;
}

function stepDay(delta) {
    const next = selectedDayNum.value + delta;
    if (next >= 1 && next <= days.value.length) {
        selectedDayNum.value = next;
    }
}

async function fetchImsakiyah(region) {
    if (!region?.province || !region?.regency) return;

    if (!props.isOnline) {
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
        WORSHIP_ENDPOINTS.imsakiyah,
        {
            provinsi: region.province,
            kabkota: region.regency,
        },
        { signal: abortController.signal },
    );

    if (result.aborted) return;
    loading.value = false;

    if (!result.ok) {
        imsakiyahData.value = null;
        errorState.value = result.error;
        if (result.error?.retryAfterSeconds) {
            startRetryCountdown(result.error.retryAfterSeconds);
        }
        return;
    }

    imsakiyahData.value = result.data;
    const loadedDays = Array.isArray(result.data?.days) ? result.data.days : [];
    const todayMatch = loadedDays.find((item) => item.gregorian_date === todayKey);
    selectedDayNum.value = todayMatch ? todayMatch.ramadan_day : (loadedDays[0]?.ramadan_day ?? 1);
    calendarRenderKey.value += 1;
}

function handleRegionSelected(region) {
    selectedRegion.value = { ...region };
    emit('region-changed', region);
    fetchImsakiyah(region);
}

watch(
    () => props.savedRegion,
    (next) => {
        if (!next?.province || !next?.regency) return;
        const changed =
            !selectedRegion.value ||
            selectedRegion.value.province !== next.province ||
            selectedRegion.value.regency !== next.regency;

        if (changed) {
            selectedRegion.value = { ...next };
            fetchImsakiyah(selectedRegion.value);
        }
    },
    { immediate: true },
);

onUnmounted(() => {
    abortController?.abort();
    clearInterval(retryTimer);
});
</script>

<template>
    <div class="space-y-4 min-w-0">
        <!-- Toolbar Ringkas Berbasis Ikon -->
        <div class="nurtala-card bg-white rounded-[var(--radius-lg)] p-3 sm:p-4 border border-black/5 shadow-[var(--shadow-card)] space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <button
                    type="button"
                    class="interactive-card inline-flex items-center gap-2 px-3 py-2 rounded-full bg-sage-soft/75 hover:bg-sage-soft text-emerald-brand text-xs font-semibold min-w-0 max-w-full cursor-pointer"
                    @click="modalOpen = true"
                >
                    <AppIcon name="map-pin" :size="15" />
                    <span class="truncate">
                        {{ selectedRegion ? selectedRegion.regency : 'Pilih Wilayah' }}
                    </span>
                </button>

                <div class="flex items-center gap-1.5 shrink-0">
                    <!-- Toggle Kalender / Daftar -->
                    <div
                        class="relative inline-grid grid-cols-2 p-1 rounded-full bg-sage-soft/80"
                        role="group"
                        aria-label="Mode tampilan imsakiyah"
                    >
                        <span
                            aria-hidden="true"
                            class="absolute top-1 bottom-1 left-1 w-[calc(50%-4px)] rounded-full bg-emerald-brand shadow-sm transition-transform duration-200"
                            :style="{ transform: viewMode === 'list' ? 'translateX(100%)' : 'translateX(0)' }"
                        />
                        <button
                            type="button"
                            class="relative z-10 w-8 h-7 rounded-full flex items-center justify-center transition-colors cursor-pointer"
                            :class="viewMode === 'calendar' ? 'text-warm-white' : 'text-emerald-brand'"
                            aria-label="Tampilan kalender"
                            title="Kalender"
                            :aria-pressed="viewMode === 'calendar'"
                            @click="viewMode = 'calendar'"
                        >
                            <AppIcon name="grid" :size="15" />
                        </button>
                        <button
                            type="button"
                            class="relative z-10 w-8 h-7 rounded-full flex items-center justify-center transition-colors cursor-pointer"
                            :class="viewMode === 'list' ? 'text-warm-white' : 'text-emerald-brand'"
                            aria-label="Tampilan daftar"
                            title="Daftar"
                            :aria-pressed="viewMode === 'list'"
                            @click="viewMode = 'list'"
                        >
                            <AppIcon name="list" :size="15" />
                        </button>
                    </div>

                    <button
                        v-if="selectedRegion"
                        type="button"
                        class="w-9 h-9 rounded-full bg-sage-soft/80 hover:bg-sage-soft text-emerald-brand flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                        :disabled="loading"
                        aria-label="Muat ulang imsakiyah"
                        title="Muat ulang"
                        @click="fetchImsakiyah(selectedRegion)"
                    >
                        <AppIcon name="refresh" :size="16" :class="{ 'animate-spin': loading }" />
                    </button>

                    <button
                        v-if="imsakiyahData"
                        type="button"
                        class="w-9 h-9 rounded-full bg-[#FDF3DC] text-[#7A5812] flex items-center justify-center transition-colors cursor-pointer"
                        aria-label="Informasi perkiraan Ramadhan"
                        title="Info perkiraan"
                        :aria-expanded="showEstimateInfo"
                        @click="showEstimateInfo = !showEstimateInfo"
                    >
                        <AppIcon :name="showEstimateInfo ? 'chevron-up' : 'info'" :size="16" />
                    </button>
                </div>
            </div>

            <!-- Baris Ringkas Periode Ramadhan + Status Perkiraan -->
            <div v-if="imsakiyahData" class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-black/6">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-[#142E2A] text-gold-brand flex items-center justify-center shrink-0">
                        <AppIcon name="moon-stars" :size="15" />
                    </span>
                    <p class="text-xs sm:text-sm font-bold text-ink-primary truncate">
                        Ramadhan {{ imsakiyahData.hijri_year }} H · {{ imsakiyahData.gregorian_year }}
                    </p>
                </div>
                <span
                    v-if="imsakiyahData.is_estimate"
                    class="inline-flex items-center gap-1 rounded-full bg-[#FDF3DC] text-[#7A5812] border border-gold-brand/40 text-[10px] font-bold px-2.5 py-0.5 shrink-0"
                >
                    <AppIcon name="sparkles" :size="11" />
                    Perkiraan
                </span>
            </div>

            <!-- Popover Catatan Sidang Isbat (ringkas, muncul saat klik ikon info) -->
            <Transition name="worship-pop">
                <div
                    v-if="showEstimateInfo && imsakiyahData"
                    class="rounded-[var(--radius-md)] bg-[#FDF3DC]/80 border border-gold-brand/35 px-3 py-2.5 text-[11px] text-[#7A5812] space-y-1"
                    role="note"
                >
                    <p class="font-semibold flex items-center gap-1.5">
                        <AppIcon name="calendar" :size="13" />
                        {{ formatShortDate(imsakiyahData.start_date) }} – {{ formatShortDate(imsakiyahData.end_date) }} {{ imsakiyahData.gregorian_year }}
                    </p>
                    <p v-if="imsakiyahData.note" class="leading-relaxed">
                        {{ imsakiyahData.note }}
                    </p>
                </div>
            </Transition>
        </div>

        <!-- State Belum Pilih Wilayah -->
        <div
            v-if="!selectedRegion"
            class="nurtala-card bg-white rounded-[var(--radius-lg)] p-6 border border-black/5 shadow-[var(--shadow-card)] flex flex-col items-center text-center gap-3"
        >
            <div class="w-16 h-16 rounded-2xl bg-[#142E2A] text-gold-brand flex items-center justify-center worship-float">
                <AppIcon name="moon-stars" :size="30" />
            </div>
            <p class="text-sm font-bold text-ink-primary">Imsakiyah Ramadhan</p>
            <button
                type="button"
                class="interactive-card inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-emerald-brand text-warm-white text-xs font-semibold cursor-pointer"
                @click="modalOpen = true"
            >
                <AppIcon name="map-pin" :size="15" />
                Pilih Wilayah
            </button>
        </div>

        <!-- Loading Skeleton Kalender -->
        <div v-else-if="loading" class="space-y-3" aria-live="polite">
            <div class="skeleton h-44 rounded-[var(--radius-lg)]" />
            <div class="grid grid-cols-5 sm:grid-cols-6 md:grid-cols-7 gap-2">
                <div v-for="n in 15" :key="n" class="skeleton h-14 rounded-xl" />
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
                @click="fetchImsakiyah(selectedRegion)"
            >
                <AppIcon name="refresh" :size="14" />
                {{ retryCountdown > 0 ? `${retryCountdown}d` : 'Coba Lagi' }}
            </button>
        </div>

        <template v-else-if="imsakiyahData && selectedDay">
            <!-- Kartu Sorotan Hari Ramadhan Terpilih (Animasi Swap) -->
            <div class="nurtala-card bg-gradient-to-br from-dark-brand via-[#113C33] to-emerald-brand text-warm-white rounded-[var(--radius-lg)] p-4 shadow-[var(--shadow-card)] relative overflow-hidden">
                <span class="pointer-events-none absolute top-3 right-3 text-gold-brand/25 worship-twinkle" aria-hidden="true">
                    <AppIcon name="sparkles" :size="22" />
                </span>

                <div class="flex items-center justify-between gap-2 mb-3">
                    <button
                        type="button"
                        :disabled="!canGoPrev"
                        class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 disabled:opacity-30 flex items-center justify-center transition-colors shrink-0 cursor-pointer disabled:cursor-not-allowed"
                        aria-label="Hari sebelumnya"
                        @click="stepDay(-1)"
                    >
                        <AppIcon name="chevron-left" :size="18" />
                    </button>

                    <Transition name="worship-swap" mode="out-in">
                        <div :key="`hdr-${selectedDay.ramadan_day}`" class="text-center min-w-0">
                            <p class="inline-flex items-center gap-1.5 text-sm sm:text-base font-bold text-gold-brand">
                                <AppIcon name="moon" :size="15" />
                                {{ selectedDay.ramadan_day }} Ramadhan
                            </p>
                            <p class="text-[11px] text-warm-white/75 truncate">
                                {{ formatShortDay(selectedDay.day_name) }}, {{ formatIndonesianDate(selectedDay.gregorian_date) }}
                            </p>
                        </div>
                    </Transition>

                    <button
                        type="button"
                        :disabled="!canGoNext"
                        class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 disabled:opacity-30 flex items-center justify-center transition-colors shrink-0 cursor-pointer disabled:cursor-not-allowed"
                        aria-label="Hari berikutnya"
                        @click="stepDay(1)"
                    >
                        <AppIcon name="chevron-right" :size="18" />
                    </button>
                </div>

                <Transition name="worship-swap" mode="out-in">
                    <div :key="`body-${selectedDay.ramadan_day}`" class="space-y-2.5">
                        <!-- 2 Sorotan Utama: Imsak & Maghrib -->
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="rounded-[var(--radius-md)] bg-gold-brand/15 border border-gold-brand/35 px-3 py-2.5 flex items-center justify-between gap-2 min-w-0">
                                <div class="min-w-0">
                                    <p class="text-[10px] uppercase tracking-wider text-gold-brand font-bold">Imsak</p>
                                    <p class="text-lg sm:text-xl font-bold tabular-nums text-warm-white leading-tight">
                                        {{ selectedDay.imsak }}
                                    </p>
                                </div>
                                <span class="w-8 h-8 rounded-full bg-gold-brand/20 text-gold-brand flex items-center justify-center shrink-0">
                                    <AppIcon name="moon" :size="16" />
                                </span>
                            </div>

                            <div class="rounded-[var(--radius-md)] bg-white/10 border border-white/15 px-3 py-2.5 flex items-center justify-between gap-2 min-w-0">
                                <div class="min-w-0">
                                    <p class="text-[10px] uppercase tracking-wider text-[#B6F0DD] font-bold">Maghrib</p>
                                    <p class="text-lg sm:text-xl font-bold tabular-nums text-warm-white leading-tight">
                                        {{ selectedDay.maghrib }}
                                    </p>
                                </div>
                                <span class="w-8 h-8 rounded-full bg-white/15 text-[#B6F0DD] flex items-center justify-center shrink-0">
                                    <AppIcon name="sunset" :size="16" />
                                </span>
                            </div>
                        </div>

                        <!-- 6 Waktu Lainnya Berbasis Ikon -->
                        <div class="grid grid-cols-3 sm:grid-cols-6 gap-1.5">
                            <div
                                v-for="item in DETAIL_TIME_ITEMS"
                                :key="item.key"
                                class="rounded-xl bg-white/8 border border-white/10 py-2 px-1.5 text-center space-y-0.5 min-w-0"
                            >
                                <div class="flex items-center justify-center gap-1 text-[10px] text-warm-white/75">
                                    <AppIcon :name="item.icon" :size="12" />
                                    <span class="truncate">{{ item.label }}</span>
                                </div>
                                <p class="text-xs font-bold tabular-nums text-warm-white">
                                    {{ selectedDay[item.key] }}
                                </p>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>

            <!-- Switch Animasi: Grid Kalender Visual vs Daftar Ringkas -->
            <Transition name="worship-swap" mode="out-in">
                <section
                    v-if="viewMode === 'calendar'"
                    :key="`cal-${calendarRenderKey}`"
                    class="nurtala-card bg-white rounded-[var(--radius-lg)] p-3 sm:p-4 border border-black/5 shadow-[var(--shadow-card)] space-y-3"
                    aria-label="Kalender Imsakiyah Ramadhan"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-brand">
                            <AppIcon name="calendar" :size="15" />
                            <span>{{ days.length }} Hari</span>
                        </p>
                        <div class="flex items-center gap-2 text-[10px] text-ink-muted">
                            <span class="inline-flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-brand" />
                                Aktif
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <AppIcon name="star" :size="11" class="text-gold-brand" />
                                Penanda
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-5 min-[420px]:grid-cols-6 md:grid-cols-7 lg:grid-cols-10 gap-1.5 sm:gap-2">
                        <button
                            v-for="(day, idx) in days"
                            :key="day.ramadan_day"
                            type="button"
                            class="worship-tile-pop relative rounded-xl border min-h-[56px] px-1 py-1.5 flex flex-col items-center justify-center gap-0.5 transition-all duration-200 cursor-pointer active:scale-95"
                            :style="{ '--tile-idx': Math.min(idx, 20) }"
                            :class="
                                selectedDay.ramadan_day === day.ramadan_day
                                    ? 'bg-emerald-brand text-warm-white border-emerald-brand ring-2 ring-gold-brand shadow-[var(--shadow-card)] -translate-y-0.5'
                                    : day.gregorian_date === todayKey
                                      ? 'bg-[#FDF3DC] text-[#7A5812] border-gold-brand/60 font-semibold'
                                      : 'bg-warm-white text-ink-primary border-black/8 hover:bg-sage-soft/75 hover:border-emerald-brand/30'
                            "
                            :aria-label="`${day.ramadan_day} Ramadhan, ${formatShortDate(day.gregorian_date)}, Imsak ${day.imsak}, Maghrib ${day.maghrib}`"
                            :aria-pressed="selectedDay.ramadan_day === day.ramadan_day"
                            @click="pickDay(day.ramadan_day)"
                        >
                            <span
                                v-if="day.gregorian_date === todayKey"
                                class="absolute top-1 left-1 w-1.5 h-1.5 rounded-full bg-gold-brand"
                                aria-hidden="true"
                            />
                            <AppIcon
                                v-if="getTileAccentIcon(day)"
                                :name="getTileAccentIcon(day)"
                                :size="10"
                                class="absolute top-1 right-1"
                                :class="
                                    selectedDay.ramadan_day === day.ramadan_day
                                        ? 'text-gold-brand worship-icon-active'
                                        : 'text-gold-brand/90'
                                "
                            />
                            <span class="text-sm font-bold tabular-nums leading-none">
                                {{ day.ramadan_day }}
                            </span>
                            <span
                                class="text-[9px] leading-tight tabular-nums"
                                :class="selectedDay.ramadan_day === day.ramadan_day ? 'text-warm-white/80' : 'text-ink-muted'"
                            >
                                {{ formatShortDate(day.gregorian_date) }}
                            </span>
                        </button>
                    </div>
                </section>

                <!-- Mode Daftar Ringkas -->
                <section
                    v-else
                    key="list-view"
                    class="nurtala-card bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] overflow-hidden"
                    aria-label="Daftar Imsakiyah Ramadhan"
                >
                    <!-- Mobile List (tanpa scroll horizontal) -->
                    <div class="md:hidden divide-y divide-black/6">
                        <button
                            v-for="day in days"
                            :key="day.ramadan_day"
                            type="button"
                            class="w-full px-3 py-2.5 flex items-center justify-between gap-2 text-left transition-colors cursor-pointer"
                            :class="
                                selectedDay.ramadan_day === day.ramadan_day
                                    ? 'bg-sage-soft/85'
                                    : 'bg-white hover:bg-warm-white'
                            "
                            @click="pickDay(day.ramadan_day)"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span
                                    class="w-8 h-8 rounded-lg text-xs font-bold tabular-nums flex items-center justify-center shrink-0"
                                    :class="
                                        selectedDay.ramadan_day === day.ramadan_day
                                            ? 'bg-emerald-brand text-warm-white'
                                            : 'bg-sage-soft text-emerald-brand'
                                    "
                                >
                                    {{ day.ramadan_day }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-ink-primary truncate">
                                        {{ formatShortDay(day.day_name) }}, {{ formatShortDate(day.gregorian_date) }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0 text-[11px] tabular-nums">
                                <span class="inline-flex items-center gap-1 font-bold text-[#7A5812]">
                                    <AppIcon name="moon" :size="12" />
                                    {{ day.imsak }}
                                </span>
                                <span class="inline-flex items-center gap-1 font-bold text-emerald-brand">
                                    <AppIcon name="sunset" :size="12" />
                                    {{ day.maghrib }}
                                </span>
                            </div>
                        </button>
                    </div>

                    <!-- Desktop Table -->
                    <div class="hidden md:block">
                        <table class="w-full text-xs border-collapse">
                            <thead class="bg-sage-soft/80 text-emerald-brand">
                                <tr>
                                    <th class="py-2.5 px-3 text-left font-semibold">
                                        <span class="inline-flex items-center gap-1">
                                            <AppIcon name="calendar" :size="13" /> Hari
                                        </span>
                                    </th>
                                    <th class="py-2.5 px-2 text-center font-semibold">
                                        <span class="inline-flex items-center gap-1">
                                            <AppIcon name="moon" :size="13" /> Imsak
                                        </span>
                                    </th>
                                    <th class="py-2.5 px-2 text-center font-semibold">
                                        <span class="inline-flex items-center gap-1">
                                            <AppIcon name="sunrise" :size="13" /> Subuh
                                        </span>
                                    </th>
                                    <th class="py-2.5 px-2 text-center font-semibold">
                                        <span class="inline-flex items-center gap-1">
                                            <AppIcon name="sun" :size="13" /> Dzuhur
                                        </span>
                                    </th>
                                    <th class="py-2.5 px-2 text-center font-semibold">
                                        <span class="inline-flex items-center gap-1">
                                            <AppIcon name="cloud-sun" :size="13" /> Ashar
                                        </span>
                                    </th>
                                    <th class="py-2.5 px-2 text-center font-semibold">
                                        <span class="inline-flex items-center gap-1">
                                            <AppIcon name="sunset" :size="13" /> Maghrib
                                        </span>
                                    </th>
                                    <th class="py-2.5 px-2 text-center font-semibold">
                                        <span class="inline-flex items-center gap-1">
                                            <AppIcon name="moon" :size="13" /> Isya
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6">
                                <tr
                                    v-for="day in days"
                                    :key="day.ramadan_day"
                                    class="transition-colors cursor-pointer"
                                    :class="
                                        selectedDay.ramadan_day === day.ramadan_day
                                            ? 'bg-sage-soft/70 font-semibold'
                                            : 'bg-white hover:bg-warm-white'
                                    "
                                    @click="pickDay(day.ramadan_day)"
                                >
                                    <td class="py-2 px-3">
                                        <span class="font-bold text-emerald-brand tabular-nums">{{ day.ramadan_day }}</span>
                                        <span class="text-ink-muted ml-1.5">{{ formatShortDay(day.day_name) }}, {{ formatShortDate(day.gregorian_date) }}</span>
                                    </td>
                                    <td class="py-2 px-2 text-center tabular-nums font-bold text-[#7A5812]">{{ day.imsak }}</td>
                                    <td class="py-2 px-2 text-center tabular-nums">{{ day.subuh }}</td>
                                    <td class="py-2 px-2 text-center tabular-nums">{{ day.dzuhur }}</td>
                                    <td class="py-2 px-2 text-center tabular-nums">{{ day.ashar }}</td>
                                    <td class="py-2 px-2 text-center tabular-nums font-bold text-emerald-brand">{{ day.maghrib }}</td>
                                    <td class="py-2 px-2 text-center tabular-nums">{{ day.isya }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </Transition>

            <!-- Atribusi Ringkas -->
            <p v-if="imsakiyahData.source?.attribution" class="text-[11px] text-ink-muted text-center flex flex-wrap items-center justify-center gap-1">
                <AppIcon name="info" :size="12" />
                <a
                    :href="imsakiyahData.source.attribution.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="font-semibold text-emerald-brand underline underline-offset-2"
                >{{ imsakiyahData.source.attribution.name }}</a>
                <template v-if="formattedRetrieved"> · {{ formattedRetrieved }}</template>
            </p>
        </template>

        <RegionPickerModal
            :open="modalOpen"
            title="Wilayah Imsakiyah"
            subtitle="Pilih provinsi dan kabupaten/kota."
            :provinces-endpoint="WORSHIP_ENDPOINTS.imsakiyahProvinces"
            :regencies-endpoint="WORSHIP_ENDPOINTS.imsakiyahRegencies"
            :initial-province="selectedRegion?.province || ''"
            :initial-regency="selectedRegion?.regency || ''"
            :cached-provinces="cachedProvinces"
            :is-online="isOnline"
            @close="modalOpen = false"
            @select="handleRegionSelected"
            @provinces-loaded="cachedProvinces = $event"
        />
    </div>
</template>
