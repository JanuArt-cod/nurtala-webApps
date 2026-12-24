<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import {
    HIJRI_OFFSET_OPTIONS,
    MONTH_OPTIONS_ID,
    PRIMARY_PRAYER_FIELDS,
    SECONDARY_PRAYER_FIELDS,
    WORSHIP_ENDPOINTS,
    buildYearOptions,
    fetchWorshipData,
    formatCountdown,
    formatEstimatedHijriDate,
    formatIndonesianDate,
    formatRetrievedAt,
    getLocalDateKey,
    getMonthAdjacent,
    parseTimeToSeconds,
    resolveNextPrayerState,
} from '@/Services/worship/worshipUtils';

const props = defineProps({
    isOnline: { type: Boolean, default: true },
    defaultMonth: { type: Number, default: () => new Date().getMonth() + 1 },
    defaultYear: { type: Number, default: () => new Date().getFullYear() },
});

const LOCATION_STORAGE_KEY = 'nurtala:worship:last_region';

const PRAYER_VISUALS = Object.freeze({
    imsak: { icon: 'moon-stars', badgeCls: 'bg-[#EEF2FF] text-[#3730A3]' },
    subuh: { icon: 'sunrise', badgeCls: 'bg-[#E6F4F3] text-[#087E78]' },
    terbit: { icon: 'sun', badgeCls: 'bg-[#FEF3C7] text-[#B45309]' },
    dhuha: { icon: 'cloud-sun', badgeCls: 'bg-[#FFEDD5] text-[#C2410C]' },
    dzuhur: { icon: 'sun', badgeCls: 'bg-[#FDF3DC] text-[#9A6B11]' },
    ashar: { icon: 'cloud-sun', badgeCls: 'bg-[#FDECE2] text-[#A84A18]' },
    maghrib: { icon: 'sunset', badgeCls: 'bg-[#FCE7F3] text-[#9D174D]' },
    isya: { icon: 'moon', badgeCls: 'bg-[#E7EFE9] text-[#142E2A]' },
});

const provinces = ref([]);
const regencies = ref([]);
const selectedProvince = ref('');
const selectedRegency = ref('');
const selectedMonth = ref(props.defaultMonth);
const selectedYear = ref(props.defaultYear);
const hijriOffset = ref(0);

const scheduleData = ref(null);
const loadingProvinces = ref(false);
const loadingRegencies = ref(false);
const loadingSchedule = ref(false);
const errorState = ref(null);
const showLocationPicker = ref(false);

const nowTick = ref(new Date());
let clockTimer = null;
let scheduleAbort = null;
let regencyAbort = null;

const yearOptions = computed(() => buildYearOptions(props.defaultYear));

const todayKey = computed(() => getLocalDateKey(nowTick.value));

const todaySchedule = computed(() => {
    const days = scheduleData.value?.days;
    if (!Array.isArray(days) || days.length === 0) return null;
    return days.find((item) => item?.date === todayKey.value) || days[0];
});

const nextPrayer = computed(() => resolveNextPrayerState(scheduleData.value?.days || [], nowTick.value));

const activeVisual = computed(() => {
    const key = nextPrayer.value?.activeKey || (nextPrayer.value?.isTomorrow ? 'imsak' : 'subuh');
    return PRAYER_VISUALS[key] || { icon: 'clock', badgeCls: 'bg-white/15 text-[#D6AD55]' };
});

const progressBetweenPrayers = computed(() => {
    if (nextPrayer.value.status !== 'upcoming' || !todaySchedule.value) return null;

    const nowSec = nowTick.value.getHours() * 3600 + nowTick.value.getMinutes() * 60 + nowTick.value.getSeconds();
    const targetIdx = PRIMARY_PRAYER_FIELDS.findIndex((f) => f.key === nextPrayer.value.activeKey);
    if (targetIdx === -1) return null;

    const targetSec = parseTimeToSeconds(todaySchedule.value[PRIMARY_PRAYER_FIELDS[targetIdx].key]);
    if (targetSec === null) return null;

    let prevSec = 0;
    if (targetIdx > 0) {
        const candidate = parseTimeToSeconds(todaySchedule.value[PRIMARY_PRAYER_FIELDS[targetIdx - 1].key]);
        if (candidate !== null && candidate < targetSec) {
            prevSec = candidate;
        }
    }

    const span = Math.max(1, targetSec - prevSec);
    const pct = Math.round(((nowSec - prevSec) / span) * 100);
    return Math.min(100, Math.max(4, pct));
});

