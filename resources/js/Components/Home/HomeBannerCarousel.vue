<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    banners: { type: Array, default: () => [] },
    failed: { type: Boolean, default: false },
    autoplayMs: { type: Number, default: 7000 },
});

const ALLOWED_FOCAL_POINTS = new Set([
    'center center',
    'top center',
    'bottom center',
    'center left',
    'center right',
    'top left',
    'top right',
    'bottom left',
    'bottom right',
]);

function normalizeFocalPoint(raw) {
    const val = typeof raw === 'string' ? raw.trim() : '';
    return ALLOWED_FOCAL_POINTS.has(val) ? val : 'center center';
}

function toSafeImageUrl(raw) {
    if (typeof raw !== 'string') return null;
    const trimmed = raw.trim();
    if (!trimmed || trimmed.startsWith('//') || trimmed.includes('..') || trimmed.includes('\\')) {
        return null;
    }

    const cleanPath = trimmed.split('?')[0].split('#')[0].toLowerCase();
    if (cleanPath.endsWith('.svg') || cleanPath.endsWith('.svgz')) {
        return null;
    }

    if (/^\/storage\/home-banners\/[a-zA-Z0-9._-]+\.(jpe?g|png|webp)(\?[a-zA-Z0-9=&_-]*)?$/.test(trimmed)) {
        return trimmed;
    }

    return null;
}

