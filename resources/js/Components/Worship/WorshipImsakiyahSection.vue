<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import RegionPickerModal from '@/Components/Worship/RegionPickerModal.vue';
import {
    WORSHIP_ENDPOINTS,
    fetchWorshipData,
    formatIndonesianDate,
    formatRetrievedAt,
} from '@/Services/worship/worshipUtils';

const props = defineProps({
    isOnline: { type: Boolean, default: true },
    savedRegion: { type: Object, default: null },
});

const emit = defineEmits(['region-changed']);

const expanded = ref(false);
const modalOpen = ref(false);
const cachedProvinces = ref([]);

const selectedRegion = ref(props.savedRegion ? { ...props.savedRegion } : null);
const loading = ref(false);
const errorState = ref(null);
const retryCountdown = ref(0);
const imsakiyahData = ref(null);
const showAllDays = ref(false);

let abortController = null;
let retryTimer = null;

const visibleDays = computed(() => {
    const days = Array.isArray(imsakiyahData.value?.days) ? imsakiyahData.value.days : [];
    return showAllDays.value ? days : days.slice(0, 7);
});

const totalDays = computed(() => (Array.isArray(imsakiyahData.value?.days) ? imsakiyahData.value.days.length : 0));

const formattedRetrieved = computed(() => formatRetrievedAt(imsakiyahData.value?.source?.retrieved_at));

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

