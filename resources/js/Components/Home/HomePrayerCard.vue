<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';
import { loadWorshipPrefs } from '@/Services/indexeddb/worshipStorage';
import { WORSHIP_ENDPOINTS } from '@/Services/worship/worshipUtils';

const PRAYER_SLOTS = [
    { key: 'imsak', label: 'Imsak', icon: 'moon' },
    { key: 'subuh', label: 'Subuh', icon: 'sunrise' },
    { key: 'dzuhur', label: 'Dzuhur', icon: 'sun' },
    { key: 'ashar', label: 'Ashar', icon: 'cloud-sun' },
    { key: 'maghrib', label: 'Maghrib', icon: 'sunset' },
    { key: 'isya', label: 'Isya', icon: 'moon-stars' },
];

const loading = ref(true);
const hasRegion = ref(false);
const city = ref('');
const dateLabel = ref('');
const attribution = ref('');
const errorText = ref('');
const timings = ref([]);
const tomorrowImsak = ref('');
const nowMs = ref(Date.now());

let ticker = null;
let abortController = null;

function pad2(num) {
    return String(Math.max(0, Math.floor(num))).padStart(2, '0');
}

function getLocalDateKey(date = new Date()) {
    return `${date.getFullYear()}-${pad2(date.getMonth() + 1)}-${pad2(date.getDate())}`;
}

function parseTimeToSeconds(raw) {
    if (typeof raw !== 'string') return null;
    const match = raw.trim().match(/^(\d{1,2}):(\d{2})/);
    if (!match) return null;
    const h = Number(match[1]);
    const m = Number(match[2]);
    if (h < 0 || h > 23 || m < 0 || m > 59) return null;
    return h * 3600 + m * 60;
}