const estimatedHijri = computed(() => formatEstimatedHijriDate(nowTick.value, hijriOffset.value));

const displayDateLabel = computed(() => {
    if (todaySchedule.value?.date) {
        return formatIndonesianDate(todaySchedule.value.date);
    }
    return formatIndonesianDate(nowTick.value);
});

const activeMonthLabel = computed(
    () => MONTH_OPTIONS_ID.find((m) => m.value === selectedMonth.value)?.label || String(selectedMonth.value),
);

const formattedRetrieved = computed(() => formatRetrievedAt(scheduleData.value?.source?.retrieved_at));

function readSavedRegion() {
    try {
        const raw = localStorage.getItem(LOCATION_STORAGE_KEY);
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        if (typeof parsed?.province === 'string' && typeof parsed?.regency === 'string') {
            return parsed;
        }
    } catch {
        // Storage tidak tersedia (private mode)
    }
    return null;
}

function saveRegion(province, regency) {
    try {
        localStorage.setItem(LOCATION_STORAGE_KEY, JSON.stringify({ province, regency }));
    } catch {
        // Abaikan jika browser membatasi storage
    }
}

function isPassed(key) {
    if (!todaySchedule.value || todaySchedule.value.date !== todayKey.value) return false;
    const targetSec = parseTimeToSeconds(todaySchedule.value[key]);
    if (targetSec === null) return false;
    const nowSec = nowTick.value.getHours() * 3600 + nowTick.value.getMinutes() * 60 + nowTick.value.getSeconds();
    return targetSec <= nowSec;
}

async function loadProvinces() {
    if (!props.isOnline) {
        errorState.value = { message: 'Anda sedang offline. Sambungkan internet untuk memuat wilayah dan jadwal salat.' };
        return;
    }

    loadingProvinces.value = true;
    errorState.value = null;

    const res = await fetchWorshipData(WORSHIP_ENDPOINTS.prayerProvinces);
    loadingProvinces.value = false;

    if (!res.ok) {
        errorState.value = res.error;
        return;
    }

    provinces.value = Array.isArray(res.data?.items) ? res.data.items : [];

    const saved = readSavedRegion();
    if (saved && provinces.value.includes(saved.province)) {
        selectedProvince.value = saved.province;
        await loadRegencies(saved.province, saved.regency);
    } else {
        showLocationPicker.value = true;
    }
}

async function loadRegencies(province, preferredRegency = '') {
    regencyAbort?.abort();
    regencies.value = [];
    selectedRegency.value = '';
    if (!province) return;

    regencyAbort = new AbortController();
    loadingRegencies.value = true;
    errorState.value = null;

    const res = await fetchWorshipData(
        WORSHIP_ENDPOINTS.prayerRegencies,
        { provinsi: province },
        { signal: regencyAbort.signal },
    );

    if (res.aborted) return;
    loadingRegencies.value = false;

    if (!res.ok) {
        errorState.value = res.error;
        return;
    }

    regencies.value = Array.isArray(res.data?.items) ? res.data.items : [];
    if (preferredRegency && regencies.value.includes(preferredRegency)) {
        selectedRegency.value = preferredRegency;
        await loadSchedule();
    }
}

