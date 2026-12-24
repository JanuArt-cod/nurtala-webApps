<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';

const props = defineProps({
    banners: { type: Array, default: () => [] },
    autoplayMs: { type: Number, default: 7000 },
});

const ALLOWED_YOUTUBE_HOSTS = new Set([
    'youtube.com',
    'www.youtube.com',
    'm.youtube.com',
    'youtu.be',
    'www.youtube-nocookie.com',
]);
const VIDEO_ID_RE = /^[A-Za-z0-9_-]{11}$/;

function toSafeYouTubeUrl(raw) {
    if (typeof raw !== 'string') return null;
    const trimmed = raw.trim();
    if (!trimmed || trimmed.length > 500) return null;

    try {
        const parsed = new URL(trimmed);
        if (parsed.protocol !== 'https:') return null;
        if (parsed.username || parsed.password || parsed.port) return null;

        const host = parsed.hostname.toLowerCase();
        if (!ALLOWED_YOUTUBE_HOSTS.has(host)) return null;

        let id = null;
        if (host === 'youtu.be') {
            const m = parsed.pathname.match(/^\/([A-Za-z0-9_-]{11})$/);
            id = m ? m[1] : null;
        } else if (parsed.pathname === '/watch') {
            const v = parsed.searchParams.get('v');
            id = v && VIDEO_ID_RE.test(v) ? v : null;
        } else {
            const m = parsed.pathname.match(/^\/(?:shorts|live|embed)\/([A-Za-z0-9_-]{11})\/?$/);
            id = m ? m[1] : null;
        }

        return id ? `https://www.youtube.com/watch?v=${id}` : null;
    } catch {
        return null;
    }
}

function toSafeImageUrl(raw) {
    if (typeof raw !== 'string') return null;
    const trimmed = raw.trim();
    if (!trimmed || trimmed.startsWith('//')) return null;

    const cleanPath = trimmed.split('?')[0].split('#')[0].toLowerCase();
    if (cleanPath.endsWith('.svg')) return null;

    if (trimmed.startsWith('/')) return trimmed;

    try {
        const parsed = new URL(trimmed);
        if (parsed.protocol !== 'https:' || parsed.username || parsed.password) return null;
        return parsed.toString();
    } catch {
        return null;
    }
}

const slides = computed(() =>
    (Array.isArray(props.banners) ? props.banners : [])
        .map((banner, index) => {
            const imageUrl = toSafeImageUrl(banner?.image_url);
            if (!imageUrl) return null;

            return {
                id: banner?.id ?? `slide-${index}`,
                label: typeof banner?.label === 'string' ? banner.label.trim() : '',
                title: typeof banner?.title === 'string' ? banner.title.trim() : '',
                subtitle: typeof banner?.subtitle === 'string' ? banner.subtitle.trim() : '',
                imageUrl,
                imageAlt: typeof banner?.image_alt === 'string' && banner.image_alt.trim()
                    ? banner.image_alt.trim()
                    : 'Banner Ruang Ilmu & Refleksi',
                youtubeUrl: toSafeYouTubeUrl(banner?.youtube_url),
            };
        })
        .filter(Boolean),
);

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
const safeAutoplayMs = computed(() => Math.max(5000, Number(props.autoplayMs) || 7000));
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
    autoplayTimer = setInterval(() => goNext(), safeAutoplayMs.value);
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

watch(() => slides.value.length, (nextLen) => {
    if (nextLen === 0 || activeIndex.value >= nextLen) {
        activeIndex.value = 0;
    }
    syncAutoplay();
});

watch(canAutoplay, syncAutoplay);

onMounted(() => {
    if (typeof window !== 'undefined' && window.matchMedia) {
        reducedMotionMq = window.matchMedia('(prefers-reduced-motion: reduce)');
        prefersReducedMotion.value = reducedMotionMq.matches;
        reducedMotionMq.addEventListener?.('change', handleReducedMotionChange);
    }
    document.addEventListener('visibilitychange', handleVisibilityChange);
    syncAutoplay();
});

