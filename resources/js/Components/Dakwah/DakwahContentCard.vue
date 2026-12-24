<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/Components/Common/AppIcon.vue';
import {
    extractYouTubeVideoId,
    formatLocalIsoDate,
    getKindAppearance,
    getYouTubeThumbnailUrl,
    isSafeDakwahPath,
    isSafeRasterMediaUrl,
    isValidYouTubeId,
    toSafeYouTubeUrl,
} from '@/Services/dakwah/formatters';

const props = defineProps({
    item: { type: Object, required: true },
    compact: { type: Boolean, default: false },
});

const failedMediaUrls = ref(new Set());

watch(
    () => `${props.item.type}:${props.item.slug}:${props.item.cover_image_url || ''}:${props.item.youtube_video_id || ''}`,
    () => {
        failedMediaUrls.value = new Set();
    },
);

const isHadith = computed(() => props.item.type === 'hadith');
const isVideoKind = computed(() => props.item.content_kind === 'video' || Boolean(props.item.is_video_only));

const appearance = computed(() => {
    if (isVideoKind.value) {
        return {
            label: 'Video',
            badgeClass: 'bg-dark-brand text-warm-white',
            iconBoxClass: 'bg-dark-brand text-gold-brand',
            icon: 'play',
        };
    }
    return getKindAppearance(props.item.type, props.item.content_kind);
});

const safeYouTubeUrl = computed(() => toSafeYouTubeUrl(props.item.youtube_url));
const isExternalVideo = computed(() => Boolean(props.item.is_video_only && safeYouTubeUrl.value));

const cardHref = computed(() => {
    if (isExternalVideo.value) return safeYouTubeUrl.value;
    return isSafeDakwahPath(props.item.url) ? props.item.url : '/kebaikan';
});

const resolvedVideoId = computed(() => {
    if (isValidYouTubeId(props.item.youtube_video_id)) {
        return props.item.youtube_video_id.trim();
    }
    return extractYouTubeVideoId(props.item.youtube_url);
});

const hasVideo = computed(() => Boolean(props.item.has_youtube && safeYouTubeUrl.value));

const mediaCandidates = computed(() => {
    if (isHadith.value || props.compact) return [];
    const list = [];

    if (isSafeRasterMediaUrl(props.item.cover_image_url)) {
        list.push({
            url: props.item.cover_image_url.trim(),
            alt: props.item.cover_image_alt || props.item.title || 'Ilustrasi artikel',
        });
    }

    const ytThumb = getYouTubeThumbnailUrl(resolvedVideoId.value);
    if (ytThumb) {
        list.push({
            url: ytThumb,
            alt: props.item.cover_image_alt || props.item.title || 'Thumbnail video YouTube',
        });
    }

    return list;
});

const activeMedia = computed(() => (
    mediaCandidates.value.find((candidate) => !failedMediaUrls.value.has(candidate.url)) || null
));

function markMediaFailed(url) {
    const next = new Set(failedMediaUrls.value);
    next.add(url);
    failedMediaUrls.value = next;
}

const fallbackVisualClass = computed(() => {
    if (isVideoKind.value) {
        return 'bg-[radial-gradient(circle_at_80%_20%,rgba(214,173,85,0.22),transparent_48%),linear-gradient(135deg,#142e2a_0%,#075b48_65%,#087e78_100%)] text-gold-brand';
    }
    if (props.item.content_kind === 'sirah') {
        return 'bg-[radial-gradient(circle_at_85%_20%,rgba(214,173,85,0.22),transparent_50%),linear-gradient(135deg,#EAF4F2_0%,#D6EAE6_100%)] text-teal-brand';
    }
    if (props.item.content_kind === 'edukasi') {
        return 'bg-[radial-gradient(circle_at_85%_20%,rgba(7,91,72,0.12),transparent_52%),linear-gradient(135deg,#FAF3E2_0%,#F2E4C2_100%)] text-[#8A6417]';
    }
    return 'bg-[radial-gradient(circle_at_85%_20%,rgba(214,173,85,0.18),transparent_52%),linear-gradient(135deg,#E8F3EE_0%,#D5EAE0_100%)] text-emerald-brand';
});

const metaLabel = computed(() => {
    if (props.item.duration_label) return props.item.duration_label;
    if (isHadith.value && props.item.collection_name) {
        return props.item.reference_number
            ? `${props.item.collection_name} · No. ${props.item.reference_number}`
            : props.item.collection_name;
    }
    return formatLocalIsoDate(props.item.published_at_iso);
});

const footerMeta = computed(() => {
    const categoryName = props.item.categories?.[0]?.name || '';
    if (isHadith.value) {
        return [props.item.narrator, categoryName].filter(Boolean).join(' · ');
    }
    return categoryName;
});
</script>