async function loadSchedule() {
    if (!selectedProvince.value || !selectedRegency.value) return;
    if (!props.isOnline) {
        errorState.value = { message: 'Anda sedang offline. Sambungkan internet untuk memuat jadwal salat terbaru.' };
        return;
    }

    scheduleAbort?.abort();
    scheduleAbort = new AbortController();
    loadingSchedule.value = true;
    errorState.value = null;

    const res = await fetchWorshipData(
        WORSHIP_ENDPOINTS.prayerSchedule,
        {
            provinsi: selectedProvince.value,
            kabkota: selectedRegency.value,
            bulan: selectedMonth.value,
            tahun: selectedYear.value,
        },
        { signal: scheduleAbort.signal },
    );

    if (res.aborted) return;
    loadingSchedule.value = false;

    if (!res.ok) {
        errorState.value = res.error;
        return;
    }

    scheduleData.value = res.data;
    saveRegion(selectedProvince.value, selectedRegency.value);
    showLocationPicker.value = false;
}

function stepMonth(delta) {
    const next = getMonthAdjacent(selectedMonth.value, selectedYear.value, delta);
    if (!next) return;
    selectedMonth.value = next.month;
    selectedYear.value = next.year;
    loadSchedule();
}

function onProvinceChange() {
    scheduleData.value = null;
    loadRegencies(selectedProvince.value);
}

watch(
    () => props.isOnline,
    (online) => {
        if (online && provinces.value.length === 0 && !loadingProvinces.value) {
            loadProvinces();
        }
    },
);

onMounted(() => {
    loadProvinces();
    clockTimer = setInterval(() => {
        nowTick.value = new Date();
    }, 1000);
});

onUnmounted(() => {
    clearInterval(clockTimer);
    scheduleAbort?.abort();
    regencyAbort?.abort();
});
</script>