onBeforeUnmount(() => {
    stopAutoplay();
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    reducedMotionMq?.removeEventListener?.('change', handleReducedMotionChange);
});
</script>

<template>
    <div
        v-if="slides.length > 0"
        role="region"
        aria-roledescription="carousel"
        aria-label="Banner Ruang Ilmu & Refleksi"
        class="relative w-full max-w-full min-w-0 overflow-hidden rounded-[var(--radius-lg)] border border-white/15 bg-dark-brand"
        @mouseenter="isHovered = true"
        @mouseleave="isHovered = false"
        @focusin="isFocused = true"
        @focusout="handleFocusOut"
        @keydown.left.prevent="hasMultiple && goPrev()"
        @keydown.right.prevent="hasMultiple && goNext()"
    >
        <div class="grid min-h-[168px] sm:min-h-[192px] lg:min-h-[212px]">
            <div
                v-for="(slide, idx) in slides"
                :key="slide.id"
                role="group"
                aria-roledescription="slide"
                :aria-label="`${idx + 1} dari ${slides.length}`"
                :aria-hidden="idx !== activeIndex"
                class="col-start-1 row-start-1 w-full h-full transition-opacity ease-out motion-reduce:transition-none"
                :class="idx === activeIndex ? 'opacity-100 z-10' : 'opacity-0 pointer-events-none z-0'"
                :style="{ transitionDuration: prefersReducedMotion ? '0ms' : '550ms' }"
            >
                <component
                    :is="slide.youtubeUrl ? 'a' : 'div'"
                    :href="slide.youtubeUrl || undefined"
                    :target="slide.youtubeUrl ? '_blank' : undefined"
                    :rel="slide.youtubeUrl ? 'noopener noreferrer' : undefined"
                    :tabindex="slide.youtubeUrl && idx === activeIndex ? 0 : (slide.youtubeUrl ? -1 : undefined)"
                    :aria-label="slide.youtubeUrl ? `${slide.title || slide.imageAlt} — Tonton di YouTube (tab baru)` : undefined"
                    class="group relative flex flex-col justify-end w-full h-full min-h-[168px] sm:min-h-[192px] lg:min-h-[212px] p-5 sm:p-6 lg:p-7 overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand focus-visible:ring-inset"
                    :class="slide.youtubeUrl ? 'cursor-pointer' : ''"
                >
                    <img
                        v-if="!failedImageIds.has(slide.id)"
                        :src="slide.imageUrl"
                        :alt="slide.imageAlt"
                        class="absolute inset-0 w-full h-full object-cover transition-transform duration-500 ease-out motion-reduce:transition-none"
                        :class="slide.youtubeUrl ? 'group-hover:scale-[1.02]' : ''"
                        loading="eager"
                        decoding="async"
                        @error="markImageFailed(slide.id)"
                    />
                    <div
                        v-else
                        aria-hidden="true"
                        class="absolute inset-0 bg-[radial-gradient(circle_at_85%_18%,rgba(214,173,85,0.20),transparent_46%),linear-gradient(135deg,#142e2a_0%,#075b48_65%,#087e78_100%)]"
                    />
                    <div
                        v-if="slide.label || slide.title || slide.subtitle || slide.youtubeUrl || failedImageIds.has(slide.id)"
                        aria-hidden="true"
                        class="absolute inset-0 bg-gradient-to-t from-dark-brand/85 via-dark-brand/35 to-transparent"
                    />
                    <div class="relative z-10 space-y-1.5 max-w-2xl" :class="hasMultiple ? 'pb-7 sm:pb-6' : ''">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                v-if="slide.label"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-gold-brand/25 text-gold-brand text-[11px] font-semibold backdrop-blur-[2px]"
                            >
                                {{ slide.label }}
                            </span>
                            <span
                                v-if="slide.youtubeUrl"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-dark-brand/75 text-warm-white text-[11px] font-semibold border border-white/20 backdrop-blur-[2px]"
                            >
                                <span>Tonton di YouTube &#8599;</span>
                            </span>
                        </div>
                        <h2
                            v-if="slide.title"
                            class="text-lg sm:text-xl lg:text-2xl font-bold leading-snug text-warm-white break-words"
                        >
                            {{ slide.title }}
                        </h2>
                        <p
                            v-if="slide.subtitle"
                            class="text-xs sm:text-sm text-warm-white/85 break-words leading-relaxed"
                        >
                            {{ slide.subtitle }}
                        </p>
                    </div>
                </component>
            </div>
        </div>

        <div
            v-if="hasMultiple"
            class="absolute bottom-3 inset-x-4 z-20 flex items-center justify-between gap-2 pointer-events-none"
        >
            <div class="flex items-center gap-1.5 pointer-events-auto" role="group" aria-label="Pilih slide banner">
                <button
                    v-for="(slide, idx) in slides"
                    :key="`dot-${slide.id}`"
                    type="button"
                    class="h-2 rounded-full transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand"
                    :class="idx === activeIndex ? 'w-5 bg-gold-brand' : 'w-2 bg-white/55 hover:bg-white/85'"
                    :aria-label="`Tampilkan banner ${idx + 1}`"
                    :aria-current="idx === activeIndex ? 'true' : undefined"
                    @click="goTo(idx)"
                />
            </div>
            <div class="flex items-center gap-1 pointer-events-auto">
                <button
                    v-if="!prefersReducedMotion"
                    type="button"
                    class="w-7 h-7 rounded-full bg-dark-brand/70 hover:bg-dark-brand/90 text-warm-white border border-white/20 flex items-center justify-center text-xs font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand"
                    :aria-label="isUserPaused ? 'Lanjutkan putar otomatis banner' : 'Jeda putar otomatis banner'"
                    :aria-pressed="isUserPaused"
                    @click="isUserPaused = !isUserPaused"
                >
                    <span aria-hidden="true">{{ isUserPaused ? '&#9654;' : '&#10074;&#10074;' }}</span>
                </button>
                <button
                    type="button"
                    class="w-7 h-7 rounded-full bg-dark-brand/70 hover:bg-dark-brand/90 text-warm-white border border-white/20 flex items-center justify-center focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand"
                    aria-label="Banner sebelumnya"
                    @click="goPrev"
                >
                    <AppIcon name="back" :size="14" />
                </button>
                <button
                    type="button"
                    class="w-7 h-7 rounded-full bg-dark-brand/70 hover:bg-dark-brand/90 text-warm-white border border-white/20 flex items-center justify-center focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand"
                    aria-label="Banner berikutnya"
                    @click="goNext"
                >
                    <span aria-hidden="true" class="text-xs font-bold">&rsaquo;</span>
                </button>
            </div>
        </div>
    </div>

    <div
        v-else
        class="relative overflow-hidden rounded-[var(--radius-lg)] bg-[radial-gradient(circle_at_85%_18%,rgba(214,173,85,0.20),transparent_46%),linear-gradient(135deg,#142e2a_0%,#075b48_65%,#087e78_100%)] border border-white/15 p-5 sm:p-6 lg:p-7 min-h-[168px] sm:min-h-[192px] lg:min-h-[212px] flex flex-col justify-center"
    >
        <span class="inline-flex self-start items-center px-2.5 py-0.5 rounded-full bg-gold-brand/20 text-gold-brand text-[11px] font-semibold mb-2.5">
            Ruang Ilmu &amp; Refleksi
        </span>
        <h2 class="text-base sm:text-lg lg:text-xl font-bold leading-snug text-warm-white max-w-xl">
            Artikel, hadis dengan rujukan jelas, dan video pilihan
        </h2>
        <p class="text-xs sm:text-sm text-warm-white/80 leading-relaxed max-w-xl mt-1.5">
            Banner dan konten berbagi kebaikan akan hadir di sini setelah diterbitkan melalui Panel Admin.
        </p>
    </div>
</template>