function formatReadableDate(rawDate, dayName = '') {
    try {
        const parsed = new Date(`${rawDate}T00:00:00`);
        if (Number.isNaN(parsed.getTime())) return dayName ? `${dayName}, ${rawDate}` : rawDate;
        const formatted = new Intl.DateTimeFormat('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        }).format(parsed);
        return formatted;
    } catch {
        return dayName ? `${dayName}, ${rawDate}` : rawDate;
    }
}

const nextPrayer = computed(() => {
    if (timings.value.length === 0) return null;

    const current = new Date(nowMs.value);
    const nowSeconds = current.getHours() * 3600 + current.getMinutes() * 60 + current.getSeconds();

    for (const slot of timings.value) {
        const targetSeconds = parseTimeToSeconds(slot.time);
        if (targetSeconds !== null && targetSeconds > nowSeconds) {
            const diff = targetSeconds - nowSeconds;
            return {
                key: slot.key,
                label: slot.label,
                time: slot.time,
                isTomorrow: false,
                countdown: `${pad2(diff / 3600)}:${pad2((diff % 3600) / 60)}:${pad2(diff % 60)}`,
            };
        }
    }

    const imsakFallback = tomorrowImsak.value || timings.value.find((s) => s.key === 'imsak')?.time || '';
    const imsakSeconds = parseTimeToSeconds(imsakFallback);
    if (imsakSeconds === null) return null;

    const diffTomorrow = 86400 - nowSeconds + imsakSeconds;
    return {
        key: 'imsak',
        label: 'Imsak',
        time: imsakFallback,
        isTomorrow: true,
        countdown: `${pad2(diffTomorrow / 3600)}:${pad2((diffTomorrow % 3600) / 60)}:${pad2(diffTomorrow % 60)}`,
    };
});

async function fetchPrayerSchedule() {
    loading.value = true;
    errorText.value = '';

    let prefs = null;
    try {
        prefs = await loadWorshipPrefs();
    } catch {
        prefs = null;
    }

    const region = prefs?.prayer_region;
    if (!region?.province || !region?.regency) {
        hasRegion.value = false;
        loading.value = false;
        timings.value = [];
        return;
    }

    hasRegion.value = true;
    city.value = region.regency;

    if (abortController) {
        abortController.abort();
    }
    abortController = new AbortController();

    const now = new Date();
    const month = now.getMonth() + 1;
    const year = now.getFullYear();
    const todayKey = getLocalDateKey(now);
    const tomorrow = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
    const tomorrowKey = getLocalDateKey(tomorrow);

    try {
        const params = new URLSearchParams({
            provinsi: region.province,
            kabkota: region.regency,
            bulan: String(month),
            tahun: String(year),
        });

        const res = await fetch(`${WORSHIP_ENDPOINTS.prayerSchedule}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            signal: abortController.signal,
        });

        if (!res.ok) {
            throw new Error('HTTP error');
        }

        const payload = await res.json();
        const data = payload?.data || payload;
        const days = Array.isArray(data?.days) ? data.days : [];

        const todayRow = days.find((d) => String(d?.date || '').startsWith(todayKey))
            || days.find((d) => Number(d?.day) === now.getDate())
            || null;

        const nextDayRow = days.find((d) => String(d?.date || '').startsWith(tomorrowKey))
            || days.find((d) => Number(d?.day) === tomorrow.getDate())
            || null;

        if (!todayRow) {
            timings.value = [];
            errorText.value = 'Jadwal hari ini belum tersedia.';
            loading.value = false;
            return;
        }

        city.value = data?.regency || region.regency;
        dateLabel.value = formatReadableDate(todayRow.date || todayKey, todayRow.day_name || '');
        attribution.value = data?.source?.attribution_name || '';
        tomorrowImsak.value = typeof nextDayRow?.imsak === 'string' ? nextDayRow.imsak : '';

        timings.value = PRAYER_SLOTS.map((slot) => ({
            key: slot.key,
            label: slot.label,
            icon: slot.icon,
            time: typeof todayRow[slot.key] === 'string' ? todayRow[slot.key] : '—',
        }));

        loading.value = false;
    } catch (err) {
        if (err?.name === 'AbortError') return;
        timings.value = [];
        errorText.value = 'Tidak dapat memuat jadwal otomatis. Periksa koneksi internet Anda.';
        loading.value = false;
    }
}

onMounted(() => {
    fetchPrayerSchedule();
    ticker = window.setInterval(() => {
        nowMs.value = Date.now();
    }, 1000);
});

onBeforeUnmount(() => {
    if (ticker !== null) {
        window.clearInterval(ticker);
        ticker = null;
    }
    if (abortController) {
        abortController.abort();
        abortController = null;
    }
});
</script>

<template>
    <section
        aria-label="Jadwal salat hari ini"
        class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#075B48] via-[#076C5B] to-[#087E78] text-warm-white shadow-[0_14px_34px_rgba(7,91,72,0.22)] border border-white/10"
    >
        <!-- Aksen geometris halus CSS -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-[#D6AD55]/18 blur-2xl"
        />
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -bottom-16 -left-12 w-40 h-40 rounded-full bg-white/10 blur-2xl"
        />

        <div class="relative p-4 sm:p-5 space-y-4">
            <!-- Header lokasi & hitung mundur -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#F4DDA3]">
                        <AppIcon name="map-pin" :size="13" />
                        <span class="truncate">{{ hasRegion && city ? city : 'Lokasi Belum Diatur' }}</span>
                    </div>
                    <h2 class="text-base sm:text-lg font-bold leading-snug tracking-tight">
                        Jadwal Hari Ini
                    </h2>
                    <p v-if="dateLabel" class="text-xs text-warm-white/80">
                        {{ dateLabel }}
                    </p>
                </div>

                <!-- Highlight waktu berikutnya + live countdown -->
                <div
                    v-if="!loading && hasRegion && nextPrayer"
                    class="flex items-center justify-between sm:justify-end gap-3 rounded-2xl bg-black/18 border border-white/15 px-3.5 py-2.5 shrink-0"
                >
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#D6AD55] nr-pulse-dot shrink-0" aria-hidden="true" />
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-warm-white/75 leading-tight">
                                Menuju {{ nextPrayer.label }}{{ nextPrayer.isTomorrow ? ' (Besok)' : '' }}
                            </p>
                            <p class="text-xs font-semibold text-[#F4DDA3]">
                                {{ nextPrayer.time }}
                            </p>
                        </div>
                    </div>
                    <div class="text-right pl-3 border-l border-white/15">
                        <p class="text-base sm:text-lg font-bold tabular-nums leading-none tracking-tight text-white">
                            {{ nextPrayer.countdown }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Loading skeleton -->
            <div v-if="loading" class="grid grid-cols-3 sm:grid-cols-6 gap-2" aria-busy="true">
                <div
                    v-for="n in 6"
                    :key="n"
                    class="h-[68px] rounded-2xl nr-shimmer border border-white/10"
                />
            </div>

            <!-- Lokasi belum diatur -->
            <div
                v-else-if="!hasRegion"
                class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl bg-white/10 border border-white/15 p-3.5"
            >
                <div class="flex items-start gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-[#D6AD55]/20 text-[#F4DDA3] flex items-center justify-center shrink-0">
                        <AppIcon name="compass" :size="18" />
                    </span>
                    <p class="text-xs sm:text-sm text-warm-white/90 leading-relaxed">
                        Pilih provinsi dan kabupaten/kota Anda agar waktu <strong>Imsak &amp; 5 salat wajib</strong> serta hitung mundur otomatis tampil di sini.
                    </p>
                </div>
                <Link
                    :href="ROUTES.prayerTimes"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#D6AD55] text-[#142E2A] hover:bg-[#E2BD6B] transition-colors px-4 py-2 text-xs font-bold shrink-0"
                >
                    Atur Lokasi
                    <AppIcon name="chevron-right" :size="14" />
                </Link>
            </div>

            <!-- Error / offline -->
            <div
                v-else-if="errorText"
                class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl bg-black/20 border border-white/15 p-3.5"
            >
                <div class="flex items-start gap-2 text-xs text-warm-white/90">
                    <AppIcon name="alert" :size="16" class="text-[#F4DDA3] shrink-0 mt-0.5" />
                    <span>{{ errorText }}</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-xl bg-white/15 hover:bg-white/25 transition-colors px-3 py-1.5 text-xs font-semibold cursor-pointer"
                        @click="fetchPrayerSchedule"
                    >
                        <AppIcon name="refresh" :size="13" />
                        Coba Lagi
                    </button>
                    <Link
                        :href="ROUTES.prayerTimes"
                        class="inline-flex items-center gap-1 rounded-xl bg-[#D6AD55] text-[#142E2A] px-3 py-1.5 text-xs font-bold"
                    >
                        Buka Jadwal
                    </Link>
                </div>
            </div>

            <!-- Strip 6 waktu (Imsak + 5 salat wajib) -->
            <template v-else>
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
                    <div
                        v-for="slot in timings"
                        :key="slot.key"
                        class="rounded-2xl px-2.5 py-2.5 text-center transition-all border"
                        :class="nextPrayer && nextPrayer.key === slot.key && !nextPrayer.isTomorrow
                            ? 'bg-[#D6AD55]/22 border-[#D6AD55] shadow-[0_6px_18px_rgba(214,173,85,0.22)]'
                            : 'bg-white/10 border-white/12 hover:bg-white/15'"
                    >
                        <div class="flex items-center justify-center gap-1 mb-1">
                            <AppIcon
                                :name="slot.icon"
                                :size="13"
                                :class="nextPrayer && nextPrayer.key === slot.key && !nextPrayer.isTomorrow ? 'text-[#F4DDA3]' : 'text-warm-white/75'"
                            />
                            <span
                                class="text-[11px] font-semibold"
                                :class="nextPrayer && nextPrayer.key === slot.key && !nextPrayer.isTomorrow ? 'text-[#F4DDA3]' : 'text-warm-white/80'"
                            >
                                {{ slot.label }}
                            </span>
                        </div>
                        <p class="text-sm sm:text-[15px] font-bold tabular-nums tracking-tight text-white">
                            {{ slot.time }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 text-[11px] text-warm-white/75 pt-0.5">
                    <span class="truncate">
                        <template v-if="attribution">Sumber: {{ attribution }}</template>
                        <template v-else>Data mengikuti zona waktu lokasi terpilih</template>
                    </span>
                    <Link
                        :href="ROUTES.prayerTimes"
                        class="inline-flex items-center gap-1 font-semibold text-[#F4DDA3] hover:text-white transition-colors shrink-0"
                    >
                        Jadwal Lengkap
                        <AppIcon name="chevron-right" :size="13" />
                    </Link>
                </div>
            </template>
        </div>
    </section>
</template>
