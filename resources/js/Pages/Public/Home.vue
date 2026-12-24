<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import HomeBannerCarousel from '@/Components/Home/HomeBannerCarousel.vue';
import HomePrayerCard from '@/Components/Home/HomePrayerCard.vue';
import HomeDynamicSections from '@/Components/Home/HomeDynamicSections.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';
import { useScrollReveal } from '@/Composables/useScrollReveal';
import { getAllBookmarks, getLastRead } from '@/Services/indexeddb/quranStorage';
import { loadLearningSnapshot } from '@/Services/indexeddb/learningRepo';

defineProps({
    banners: { type: Array, default: () => [] },
    bannerLoadFailed: { type: Boolean, default: false },
    featuredContent: { type: Array, default: () => [] },
    homeSections: { type: Array, default: () => [] },
    meta: { type: Object, required: true },
});

useScrollReveal();

const UNIT_LABELS = {
    ayah: 'ayat',
    page: 'halaman',
    minutes: 'menit',
};

const shortcuts = [
    { label: "Al-Qur'an", href: ROUTES.quran, icon: 'book', tone: 'bg-[#E1F5EE] text-emerald-brand' },
    { label: 'Tasbih', href: ROUTES.tasbih, icon: 'bead', tone: 'bg-[#FDF3DC] text-[#7A5812]' },
    { label: 'Doa', href: ROUTES.worship, icon: 'pray', tone: 'bg-[#E6F4F3] text-teal-brand' },
    { label: 'Hadis', href: ROUTES.kebaikanHadiths, icon: 'scroll', tone: 'bg-[#EEF1EF] text-ink-primary' },
    { label: 'Jadwal Salat', href: ROUTES.prayerTimes, icon: 'clock', tone: 'bg-[#E1F5EE] text-emerald-brand' },
    { label: "Belajar Qur'an", href: ROUTES.learning, icon: 'cap', tone: 'bg-[#FDF3DC] text-[#7A5812]' },
];

const quranProgress = ref({
    loading: true,
    lastRead: null,
    bookmarkCount: 0,
    memorizedCount: 0,
    dailyGoalText: '',
});

const lastReadUrl = computed(() => {
    const lr = quranProgress.value.lastRead;
    if (lr?.surah_slug) {
        return `${ROUTES.quran}/surah/${encodeURIComponent(lr.surah_slug)}`;
    }
    return ROUTES.quran;
});

function getLocalDateKey(date = new Date()) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

async function loadLocalProgress() {
    try {
        const [lastRead, bookmarks, snapshot] = await Promise.all([
            getLastRead().catch(() => null),
            getAllBookmarks().catch(() => []),
            loadLearningSnapshot().catch(() => null),
        ]);

        const records = Array.isArray(snapshot?.memorizationRecords) ? snapshot.memorizationRecords : [];
        const memorizedCount = records.filter((r) => r?.status === 'hafal').length;

        const goal = snapshot?.readingGoal || null;
        let dailyGoalText = '';
        if (goal && Number(goal.target_value) > 0 && goal.target_type) {
            const unitLabel = UNIT_LABELS[goal.target_type] || String(goal.target_type);
            const todayKey = getLocalDateKey(new Date());
            const completedToday = (Array.isArray(snapshot?.activities) ? snapshot.activities : [])
                .filter(
                    (act) =>
                        act?.activity_type === 'reading_log' &&
                        act?.unit_type === goal.target_type &&
                        act?.local_date === todayKey,
                )
                .reduce((sum, act) => sum + (Number(act?.amount) > 0 ? Number(act.amount) : 0), 0);
            dailyGoalText = `${completedToday}/${goal.target_value} ${unitLabel}`;
        }

        quranProgress.value = {
            loading: false,
            lastRead,
            bookmarkCount: Array.isArray(bookmarks) ? bookmarks.length : 0,
            memorizedCount,
            dailyGoalText,
        };
    } catch {
        quranProgress.value = {
            loading: false,
            lastRead: null,
            bookmarkCount: 0,
            memorizedCount: 0,
            dailyGoalText: '',
        };
    }
}