async function fetchImsakiyah(region) {
    if (!region?.province || !region?.regency) return;

    if (!props.isOnline) {
        errorState.value = {
            message: 'Anda sedang offline. Sambungkan internet untuk memuat jadwal imsakiyah Ramadhan.',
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
    showAllDays.value = false;
}

function toggleSection() {
    expanded.value = !expanded.value;
    if (expanded.value && selectedRegion.value && !imsakiyahData.value && !loading.value) {
        fetchImsakiyah(selectedRegion.value);
    }
}

function handleRegionSelected(region) {
    selectedRegion.value = { ...region };
    emit('region-changed', region);
    expanded.value = true;
    fetchImsakiyah(region);
}

watch(
    () => props.savedRegion,
    (next) => {
        if (next?.province && next?.regency && !selectedRegion.value) {
            selectedRegion.value = { ...next };
        }
    },
);

onUnmounted(() => {
    abortController?.abort();
    clearInterval(retryTimer);
});
</script>

<template>
    <section
        id="imsakiyah-ramadhan"
        class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3 min-w-0"
        style="--reveal-delay: 120ms"
        aria-labelledby="imsakiyah-heading"
    >
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-[#FDF3DC] text-[#7A5812] flex items-center justify-center shrink-0">
                    <AppIcon name="compass" :size="19" />
                </span>
                <div class="min-w-0">
                    <h2 id="imsakiyah-heading" class="text-sm sm:text-base font-bold text-ink-primary leading-tight">
                        Imsakiyah Ramadhan
                    </h2>
                    <p class="text-[11px] text-ink-muted mt-0.5">
                        Khusus bulan Ramadhan, terpisah dari jadwal bulanan
                    </p>
                </div>
            </div>

            <button
                type="button"
                class="px-3 py-1.5 rounded-full text-xs font-semibold bg-sage-soft text-emerald-brand hover:bg-emerald-brand hover:text-warm-white transition-colors shrink-0 cursor-pointer"
                :aria-expanded="expanded"
                @click="toggleSection"
            >
                {{ expanded ? 'Tutup' : 'Buka' }}
            </button>
        </div>

        <div v-if="expanded" class="space-y-3 pt-2 border-t border-black/8 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-ink-primary break-words">
                        {{ selectedRegion ? `${selectedRegion.regency}, ${selectedRegion.province}` : 'Belum ada wilayah dipilih' }}
                    </p>
                </div>
                <button
                    type="button"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-brand text-warm-white hover:bg-teal-brand transition-colors shrink-0 cursor-pointer"
                    @click="modalOpen = true"
                >
                    {{ selectedRegion ? 'Ganti Wilayah' : 'Pilih Wilayah' }}
                </button>
            </div>

            <div v-if="!selectedRegion" class="rounded-[var(--radius-md)] bg-sage-soft/55 p-3.5 text-xs text-ink-muted leading-relaxed">
                Pilih wilayah terlebih dahulu untuk melihat jadwal imsakiyah Ramadhan.
            </div>

            <div v-else-if="loading" class="space-y-2" aria-live="polite">
                <div class="skeleton h-16 rounded-[var(--radius-md)]" />
                <div class="skeleton h-12 rounded-[var(--radius-sm)]" />
                <div class="skeleton h-12 rounded-[var(--radius-sm)]" />
            </div>

            <div
                v-else-if="errorState"
                class="rounded-[var(--radius-md)] bg-[#FDECEC] text-[#9B1C1C] p-3.5 text-xs space-y-2"
                role="alert"
            >
                <p class="leading-relaxed">{{ errorState.message }}</p>
                <button
                    v-if="errorState.retryable"
                    type="button"
                    :disabled="retryCountdown > 0"
                    class="inline-flex items-center px-3 py-1.5 rounded-full bg-white text-[#9B1C1C] font-semibold border border-[#9B1C1C]/20 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                    @click="fetchImsakiyah(selectedRegion)"
                >
                    {{ retryCountdown > 0 ? `Coba lagi dalam ${retryCountdown} detik` : 'Coba Lagi' }}
                </button>
            </div>

            <template v-else-if="imsakiyahData">
                <!-- Banner Status Perkiraan & Catatan Sidang Isbat -->
                <div class="rounded-[var(--radius-md)] bg-[#FDF3DC] border border-gold-brand/35 p-3.5 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-[#7A5812]">
                            Ramadhan {{ imsakiyahData.hijri_year }} H / {{ imsakiyahData.gregorian_year }} M
                        </span>
                        <span
                            v-if="imsakiyahData.is_estimate"
                            class="rounded-full bg-[#7A5812] text-warm-white text-[10px] font-semibold px-2 py-0.5"
                        >
                            Perkiraan
                        </span>
                    </div>
                    <p class="text-[11px] text-[#7A5812]/90">
                        Rentang: {{ formatIndonesianDate(imsakiyahData.start_date) }} – {{ formatIndonesianDate(imsakiyahData.end_date) }}
                    </p>
                    <p v-if="imsakiyahData.note" class="text-[11px] text-[#7A5812] leading-relaxed">
                        {{ imsakiyahData.note }}
                    </p>
                </div>

                <!-- Tampilan Mobile: Kartu Vertikal (tanpa geser horizontal) -->
                <div class="md:hidden space-y-2">
                    <div
                        v-for="day in visibleDays"
                        :key="day.ramadan_day"
                        class="rounded-[var(--radius-sm)] border border-black/8 bg-warm-white p-3 space-y-2"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-1">
                            <p class="text-xs font-bold text-emerald-brand">Hari ke-{{ day.ramadan_day }}</p>
                            <p class="text-[11px] text-ink-muted">{{ formatIndonesianDate(day.gregorian_date) }}</p>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="rounded bg-white py-1.5 px-1 border border-black/5">
                                <p class="text-[10px] text-ink-muted">Imsak</p>
                                <p class="text-xs font-bold tabular-nums text-ink-primary">{{ day.imsak }}</p>
                            </div>
                            <div class="rounded bg-white py-1.5 px-1 border border-black/5">
                                <p class="text-[10px] text-ink-muted">Subuh</p>
                                <p class="text-xs font-bold tabular-nums text-ink-primary">{{ day.subuh }}</p>
                            </div>
                            <div class="rounded bg-white py-1.5 px-1 border border-black/5">
                                <p class="text-[10px] text-ink-muted">Dzuhur</p>
                                <p class="text-xs font-bold tabular-nums text-ink-primary">{{ day.dzuhur }}</p>
                            </div>
                            <div class="rounded bg-white py-1.5 px-1 border border-black/5">
                                <p class="text-[10px] text-ink-muted">Ashar</p>
                                <p class="text-xs font-bold tabular-nums text-ink-primary">{{ day.ashar }}</p>
                            </div>
                            <div class="rounded bg-white py-1.5 px-1 border border-black/5">
                                <p class="text-[10px] text-ink-muted">Maghrib</p>
                                <p class="text-xs font-bold tabular-nums text-emerald-brand">{{ day.maghrib }}</p>
                            </div>
                            <div class="rounded bg-white py-1.5 px-1 border border-black/5">
                                <p class="text-[10px] text-ink-muted">Isya</p>
                                <p class="text-xs font-bold tabular-nums text-ink-primary">{{ day.isya }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tampilan Tablet/Desktop: Tabel Rapi -->
                <div class="hidden md:block rounded-[var(--radius-sm)] border border-black/8 overflow-hidden">
                    <table class="w-full text-xs border-collapse">
                        <thead class="bg-sage-soft/75 text-emerald-brand">
                            <tr>
                                <th class="py-2 px-2 text-left font-semibold">Hari</th>
                                <th class="py-2 px-2 text-center font-semibold">Imsak</th>
                                <th class="py-2 px-2 text-center font-semibold">Subuh</th>
                                <th class="py-2 px-2 text-center font-semibold">Dzuhur</th>
                                <th class="py-2 px-2 text-center font-semibold">Ashar</th>
                                <th class="py-2 px-2 text-center font-semibold">Maghrib</th>
                                <th class="py-2 px-2 text-center font-semibold">Isya</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/6 bg-white">
                            <tr v-for="day in visibleDays" :key="day.ramadan_day">
                                <td class="py-2 px-2">
                                    <p class="font-semibold text-ink-primary">Ke-{{ day.ramadan_day }}</p>
                                    <p class="text-[10px] text-ink-muted">{{ day.gregorian_date }}</p>
                                </td>
                                <td class="py-2 px-2 text-center tabular-nums font-medium">{{ day.imsak }}</td>
                                <td class="py-2 px-2 text-center tabular-nums font-medium">{{ day.subuh }}</td>
                                <td class="py-2 px-2 text-center tabular-nums font-medium">{{ day.dzuhur }}</td>
                                <td class="py-2 px-2 text-center tabular-nums font-medium">{{ day.ashar }}</td>
                                <td class="py-2 px-2 text-center tabular-nums font-semibold text-emerald-brand">{{ day.maghrib }}</td>
                                <td class="py-2 px-2 text-center tabular-nums font-medium">{{ day.isya }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <button
                    v-if="totalDays > 7"
                    type="button"
                    class="w-full py-2 rounded-full text-xs font-semibold bg-sage-soft/75 text-emerald-brand hover:bg-sage-soft transition-colors cursor-pointer"
                    @click="showAllDays = !showAllDays"
                >
                    {{ showAllDays ? 'Tampilkan 7 hari pertama' : `Tampilkan seluruh ${totalDays} hari` }}
                </button>

                <p v-if="imsakiyahData.source?.attribution" class="text-[11px] text-ink-muted leading-relaxed">
                    Sumber imsakiyah:
                    <a
                        :href="imsakiyahData.source.attribution.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-semibold text-emerald-brand underline underline-offset-2"
                    >{{ imsakiyahData.source.attribution.name }}</a>
                    <template v-if="formattedRetrieved"> · Diperbarui {{ formattedRetrieved }}</template>
                </p>
            </template>
        </div>

        <RegionPickerModal
            :open="modalOpen"
            title="Wilayah Imsakiyah Ramadhan"
            subtitle="Pilih provinsi dan kabupaten/kota untuk jadwal imsakiyah Ramadhan."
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
    </section>
</template>