<template>
    <component
        :is="isExternalVideo ? 'a' : Link"
        :href="cardHref"
        :target="isExternalVideo ? '_blank' : undefined"
        :rel="isExternalVideo ? 'noopener noreferrer' : undefined"
        :aria-label="isExternalVideo ? `${item.title} — Tonton di YouTube (tab baru)` : undefined"
        class="nurtala-card interactive-card group flex flex-col bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] min-w-0 max-w-full h-full overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-brand"
    >
        <!-- Header media visual khusus artikel / video (non-compact, non-hadis) -->
        <div
            v-if="!isHadith && !compact"
            class="relative aspect-[16/9] w-full overflow-hidden bg-sage-soft/50 shrink-0"
        >
            <img
                v-if="activeMedia"
                :src="activeMedia.url"
                :alt="activeMedia.alt"
                loading="lazy"
                decoding="async"
                class="w-full h-full object-cover transition-transform duration-300 ease-out group-hover:scale-[1.03] motion-reduce:transition-none"
                @error="markMediaFailed(activeMedia.url)"
            />

            <!-- Fallback visual lembut bila artikel teks saja atau gambar gagal dimuat -->
            <div
                v-else
                aria-hidden="true"
                class="w-full h-full flex items-center justify-center"
                :class="fallbackVisualClass"
            >
                <span class="w-12 h-12 rounded-2xl bg-white/75 backdrop-blur-[2px] flex items-center justify-center shadow-sm">
                    <AppIcon :name="appearance.icon" :size="24" />
                </span>
            </div>

            <!-- Overlay badge YouTube bila item memiliki video -->
            <span
                v-if="hasVideo"
                class="absolute bottom-2.5 left-2.5 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-dark-brand/85 text-warm-white text-[11px] font-semibold backdrop-blur-[2px] border border-white/15"
            >
                <AppIcon name="play" :size="12" />
                <span>{{ isExternalVideo ? 'Tonton di YouTube' : 'Video' }}</span>
                <AppIcon v-if="isExternalVideo" name="external-link" :size="11" />
            </span>
        </div>

        <!-- Isi kartu -->
        <div class="flex flex-1 items-start justify-between gap-3 p-4 sm:p-5 min-w-0">
            <div class="min-w-0 flex-1 space-y-2 flex flex-col h-full">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                        :class="appearance.badgeClass"
                    >
                        {{ item.kind_label || appearance.label }}
                    </span>
                    <span
                        v-if="isHadith && item.grading"
                        class="inline-flex items-center px-2 py-0.5 rounded-full bg-gold-brand/20 text-[#7A5812] text-[10px] font-semibold shrink-0"
                    >
                        {{ item.grading }}
                    </span>
                    <span v-if="metaLabel" class="text-[11px] text-ink-muted tabular-nums break-words">
                        {{ metaLabel }}
                    </span>
                </div>

                <h3
                    class="font-bold text-ink-primary leading-snug break-words group-hover:text-emerald-brand transition-colors"
                    :class="compact ? 'text-sm' : 'text-[15px] sm:text-base'"
                >
                    {{ item.title }}
                </h3>

                <!-- Matan Arab hadis dirender verbatim sebagai text node RTL -->
                <p
                    v-if="isHadith && item.arabic_text && !compact"
                    dir="rtl"
                    lang="ar"
                    class="arabic-text text-lg text-ink-primary/90 leading-[1.9] line-clamp-2 break-words"
                >
                    {{ item.arabic_text }}
                </p>

                <p
                    v-if="item.summary"
                    class="text-xs sm:text-[13px] text-ink-muted leading-relaxed line-clamp-2 break-words"
                >
                    {{ item.summary }}
                </p>

                <div
                    v-if="(footerMeta || (hasVideo && !compact)) && !compact"
                    class="mt-auto pt-1 flex flex-wrap items-center justify-between gap-2 text-[11px]"
                >
                    <span v-if="footerMeta" class="font-medium text-emerald-brand/90 break-words">
                        {{ footerMeta }}
                    </span>
                    <span
                        v-if="hasVideo && !isExternalVideo"
                        class="inline-flex items-center gap-1 font-semibold text-ink-muted"
                    >
                        <AppIcon name="play" :size="11" />
                        <span>Ada video</span>
                    </span>
                    <span
                        v-else-if="isExternalVideo"
                        class="inline-flex items-center gap-1 font-semibold text-emerald-brand"
                    >
                        <span>Tab baru</span>
                        <AppIcon name="external-link" :size="11" />
                    </span>
                </div>
            </div>

            <!-- Kotak ikon kanan khusus Hadis atau mode compact -->
            <span
                v-if="isHadith || compact"
                class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                :class="appearance.iconBoxClass"
                aria-hidden="true"
            >
                <AppIcon :name="appearance.icon" :size="18" />
            </span>
        </div>
    </component>
</template>