function toSafeCta(cta) {
    if (!cta || typeof cta !== 'object') return null;
    const type = typeof cta.type === 'string' ? cta.type.trim() : 'none';
    const label = typeof cta.label === 'string' ? cta.label.trim() : '';
    const target = typeof cta.target === 'string' ? cta.target.trim() : '';

    if (type === 'none' || !label || !target) return null;
    if (/[\x00-\x20\x7F\\]/.test(target)) return null;

    if (type === 'internal') {
        if (!target.startsWith('/') || target.startsWith('//') || target.includes('..')) return null;
        const pathOnly = target.split('?')[0].split('#')[0].toLowerCase();
        if (pathOnly === '/admin' || pathOnly.startsWith('/admin/')) return null;
        if (!/^\/(?:[a-zA-Z0-9\-._~\/]*)(?:\?[a-zA-Z0-9\-._~=&%]*)?(?:#[a-zA-Z0-9\-._~]*)?$/.test(target)) {
            return null;
        }
        return { type: 'internal', label, target };
    }

    if (type === 'external') {
        try {
            const parsed = new URL(target);
            if (parsed.protocol !== 'https:' || parsed.username || parsed.password) return null;
            return { type: 'external', label, target: parsed.toString() };
        } catch {
            return null;
        }
    }

    return null;
}

const slides = computed(() => {
    if (props.failed) return [];

    return (Array.isArray(props.banners) ? props.banners : [])
        .map((banner, index) => {
            const mobileUrl = toSafeImageUrl(banner?.image_mobile_url);
            const alt = typeof banner?.image_alt === 'string' ? banner.image_alt.trim() : '';
            const title = typeof banner?.title === 'string' ? banner.title.trim() : '';
            if (!mobileUrl || !alt || !title) return null;

            const desktopUrl = toSafeImageUrl(banner?.image_desktop_url) || mobileUrl;

            return {
                id: banner?.id ?? `home-banner-${index}`,
                label: typeof banner?.label === 'string' ? banner.label.trim() : '',
                title,
                subtitle: typeof banner?.subtitle === 'string' ? banner.subtitle.trim() : '',
                mobileUrl,
                desktopUrl,
                alt,
                focalMobile: normalizeFocalPoint(banner?.focal_point_mobile),
                focalDesktop: normalizeFocalPoint(banner?.focal_point_desktop),
                cta: toSafeCta(banner?.cta),
            };
        })
        .filter(Boolean);
});

const activeIndex = ref(0);
const failedImageIds = ref(new Set());
const isHovered = ref(false);
const isFocused = ref(false);
const isUserPaused = ref(false);
const isTabHidden = ref(typeof document !== 'undefined' ? document.hidden : false);
const prefersReducedMotion = ref(false);

let autoplayTimer = null;
let reducedMotionMq = null;

const hasMultiple = computed(() => slides.value.length > 1);
const safeAutoplayMs = computed(() => Math.min(12000, Math.max(6000, Number(props.autoplayMs) || 7000)));
const canAutoplay = computed(
    () =>
        hasMultiple.value &&
        !prefersReducedMotion.value &&
        !isUserPaused.value &&
        !isHovered.value &&
        !isFocused.value &&
        !isTabHidden.value,
);

function goTo(index) {
    const count = slides.value.length;
    if (count === 0) return;
    activeIndex.value = ((index % count) + count) % count;
}

function goPrev() {
    goTo(activeIndex.value - 1);
}

function goNext() {
    goTo(activeIndex.value + 1);
}

function markImageFailed(id) {
    const next = new Set(failedImageIds.value);
    next.add(id);
    failedImageIds.value = next;
}

function stopAutoplay() {
    if (autoplayTimer !== null) {
        clearInterval(autoplayTimer);
        autoplayTimer = null;
    }
}

function syncAutoplay() {
    stopAutoplay();
    if (!canAutoplay.value) return;
    autoplayTimer = setInterval(() => {
        goNext();
    }, safeAutoplayMs.value);
}

function handleVisibilityChange() {
    isTabHidden.value = document.hidden;
}

function handleFocusOut(event) {
    if (!event.currentTarget?.contains(event.relatedTarget)) {
        isFocused.value = false;
    }
}

function handleReducedMotionChange(event) {
    prefersReducedMotion.value = event.matches;
}

watch(
    () => slides.value.length,
    (len) => {
        if (len === 0 || activeIndex.value >= len) {
            activeIndex.value = 0;
        }
        syncAutoplay();
    },
);

watch(canAutoplay, syncAutoplay);

onMounted(() => {
    if (typeof window !== 'undefined' && window.matchMedia) {
        reducedMotionMq = window.matchMedia('(prefers-reduced-motion: reduce)');
        prefersReducedMotion.value = reducedMotionMq.matches;
        if (reducedMotionMq.addEventListener) {
            reducedMotionMq.addEventListener('change', handleReducedMotionChange);
        }
    }
    document.addEventListener('visibilitychange', handleVisibilityChange);
    syncAutoplay();
});

onBeforeUnmount(() => {
    stopAutoplay();
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    if (reducedMotionMq?.removeEventListener) {
        reducedMotionMq.removeEventListener('change', handleReducedMotionChange);
    }
});
</script>

<template>
    <!-- Carousel Dinamis (cross-fade, stack CSS Grid tanpa horizontal track & tanpa CLS) -->
    <div
        v-if="slides.length > 0"
        role="region"
        aria-roledescription="carousel"
        aria-label="Sorotan Utama NURTALA"
        class="relative w-full max-w-full min-w-0 overflow-hidden rounded-[var(--radius-lg)] bg-dark-brand border border-white/15 shadow-lg"
        @mouseenter="isHovered = true"
        @mouseleave="isHovered = false"
        @focusin="isFocused = true"
        @focusout="handleFocusOut"
        @keydown.left.prevent="hasMultiple && goPrev()"
        @keydown.right.prevent="hasMultiple && goNext()"
    >
        <div
            class="grid min-h-[228px] sm:min-h-[256px] lg:min-h-[312px]"
            :aria-live="canAutoplay ? 'off' : 'polite'"
        >
            <div
                v-for="(slide, idx) in slides"
                :key="slide.id"
                role="group"
                aria-roledescription="slide"
                :aria-label="`${idx + 1} dari ${slides.length}`"
                :aria-hidden="idx !== activeIndex"
                class="col-start-1 row-start-1 relative w-full h-full min-h-[228px] sm:min-h-[256px] lg:min-h-[312px] flex flex-col justify-end p-5 sm:p-6 lg:p-9 overflow-hidden transition-opacity ease-out motion-reduce:transition-none"
                :class="idx === activeIndex ? 'opacity-100 z-10' : 'opacity-0 pointer-events-none z-0'"
                :style="{ transitionDuration: prefersReducedMotion ? '0ms' : '550ms' }"
            >
                <!-- Gambar responsif mobile/desktop dengan focal point aman -->
                <picture v-if="!failedImageIds.has(slide.id)" class="contents">
                    <source media="(min-width: 1024px)" :srcset="slide.desktopUrl" />
                    <img
                        :src="slide.mobileUrl"
                        :alt="slide.alt"
                        class="banner-focal-img absolute inset-0 w-full h-full object-cover"
                        :style="{
                            '--fp-mobile': slide.focalMobile,
                            '--fp-desktop': slide.focalDesktop,
                        }"
                        :loading="idx === 0 ? 'eager' : 'lazy'"
                        :fetchpriority="idx === 0 ? 'high' : 'auto'"
                        decoding="async"
                        @error="markImageFailed(slide.id)"
                    />
                </picture>

                <!-- Fallback visual jika file gambar gagal dimuat -->
                <div
                    v-else
                    aria-hidden="true"
                    class="nurtala-fallback-surface absolute inset-0"
                />

                <!-- Overlay gelap terukur agar teks putih/emas tetap kontras di atas foto -->
                <div
                    aria-hidden="true"
                    class="absolute inset-0 bg-gradient-to-t from-dark-brand/95 via-dark-brand/65 to-dark-brand/45 lg:bg-gradient-to-r lg:from-dark-brand/95 lg:via-dark-brand/68 lg:to-dark-brand/20"
                />

                <!-- Lapisan konten -->
                <div
                    class="relative z-10 max-w-xl min-w-0 space-y-2.5"
                    :class="hasMultiple ? 'pb-10 sm:pb-9' : ''"
                >
                    <span
                        v-if="slide.label"
                        class="inline-flex items-center px-2.5 py-1 rounded-full bg-gold-brand/25 text-gold-brand text-[11px] font-semibold uppercase tracking-wider backdrop-blur-[2px]"
                    >
                        {{ slide.label }}
                    </span>

                    <component
                        :is="idx === activeIndex ? 'h1' : 'h2'"
                        class="text-xl sm:text-2xl lg:text-3xl font-bold leading-snug text-warm-white break-words"
                    >
                        {{ slide.title }}
                    </component>

                    <p
                        v-if="slide.subtitle"
                        class="text-xs sm:text-sm text-warm-white/90 leading-relaxed break-words"
                    >
                        {{ slide.subtitle }}
                    </p>

                    <div v-if="slide.cta" class="pt-1 flex flex-wrap gap-2.5">
                        <Link
                            v-if="slide.cta.type === 'internal'"
                            :href="slide.cta.target"
                            :tabindex="idx === activeIndex ? 0 : -1"
                            class="interactive-card inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-gold-brand text-dark-brand text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <span>{{ slide.cta.label }}</span>
                            <AppIcon name="chevron-right" :size="16" />
                        </Link>
                        <a
                            v-else
                            :href="slide.cta.target"
                            target="_blank"
                            rel="noopener noreferrer"
                            :tabindex="idx === activeIndex ? 0 : -1"
                            class="interactive-card inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-gold-brand text-dark-brand text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <span>{{ slide.cta.label }}</span>
                            <AppIcon name="external-link" :size="15" />
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kontrol manual carousel (sibling di luar <a>/<Link>, hanya muncul jika > 1 slide) -->
        <div
            v-if="hasMultiple"
            class="absolute bottom-3 inset-x-4 sm:inset-x-6 lg:inset-x-9 z-20 flex items-center justify-between gap-2 pointer-events-none"
        >
            <div class="flex items-center gap-1.5 pointer-events-auto" role="group" aria-label="Pilih slide banner">
                <button
                    v-for="(slide, idx) in slides"
                    :key="`dot-${slide.id}`"
                    type="button"
                    class="h-2.5 rounded-full transition-all cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand"
                    :class="idx === activeIndex ? 'w-6 bg-gold-brand' : 'w-2.5 bg-white/55 hover:bg-white/85'"
                    :aria-label="`Tampilkan banner ${idx + 1}: ${slide.title}`"
                    :aria-current="idx === activeIndex ? 'true' : undefined"
                    @click="goTo(idx)"
                />
            </div>

            <div class="flex items-center gap-1.5 pointer-events-auto">
                <button
                    v-if="!prefersReducedMotion"
                    type="button"
                    class="w-8 h-8 rounded-full bg-dark-brand/75 hover:bg-dark-brand/95 text-warm-white border border-white/20 flex items-center justify-center cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand"
                    :aria-label="isUserPaused ? 'Lanjutkan putar otomatis banner' : 'Jeda putar otomatis banner'"
                    :aria-pressed="isUserPaused"
                    @click="isUserPaused = !isUserPaused"
                >
                    <AppIcon :name="isUserPaused ? 'play' : 'pause'" :size="14" />
                </button>
                <button
                    type="button"
                    class="w-8 h-8 rounded-full bg-dark-brand/75 hover:bg-dark-brand/95 text-warm-white border border-white/20 flex items-center justify-center cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand"
                    aria-label="Banner sebelumnya"
                    @click="goPrev"
                >
                    <AppIcon name="chevron-left" :size="15" />
                </button>
                <button
                    type="button"
                    class="w-8 h-8 rounded-full bg-dark-brand/75 hover:bg-dark-brand/95 text-warm-white border border-white/20 flex items-center justify-center cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand"
                    aria-label="Banner berikutnya"
                    @click="goNext"
                >
                    <AppIcon name="chevron-right" :size="15" />
                </button>
            </div>
        </div>
    </div>

    <!-- Fallback brand lokal saat belum ada banner aktif atau saat pemuatan banner gagal -->
    <!-- Tagline "Cahaya Ilmu, Teman Ibadah." berstatus PROPOSED (BRAND_GUIDELINES.md) -->
    <div
        v-else
        class="nurtala-fallback-surface relative overflow-hidden rounded-[var(--radius-lg)] border border-white/15 p-5 sm:p-6 lg:p-9 min-h-[228px] sm:min-h-[256px] lg:min-h-[312px] flex flex-col justify-center shadow-lg"
    >
        <div class="relative z-10 max-w-xl min-w-0 space-y-3">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-full bg-gold-brand/20 text-gold-brand">
                <AppIcon name="sparkles" :size="13" />
                <span>NURTALA</span>
            </span>
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold leading-snug text-warm-white break-words">
                Cahaya Ilmu, Teman Ibadah.
            </h1>
            <p class="text-sm text-warm-white/85 leading-relaxed break-words">
                Akses Al-Qur'an Digital, latihan hafalan mandiri, jadwal ibadah harian, dan bacaan kebaikan dengan rujukan yang jelas dalam satu ruang tenang.
            </p>
            <div class="pt-1 flex flex-wrap gap-2.5">
                <Link
                    :href="ROUTES.quran"
                    class="interactive-card inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-gold-brand text-dark-brand text-sm font-semibold"
                >
                    Buka Al-Qur'an
                </Link>
                <Link
                    :href="ROUTES.worship"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 transition-colors text-warm-white text-sm font-semibold"
                >
                    Lihat Ibadah Harian
                </Link>
            </div>
        </div>
    </div>
</template>

<style scoped>
.banner-focal-img {
    object-position: var(--fp-mobile, center center);
}

@media (min-width: 1024px) {
    .banner-focal-img {
        object-position: var(--fp-desktop, center center);
    }
}

.nurtala-fallback-surface {
    background:
        radial-gradient(circle at 86% 18%, rgba(214, 173, 85, 0.24), transparent 44%),
        radial-gradient(circle at 12% 92%, rgba(8, 126, 120, 0.38), transparent 48%),
        linear-gradient(135deg, #142e2a 0%, #075b48 64%, #087e78 100%);
}
</style>
