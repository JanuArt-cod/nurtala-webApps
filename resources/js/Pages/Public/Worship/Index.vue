<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import RegionPickerModal from '@/Components/Worship/RegionPickerModal.vue';
import WorshipDuaSection from '@/Components/Worship/WorshipDuaSection.vue';
import WorshipHighlightBanner from '@/Components/Worship/WorshipHighlightBanner.vue';
import { useOnlineStatus } from '@/Composables/useOnlineStatus';
import { ROUTES } from '@/Config/routes';
import {
    WORSHIP_ENDPOINTS,
    fetchWorshipData,
    formatCountdown,
    formatEstimatedHijriDate,
    resolveNextPrayerState,
} from '@/Services/worship/worshipUtils';
import { loadWorshipPrefs, saveWorshipPrefs } from '@/Services/indexeddb/worshipStorage';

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
    meta: {
        type: Object,
        required: true,
    },
});

const { isOnline } = useOnlineStatus();

const now = ref(new Date());
const selectedRegion = ref(null);
const hijriOffset = ref(0);
const modalOpen = ref(false);
const cachedProvinces = ref([]);

const loading = ref(false);
const scheduleDays = ref([]);
const loadError = ref(false);

let clockTimer = null;
let abortController = null;

const nextPrayer = computed(() => resolveNextPrayerState(scheduleDays.value, now.value));
const estimatedHijri = computed(() => formatEstimatedHijriDate(now.value, hijriOffset.value));

async function fetchSummarySchedule(region) {
    if (!region?.province || !region?.regency || !isOnline.value) return;

    abortController?.abort();
    abortController = new AbortController();
    loading.value = true;
    loadError.value = false;

    const result = await fetchWorshipData(
        WORSHIP_ENDPOINTS.prayerSchedule,
        {
            provinsi: region.province,
            kabkota: region.regency,
            bulan: props.defaultPeriod?.month || new Date().getMonth() + 1,
            tahun: props.defaultPeriod?.year || new Date().getFullYear(),
        },
        { signal: abortController.signal },
    );

    if (result.aborted) return;
    loading.value = false;

    if (!result.ok) {
        loadError.value = true;
        scheduleDays.value = [];
        return;
    }

    scheduleDays.value = Array.isArray(result.data?.days) ? result.data.days : [];
}

async function handleRegionSelected(region) {
    selectedRegion.value = { ...region };
    await saveWorshipPrefs({ prayer_region: region }).catch(() => {});
    fetchSummarySchedule(region);
}

onMounted(async () => {
    clockTimer = setInterval(() => {
        now.value = new Date();
    }, 1000);

    try {
        const prefs = await loadWorshipPrefs();
        selectedRegion.value = prefs.prayer_region;
        hijriOffset.value = prefs.hijri_offset_days;
    } catch {
        // Biarkan default bila penyimpanan browser tidak tersedia
    }

    if (selectedRegion.value) {
        fetchSummarySchedule(selectedRegion.value);
    }
});