onMounted(() => {
    loadLocalProgress();
});
</script>

<template>
    <Head>
        <title>{{ meta.title }}</title>
        <meta name="description" :content="meta.description" />
        <link rel="canonical" :href="meta.canonical" />
    </Head>

    <PublicLayout>
        <!-- Hero emerald + Banner Dinamis -->
        <section class="relative overflow-hidden bg-gradient-to-b from-[#075B48] via-[#064F3F] to-[#F8F8F3] pt-3 pb-10 sm:pt-5 sm:pb-14">
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-x-0 top-0 h-56 opacity-40"
                style="background: radial-gradient(circle at 18% 20%, rgba(214, 173, 85, 0.28), transparent 46%), radial-gradient(circle at 84% 12%, rgba(255, 255, 255, 0.16), transparent 42%);"
            />
            <div class="relative max-w-6xl mx-auto px-4 lg:px-8">
                <!-- Header brand (mobile/tablet) + sapaan -->
                <div class="mb-3 lg:mb-4 space-y-2.5 nr-reveal">
                    <!-- Brand bar mobile/tablet; di desktop (>=1024px) sudah tampil di DesktopNav -->
                    <div class="flex items-center justify-between gap-3 lg:hidden">
                        <Link :href="ROUTES.home" class="flex items-center gap-2.5 min-w-0">
                            <img
                                src="/favicon.svg"
                                alt=""
                                class="w-9 h-9 rounded-xl bg-white/10 ring-1 ring-white/20 shrink-0"
                            />
                            <div class="min-w-0 leading-tight">
                                <p class="text-[11px] font-medium text-[#F4DDA3] truncate">
                                    Assalamu'alaikum
                                </p>
                                <p class="text-sm font-extrabold tracking-[0.1em] text-warm-white truncate">
                                    NURTALA
                                </p>
                            </div>
                        </Link>
                        <Link
                            :href="ROUTES.quran"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/14 hover:bg-white/22 backdrop-blur-sm border border-white/20 px-3.5 py-2 text-xs font-semibold text-white transition-colors shrink-0"
                        >
                            <AppIcon name="book" :size="15" />
                            <span>Qur'an</span>
                        </Link>
                    </div>

                    <div class="flex items-center justify-between gap-3 text-warm-white">
                        <div class="min-w-0">
                            <p class="hidden lg:block text-[11px] font-semibold uppercase tracking-[0.14em] text-[#F4DDA3]">
                                Assalamu'alaikum
                            </p>
                        </div>
                        <Link
                            :href="ROUTES.quran"
                            class="hidden lg:inline-flex items-center gap-1.5 rounded-full bg-white/14 hover:bg-white/22 backdrop-blur-sm border border-white/20 px-3.5 py-2 text-xs font-semibold text-white transition-colors shrink-0"
                        >
                            <AppIcon name="book" :size="15" />
                            <span>Baca Qur'an</span>
                        </Link>
                    </div>
                </div>

                <!-- Carousel Banner -->
                <div class="nr-reveal nr-reveal-1">
                    <HomeBannerCarousel
                        :banners="banners"
                        :failed="bannerLoadFailed"
                    />
                </div>
            </div>
        </section>

        <!-- Konten Utama -->
        <div class="max-w-6xl mx-auto px-4 lg:px-8 -mt-6 sm:-mt-8 space-y-6 lg:space-y-8">
            <!-- Baris 1: Jadwal Salat & Lanjutkan Membaca (Seimbang di Desktop) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-stretch nr-reveal nr-reveal-2">
                <div class="lg:col-span-8">
                    <HomePrayerCard class="h-full" />
                </div>

                <!-- Lanjutkan Membaca + Progres Lokal -->
                <aside class="lg:col-span-4 rounded-3xl bg-white border border-black/5 shadow-[0_10px_28px_rgba(20,46,42,0.06)] p-4 sm:p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-brand">
                                <AppIcon name="bookmark-filled" :size="14" />
                                Aktivitas Qur'an
                            </span>
                            <span v-if="quranProgress.dailyGoalText" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-[#FDF3DC] text-[#7A5812]">
                                Target {{ quranProgress.dailyGoalText }}
                            </span>
                        </div>

                        <div v-if="quranProgress.loading" class="h-14 rounded-2xl bg-sage-soft/70 animate-pulse" />

                        <Link
                            v-else-if="quranProgress.lastRead"
                            :href="lastReadUrl"
                            class="nr-card-lift flex items-center justify-between gap-3 rounded-2xl bg-gradient-to-r from-[#F2F8F5] to-[#F8FAF7] border border-emerald-brand/12 p-3.5"
                        >
                            <div class="min-w-0">
                                <p class="text-[11px] text-ink-muted">Terakhir dibaca</p>
                                <p class="text-sm font-bold text-ink-primary truncate">
                                    {{ quranProgress.lastRead.surah_name }}
                                </p>
                                <p class="text-xs font-medium text-emerald-brand">
                                    Ayat {{ quranProgress.lastRead.ayah_number }}
                                </p>
                            </div>
                            <span class="w-9 h-9 rounded-xl bg-emerald-brand text-white flex items-center justify-center shrink-0">
                                <AppIcon name="chevron-right" :size="18" />
                            </span>
                        </Link>

                        <Link
                            v-else
                            :href="ROUTES.quran"
                            class="nr-card-lift flex items-center justify-between gap-3 rounded-2xl bg-[#F6F8F6] border border-black/5 p-3.5"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ink-primary">Mulai Membaca</p>
                                <p class="text-xs text-ink-muted">Buka Al-Qur'an Digital &amp; simpan penanda terakhir.</p>
                            </div>
                            <span class="w-9 h-9 rounded-xl bg-[#E1F5EE] text-emerald-brand flex items-center justify-center shrink-0">
                                <AppIcon name="book" :size="18" />
                            </span>
                        </Link>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-1 border-t border-black/5">
                        <Link
                            :href="ROUTES.quran"
                            class="rounded-2xl bg-[#FAFBF9] hover:bg-[#F2F6F4] transition-colors p-2.5 text-center border border-black/5"
                        >
                            <p class="text-base font-extrabold text-ink-primary tabular-nums">
                                {{ quranProgress.bookmarkCount }}
                            </p>
                            <p class="text-[11px] text-ink-muted">Bookmark</p>
                        </Link>
                        <Link
                            :href="ROUTES.learning"
                            class="rounded-2xl bg-[#FAFBF9] hover:bg-[#F2F6F4] transition-colors p-2.5 text-center border border-black/5"
                        >
                            <p class="text-base font-extrabold text-ink-primary tabular-nums">
                                {{ quranProgress.memorizedCount }}
                            </p>
                            <p class="text-[11px] text-ink-muted">Hafalan</p>
                        </Link>
                    </div>
                </aside>
            </div>

            <!-- Baris 2: Menu Cepat -->
            <section aria-label="Menu cepat" class="nr-reveal nr-reveal-3">
                <div class="flex items-center justify-between mb-3">
                    <!-- <h2 class="text-sm sm:text-base font-bold text-ink-primary">Akses Cepat</h2> -->
                </div>
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5 sm:gap-3">
                    <Link
                        v-for="item in shortcuts"
                        :key="item.label"
                        :href="item.href"
                        class="nr-card-lift rounded-2xl bg-white border border-black/5 shadow-[0_6px_18px_rgba(20,46,42,0.04)] p-3 sm:p-3.5 flex flex-col items-center justify-center gap-2 text-center"
                    >
                        <span
                            class="w-11 h-11 rounded-2xl flex items-center justify-center transition-transform"
                            :class="item.tone"
                        >
                            <AppIcon :name="item.icon" :size="20" />
                        </span>
                        <span class="text-xs font-semibold text-ink-primary leading-tight line-clamp-1">
                            {{ item.label }}
                        </span>
                    </Link>
                </div>
            </section>

            <!-- Baris 3+: Bagian Beranda Dinamis (diatur bebas oleh Admin) -->
            <HomeDynamicSections :sections="homeSections" />
        </div>
    </PublicLayout>
</template>