<template>
    <section
        id="jadwal-salat"
        class="space-y-4 min-w-0"
        aria-labelledby="prayer-heading"
    >
        <!-- Kartu Hero Waktu Salat Berikutnya (Penuh Ikon & Animasi Halus) -->
        <div class="reveal-item relative overflow-hidden rounded-[var(--radius-xl)] bg-gradient-to-br from-[#075B48] via-[#0B6D5F] to-[#142E2A] p-5 text-[#F8F8F3] shadow-[var(--shadow-card-hover)] sm:p-6">
            <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-[#D6AD55]/15 blur-3xl" aria-hidden="true" />
            <div class="pointer-events-none absolute -bottom-10 -left-10 h-36 w-36 rounded-full bg-[#087E78]/35 blur-2xl" aria-hidden="true" />

            <!-- Baris Atas: Lokasi & Tombol Ganti Wilayah -->
            <div class="relative flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 space-y-1">
                    <div class="inline-flex items-center gap-1.5 rounded-full bg-white/12 px-2.5 py-1 text-[11px] font-semibold text-[#D6AD55] ring-1 ring-white/15">
                        <AppIcon name="map-pin" :size="13" />
                        <span class="truncate">
                            {{ scheduleData?.regency || selectedRegency || 'Pilih Wilayah' }}
                        </span>
                    </div>
                    <h2 id="prayer-heading" class="text-base font-bold text-white sm:text-lg">
                        {{ displayDateLabel }}
                    </h2>
                    <div v-if="estimatedHijri" class="flex flex-wrap items-center gap-1.5 text-[11px] text-[#F8F8F3]/80">
                        <AppIcon name="calendar" :size="13" class="text-[#D6AD55]" />
                        <span>Perkiraan {{ estimatedHijri.formatted }}</span>
                        <span class="text-[#F8F8F3]/50">({{ estimatedHijri.calendarMethod }})</span>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1.5 text-[11px] font-semibold text-[#F8F8F3] ring-1 ring-white/20 transition-colors hover:bg-white/25 cursor-pointer"
                        @click="showLocationPicker = !showLocationPicker"
                    >
                        <AppIcon name="map-pin" :size="13" />
                        <span>{{ showLocationPicker ? 'Tutup' : 'Ubah' }}</span>
                    </button>

                    <button
                        v-if="selectedRegency"
                        type="button"
                        class="group flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-[#F8F8F3] ring-1 ring-white/20 transition-colors hover:bg-white/25 disabled:opacity-50 cursor-pointer"
                        :disabled="loadingSchedule"
                        aria-label="Muat ulang jadwal salat"
                        @click="loadSchedule"
                    >
                        <AppIcon name="refresh" :size="14" :class="loadingSchedule ? 'animate-spin' : 'worship-spin-once'" />
                    </button>
                </div>
            </div>

            <!-- Panel Pemilihan Wilayah (Bisa Ditutup agar Kartu Tetap Rapi) -->
            <Transition name="worship-view">
                <div
                    v-if="showLocationPicker"
                    class="relative mt-4 grid grid-cols-1 gap-2.5 rounded-[var(--radius-md)] bg-[#142E2A]/65 p-3.5 ring-1 ring-white/15 backdrop-blur-sm sm:grid-cols-2"
                >
                    <div class="min-w-0">
                        <label for="prayer-province" class="mb-1 block text-[11px] font-medium text-[#D6AD55]">Provinsi</label>
                        <select
                            id="prayer-province"
                            v-model="selectedProvince"
                            :disabled="loadingProvinces"
                            class="w-full min-w-0 rounded-[var(--radius-sm)] border border-white/15 bg-white px-3 py-2 text-xs text-[#25312B] focus:outline-none focus:ring-2 focus:ring-[#D6AD55] sm:text-sm"
                            @change="onProvinceChange"
                        >
                            <option value="">{{ loadingProvinces ? 'Memuat provinsi...' : 'Pilih provinsi' }}</option>
                            <option v-for="prov in provinces" :key="prov" :value="prov">{{ prov }}</option>
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label for="prayer-regency" class="mb-1 block text-[11px] font-medium text-[#D6AD55]">Kabupaten / Kota</label>
                        <select
                            id="prayer-regency"
                            v-model="selectedRegency"
                            :disabled="!selectedProvince || loadingRegencies"
                            class="w-full min-w-0 rounded-[var(--radius-sm)] border border-white/15 bg-white px-3 py-2 text-xs text-[#25312B] focus:outline-none focus:ring-2 focus:ring-[#D6AD55] sm:text-sm"
                            @change="loadSchedule"
                        >
                            <option value="">{{ loadingRegencies ? 'Memuat wilayah...' : 'Pilih kabupaten/kota' }}</option>
                            <option v-for="reg in regencies" :key="reg" :value="reg">{{ reg }}</option>
                        </select>
                    </div>
                </div>
            </Transition>

            <!-- Ringkasan Countdown Waktu Salat Berikutnya -->
            <div v-if="todaySchedule && nextPrayer.label" class="relative mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-white/12 pt-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <!-- Ikon dengan animated pulse ring -->
                    <div class="relative flex h-14 w-14 shrink-0 items-center justify-center">
                        <span class="worship-pulse-ring absolute inset-0 rounded-2xl bg-[#D6AD55]/35" aria-hidden="true" />
                        <span class="worship-float relative flex h-14 w-14 items-center justify-center rounded-2xl bg-[#D6AD55]/20 text-[#D6AD55] ring-1 ring-[#D6AD55]/45">
                            <AppIcon :name="activeVisual.icon" :size="28" />
                        </span>
                    </div>
                    <div class="min-w-0">
                        <p class="flex items-center gap-1.5 text-[11px] font-medium text-[#F8F8F3]/80">
                            <span class="worship-dot-live inline-block h-2 w-2 rounded-full bg-[#D6AD55]" aria-hidden="true" />
                            <span>Menuju {{ nextPrayer.label }}</span>
                        </p>
                        <p class="text-2xl font-extrabold tracking-tight tabular-nums text-white sm:text-3xl">
                            {{ nextPrayer.time }}
                        </p>
                    </div>
                </div>

                <div class="rounded-[var(--radius-md)] bg-[#142E2A]/65 px-4 py-2.5 text-right ring-1 ring-[#D6AD55]/30">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#D6AD55]">Hitung Mundur</p>
                    <p class="font-mono text-lg font-bold tabular-nums text-white sm:text-xl">
                        -{{ formatCountdown(nextPrayer.remainingSeconds) }}
                    </p>
                </div>

                <!-- Progress Bar Antarwaktu Salat Ber-shimmer -->
                <div v-if="progressBetweenPrayers !== null" class="w-full space-y-1">
                    <div class="h-2 w-full overflow-hidden rounded-full bg-white/15">
                        <div
                            class="worship-bar-shimmer h-full rounded-full bg-gradient-to-r from-[#D6AD55] to-[#F3D78B] transition-all duration-700 ease-out"
                            :style="{ width: `${progressBetweenPrayers}%` }"
                        />
                    </div>
                    <p class="flex items-center justify-between text-[10px] text-[#F8F8F3]/70">
                        <span>Perjalanan menuju {{ nextPrayer.label }}</span>
                        <span class="tabular-nums font-semibold text-[#D6AD55]">{{ progressBetweenPrayers }}%</span>
                    </p>
                </div>
            </div>

            <!-- Kosong Belum Pilih Lokasi -->
            <div v-else-if="!loadingSchedule && !scheduleData" class="relative mt-5 flex items-center gap-3 rounded-[var(--radius-md)] bg-white/10 p-3.5 text-xs text-[#F8F8F3]/90 ring-1 ring-white/15">
                <span class="worship-float flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#D6AD55]/20 text-[#D6AD55]">
                    <AppIcon name="compass" :size="20" />
                </span>
                <p class="leading-relaxed">
                    Pilih provinsi dan kabupaten/kota di atas untuk menampilkan jadwal salat dan hitung mundur otomatis.
                </p>
            </div>
        </div>

        <!-- Alert Error -->
        <p
            v-if="errorState"
            class="rounded-[var(--radius-md)] bg-[#FDECEC] px-4 py-3 text-xs text-[#9B1C1C]"
            role="alert"
        >
            {{ errorState.message }}
        </p>

        <!-- Panel Grid Kartu Waktu Salat Penuh Ikon -->
        <div
            v-if="todaySchedule"
            class="reveal-item nurtala-card space-y-4 rounded-[var(--radius-lg)] border border-black/5 bg-white p-4 shadow-[var(--shadow-card)] sm:p-5"
            style="--reveal-delay: 60ms"
        >
            <!-- Navigasi Bulan -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#E7EFE9] text-[#075B48]">
                        <AppIcon name="clock" :size="17" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-[#142E2A]">Jadwal Hari Ini</h3>
                        <p class="text-[11px] text-[#55645C]">{{ activeMonthLabel }} {{ selectedYear }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        aria-label="Bulan sebelumnya"
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-[#F8F8F3] text-[#075B48] ring-1 ring-black/8 hover:bg-[#E7EFE9] cursor-pointer"
                        @click="stepMonth(-1)"
                    >
                        <AppIcon name="chevron-left" :size="15" />
                    </button>
                    <button
                        type="button"
                        aria-label="Bulan berikutnya"
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-[#F8F8F3] text-[#075B48] ring-1 ring-black/8 hover:bg-[#E7EFE9] cursor-pointer"
                        @click="stepMonth(1)"
                    >
                        <AppIcon name="chevron-right" :size="15" />
                    </button>
                </div>
            </div>

            <!-- Grid Waktu Utama (Imsak, Subuh, Dzuhur, Ashar, Maghrib, Isya) -->
            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                <div
                    v-for="(field, idx) in PRIMARY_PRAYER_FIELDS"
                    :key="field.key"
                    class="worship-hover-card worship-stagger-item relative flex min-w-0 flex-col gap-2 rounded-[var(--radius-md)] border p-3.5"
                    :class="
                        nextPrayer.activeKey === field.key
                            ? 'border-[#D6AD55] bg-gradient-to-br from-[#075B48] to-[#087E78] text-white shadow-sm'
                            : isPassed(field.key)
                              ? 'border-black/5 bg-[#F8F8F3]/70 text-[#55645C]'
                              : 'border-black/8 bg-[#F8F8F3] text-[#142E2A]'
                    "
                    :style="{ '--worship-delay': `${idx * 45}ms` }"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                            :class="
                                nextPrayer.activeKey === field.key
                                    ? 'bg-white/15 text-[#D6AD55]'
                                    : PRAYER_VISUALS[field.key]?.badgeCls || 'bg-[#E7EFE9] text-[#075B48]'
                            "
                        >
                            <AppIcon
                                :name="PRAYER_VISUALS[field.key]?.icon || 'clock'"
                                :size="18"
                                :class="nextPrayer.activeKey === field.key ? 'worship-float' : ''"
                            />
                        </span>

                        <span
                            v-if="nextPrayer.activeKey === field.key"
                            class="inline-flex items-center gap-1 rounded-full bg-[#D6AD55] px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#142E2A]"
                        >
                            <span class="worship-dot-live inline-block h-1.5 w-1.5 rounded-full bg-[#142E2A]" aria-hidden="true" />
                            Berikutnya
                        </span>
                        <AppIcon
                            v-else-if="isPassed(field.key)"
                            name="check"
                            :size="14"
                            class="text-[#087E78]/70"
                        />
                    </div>

                    <div>
                        <p
                            class="text-xs font-semibold"
                            :class="nextPrayer.activeKey === field.key ? 'text-[#F8F8F3]/90' : ''"
                        >
                            {{ field.label }}
                        </p>
                        <p class="mt-0.5 text-lg font-extrabold tabular-nums tracking-tight sm:text-xl">
                            {{ todaySchedule[field.key] || '—' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Waktu Tambahan: Terbit & Dhuha -->
            <div class="grid grid-cols-2 gap-2.5 pt-1">
                <div
                    v-for="sec in SECONDARY_PRAYER_FIELDS"
                    :key="sec.key"
                    class="worship-hover-card flex min-w-0 items-center justify-between gap-2 rounded-[var(--radius-sm)] border border-black/8 bg-white px-3 py-2.5"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <span
                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg"
                            :class="PRAYER_VISUALS[sec.key]?.badgeCls || 'bg-[#E7EFE9] text-[#075B48]'"
                        >
                            <AppIcon :name="PRAYER_VISUALS[sec.key]?.icon || 'sun'" :size="15" />
                        </span>
                        <span class="truncate text-xs font-semibold text-[#55645C]">{{ sec.label }}</span>
                    </div>
                    <span class="text-sm font-bold tabular-nums text-[#142E2A]">
                        {{ todaySchedule[sec.key] || '—' }}
                    </span>
                </div>
            </div>

            <!-- Penyesuaian Hijriah Ringkas (opsional) -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-black/5 pt-3 text-[11px] text-[#55645C]">
                <span class="inline-flex items-center gap-1">
                    <AppIcon name="sparkles" :size="13" class="text-[#D6AD55]" />
                    <span>Koreksi perkiraan Hijriah:</span>
                </span>
                <div class="flex items-center gap-1">
                    <button
                        v-for="offset in HIJRI_OFFSET_OPTIONS"
                        :key="offset"
                        type="button"
                        class="rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums transition-colors cursor-pointer"
                        :class="
                            hijriOffset === offset
                                ? 'bg-[#075B48] text-white'
                                : 'bg-[#F8F8F3] text-[#55645C] hover:bg-[#E7EFE9]'
                        "
                        @click="hijriOffset = offset"
                    >
                        {{ offset > 0 ? `+${offset}` : offset }}
                    </button>
                </div>
            </div>

            <p v-if="scheduleData?.source?.attribution" class="text-[11px] text-[#55645C]">
                Sumber jadwal:
                <a
                    :href="scheduleData.source.attribution.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="font-semibold text-[#075B48] underline underline-offset-2"
                >{{ scheduleData.source.attribution.name }}</a>
                <template v-if="formattedRetrieved"> · Diperbarui {{ formattedRetrieved }}</template>
            </p>
        </div>
    </section>
</template>