onUnmounted(() => {
    clearInterval(clockTimer);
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
        <!-- 1. Hero / Sorotan Dakwah -->
        <section class="bg-gradient-to-br from-dark-brand via-emerald-brand to-teal-brand text-warm-white pt-5 pb-11 px-4 lg:px-6">
            <div class="mx-auto max-w-[1000px] space-y-3">
                <Link :href="ROUTES.home" class="inline-flex items-center gap-2 lg:hidden">
                    <img src="/favicon.svg" alt="" class="w-7 h-7 rounded-lg ring-1 ring-white/25 shrink-0" />
                    <span class="text-xs font-extrabold tracking-[0.12em] text-warm-white">NURTALA</span>
                </Link>
                <div class="flex items-center justify-between gap-2">
                    <h1 class="text-lg sm:text-2xl font-bold">Ibadah Harian</h1>
                    <Link
                        :href="ROUTES.prayerTimes"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/12 hover:bg-white/22 text-xs font-semibold shrink-0 transition-colors"
                    >
                        <AppIcon name="clock" :size="14" class="text-gold-brand" />
                        <span>Jadwal</span>
                    </Link>
                </div>

                <!-- <Link
                    :href="ROUTES.kebaikan"
                    class="interactive-card block rounded-[var(--radius-lg)] bg-white/10 hover:bg-white/15 border border-white/15 p-4 transition-colors"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-11 h-11 rounded-2xl bg-gold-brand/20 text-gold-brand flex items-center justify-center shrink-0">
                                <AppIcon name="scroll" :size="22" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] uppercase tracking-wider text-gold-brand font-bold">Sorotan</p>
                                <p class="text-sm sm:text-base font-bold truncate">Dakwah</p>
                            </div>
                        </div>
                        <span class="w-8 h-8 rounded-full bg-white/12 flex items-center justify-center shrink-0">
                            <AppIcon name="chevron-right" :size="18" />
                        </span>
                    </div>
                </Link> -->
            </div>
        </section>

        <!-- Konten Utama -->
        <div class="curved-sheet -mt-6 px-4 lg:px-6 pt-5 pb-8">
            <div class="mx-auto max-w-[1000px] space-y-4">
                <!-- 2. Card Jam Hitung Mundur (klik -> /ibadah/waktu-salat) -->
                <article class="nurtala-card bg-gradient-to-br from-dark-brand to-emerald-brand text-warm-white rounded-[var(--radius-lg)] p-4 sm:p-5 shadow-[var(--shadow-card)] space-y-3">
                    <!-- Baris Atas (sibling agar tombol wilayah tidak berada di dalam Link) -->
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <AppIcon name="calendar" :size="14" class="text-gold-brand" />
                            <span v-if="estimatedHijri" class="text-xs font-semibold truncate">
                                {{ estimatedHijri.formatted }}
                            </span>
                            <span v-else class="text-xs font-semibold text-warm-white/80">
                                Jadwal Salat
                            </span>
                            <span
                                v-if="estimatedHijri"
                                class="rounded-full bg-gold-brand/20 text-gold-brand text-[9px] font-bold px-2 py-0.5 shrink-0"
                            >
                                Perkiraan
                            </span>
                        </div>

                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/14 hover:bg-white/24 text-warm-white text-xs font-semibold max-w-[140px] sm:max-w-[220px] shrink-0 cursor-pointer"
                            @click="modalOpen = true"
                        >
                            <AppIcon name="map-pin" :size="13" class="text-gold-brand" />
                            <span class="truncate">{{ selectedRegion ? selectedRegion.regency : 'Wilayah' }}</span>
                        </button>
                    </div>

                    <!-- Area Klik Menuju Halaman Khusus Waktu Salat & Imsakiyah -->
                    <Link
                        :href="ROUTES.prayerTimes"
                        class="group block rounded-[var(--radius-md)] bg-white/8 hover:bg-white/13 border border-white/10 p-3.5 transition-colors"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div v-if="selectedRegion && !loading && nextPrayer.remainingSeconds !== null" class="flex items-center gap-2">
                                    <span class="relative flex h-2 w-2 shrink-0" aria-hidden="true">
                                        <span class="worship-beacon absolute inline-flex h-full w-full rounded-full bg-gold-brand opacity-75" />
                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-gold-brand" />
                                    </span>
                                    <p class="text-xs font-semibold text-gold-brand truncate">
                                        {{ nextPrayer.label }} · {{ nextPrayer.time }}
                                    </p>
                                </div>

                                <p
                                    v-if="selectedRegion && !loading && nextPrayer.remainingSeconds !== null"
                                    class="text-3xl sm:text-4xl font-bold tabular-nums leading-none"
                                >
                                    {{ formatCountdown(nextPrayer.remainingSeconds) }}
                                </p>
                                <p v-else-if="loading" class="text-lg font-bold text-warm-white/80">
                                    Memuat…
                                </p>
                                <p v-else-if="!selectedRegion" class="text-sm font-bold">
                                    Lihat Waktu Salat &amp; Imsakiyah
                                </p>
                                <p v-else class="text-sm font-bold">
                                    {{ loadError ? 'Buka jadwal salat' : 'Buka rincian jadwal' }}
                                </p>
                            </div>

                            <span class="w-10 h-10 rounded-full bg-gold-brand/20 text-gold-brand flex items-center justify-center shrink-0 transition-transform group-hover:translate-x-0.5">
                                <AppIcon name="chevron-right" :size="20" />
                            </span>
                        </div>
                    </Link>

                    <!-- Pintasan Ikon Langsung -->
                    <div class="grid grid-cols-2 gap-2">
                        <Link
                            :href="ROUTES.prayerTimes"
                            class="inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-full bg-warm-white text-emerald-brand text-xs font-bold hover:bg-sage-soft transition-colors"
                        >
                            <AppIcon name="clock" :size="14" />
                            <span>Waktu Salat</span>
                        </Link>
                        <Link
                            :href="`${ROUTES.prayerTimes}?tab=imsakiyah`"
                            class="inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-full bg-gold-brand text-dark-brand text-xs font-bold hover:brightness-105 transition-all"
                        >
                            <AppIcon name="moon-stars" :size="14" />
                            <span>Imsakiyah</span>
                        </Link>
                    </div>
                </article>

                <!-- 3 & 4. Kumpulan Doa & Tasbih Digital -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                    <div class="lg:col-span-8 min-w-0">
                        <WorshipDuaSection :is-online="isOnline" />
                    </div>

                    <div class="lg:col-span-4 min-w-0">
                        <Link
                            :href="ROUTES.tasbih"
                            class="interactive-card block nurtala-card rounded-[var(--radius-lg)] bg-dark-brand text-warm-white p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="w-12 h-12 rounded-2xl bg-gold-brand/20 text-gold-brand flex items-center justify-center shrink-0">
                                    <AppIcon name="bead" :size="24" />
                                </span>
                                <span class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center shrink-0">
                                    <AppIcon name="chevron-right" :size="18" />
                                </span>
                            </div>
                            <div>
                                <h2 class="text-base font-bold">Tasbih &amp; Zikir Digital</h2>
                                <p class="text-xs text-warm-white/75 mt-0.5">Mode fokus</p>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <RegionPickerModal
            :open="modalOpen"
            title="Wilayah Jadwal Salat"
            subtitle="Pilih provinsi dan kabupaten/kota."
            :provinces-endpoint="WORSHIP_ENDPOINTS.prayerProvinces"
            :regencies-endpoint="WORSHIP_ENDPOINTS.prayerRegencies"
            :initial-province="selectedRegion?.province || ''"
            :initial-regency="selectedRegion?.regency || ''"
            :cached-provinces="cachedProvinces"
            :is-online="isOnline"
            @close="modalOpen = false"
            @select="handleRegionSelected"
            @provinces-loaded="cachedProvinces = $event"
        />
    </PublicLayout>
</template>
