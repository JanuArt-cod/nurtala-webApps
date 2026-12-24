<script setup>
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/Components/Common/AppIcon.vue';

defineProps({
    sections: { type: Array, default: () => [] },
});

function isSafeMediaUrl(value) {
    if (typeof value !== 'string') return false;
    const trimmed = value.trim();
    if (trimmed === '') return false;
    if (trimmed.startsWith('/') && !trimmed.startsWith('//')) return true;
    return trimmed.startsWith('https://');
}

function badgeClass(type) {
    if (type === 'hadith') return 'bg-[#FDF3DC] text-[#7A5812]';
    if (type === 'video') return 'bg-[#FDECEC] text-[#9B1C1C]';
    if (type === 'custom') return 'bg-[#E6F4F3] text-teal-brand';
    return 'bg-[#E1F5EE] text-emerald-brand';
}

function cardComponent(item) {
    if (!item?.url) return 'div';
    return item.is_external ? 'a' : Link;
}

function cardAttrs(item) {
    if (!item?.url) return {};
    if (item.is_external) {
        return {
            href: item.url,
            target: '_blank',
            rel: 'noopener noreferrer',
        };
    }
    return { href: item.url };
}
</script>

<template>
    <div v-if="sections.length > 0" class="space-y-6 lg:space-y-8">
        <section
            v-for="(section, sIdx) in sections"
            :key="section.id"
            class="nr-reveal"
            :class="`nr-reveal-${Math.min(4, sIdx + 1)}`"
        >
            <!-- Header bagian -->
            <div class="flex items-end justify-between gap-3 mb-3.5">
                <div class="flex items-start gap-2.5 min-w-0">
                    <span class="w-9 h-9 rounded-2xl bg-[#E1F5EE] text-emerald-brand flex items-center justify-center shrink-0 mt-0.5 border border-emerald-brand/10">
                        <AppIcon :name="section.icon || 'sparkles'" :size="18" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-bold text-ink-primary leading-snug truncate">
                            {{ section.title }}
                        </h2>
                        <p v-if="section.subtitle" class="text-xs sm:text-sm text-ink-muted leading-relaxed line-clamp-2">
                            {{ section.subtitle }}
                        </p>
                    </div>
                </div>

                <template v-if="section.cta_url && section.cta_label">
                    <a
                        v-if="section.cta_is_external"
                        :href="section.cta_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-brand hover:text-teal-brand transition-colors shrink-0 pb-0.5"
                    >
                        {{ section.cta_label }}
                        <AppIcon name="external-link" :size="13" />
                    </a>
                    <Link
                        v-else
                        :href="section.cta_url"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-brand hover:text-teal-brand transition-colors shrink-0 pb-0.5"
                    >
                        {{ section.cta_label }}
                        <AppIcon name="chevron-right" :size="14" />
                    </Link>
                </template>
            </div>

            <!-- Kosong -->
            <div
                v-if="!section.items || section.items.length === 0"
                class="rounded-2xl bg-white border border-dashed border-emerald-brand/20 px-4 py-6 text-center text-xs sm:text-sm text-ink-muted"
            >
                Belum ada konten yang ditampilkan pada bagian ini.
            </div>

            <!-- Layout 1: LIST -->
            <div
                v-else-if="section.layout === 'list'"
                class="rounded-2xl bg-white border border-black/5 shadow-[0_6px_22px_rgba(20,46,42,0.04)] divide-y divide-black/5 overflow-hidden"
            >
                <component
                    :is="cardComponent(item)"
                    v-for="item in section.items"
                    :key="item.key"
                    v-bind="cardAttrs(item)"
                    class="flex items-center gap-3.5 p-3.5 sm:p-4 hover:bg-[#F5F9F7] transition-colors"
                >
                    <div
                        v-if="isSafeMediaUrl(item.cover_image_url)"
                        class="relative w-16 h-16 sm:w-20 sm:h-20 rounded-xl overflow-hidden bg-sage-soft shrink-0"
                    >
                        <img
                            :src="item.cover_image_url"
                            :alt="item.cover_image_alt || item.title"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        />
                        <span
                            v-if="item.has_youtube"
                            class="absolute inset-0 bg-black/25 flex items-center justify-center text-white"
                        >
                            <AppIcon name="play" :size="18" />
                        </span>
                    </div>
                    <div
                        v-else-if="item.has_youtube"
                        class="w-16 h-16 sm:w-20 sm:h-20 rounded-xl bg-gradient-to-br from-[#075B48] to-[#087E78] text-white flex items-center justify-center shrink-0"
                    >
                        <AppIcon name="play" :size="20" />
                    </div>
                    <div
                        v-else
                        class="w-12 h-12 rounded-xl bg-[#F2F6F4] text-emerald-brand flex items-center justify-center shrink-0"
                    >
                        <AppIcon :name="item.type === 'hadith' ? 'scroll' : 'file-text'" :size="20" />
                    </div>

                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full" :class="badgeClass(item.type)">
                                {{ item.type_label }}
                            </span>
                            <span v-if="item.duration_label || item.published_at_label" class="text-[11px] text-ink-muted">
                                {{ item.duration_label || item.published_at_label }}
                            </span>
                        </div>
                        <h3 class="text-sm font-bold text-ink-primary line-clamp-2 leading-snug">
                            {{ item.title }}
                        </h3>
                        <p v-if="item.summary" class="text-xs text-ink-muted line-clamp-1">
                            {{ item.summary }}
                        </p>
                    </div>

                    <AppIcon
                        v-if="item.url"
                        :name="item.is_external ? 'external-link' : 'chevron-right'"
                        :size="16"
                        class="text-ink-muted shrink-0"
                    />
                </component>
            </div>

            <!-- Layout 2: HIGHLIGHT -->
            <div
                v-else-if="section.layout === 'highlight'"
                class="grid grid-cols-1 lg:grid-cols-12 gap-3.5"
            >
                <!-- Kartu Utama -->
                <component
                    :is="cardComponent(section.items[0])"
                    v-bind="cardAttrs(section.items[0])"
                    class="nr-card-lift rounded-3xl bg-white border border-black/5 shadow-[0_8px_26px_rgba(20,46,42,0.06)] overflow-hidden flex flex-col"
                    :class="section.items.length > 1 ? 'lg:col-span-7' : 'lg:col-span-12'"
                >
                    <div
                        v-if="isSafeMediaUrl(section.items[0].cover_image_url)"
                        class="relative aspect-[16/9] w-full overflow-hidden bg-sage-soft"
                    >
                        <img
                            :src="section.items[0].cover_image_url"
                            :alt="section.items[0].cover_image_alt || section.items[0].title"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        />
                        <span
                            v-if="section.items[0].has_youtube"
                            class="absolute bottom-3 right-3 inline-flex items-center gap-1 rounded-full bg-black/70 text-white text-xs font-semibold px-3 py-1"
                        >
                            <AppIcon name="play" :size="13" /> Video
                        </span>
                    </div>
                    <div
                        v-else-if="section.items[0].has_youtube"
                        class="relative aspect-[16/9] w-full bg-gradient-to-br from-[#075B48] to-[#087E78] flex flex-col items-center justify-center text-white gap-2"
                    >
                        <span class="w-12 h-12 rounded-full bg-white/20 flex items-center justify-center">
                            <AppIcon name="play" :size="24" />
                        </span>
                        <span class="text-xs font-medium text-warm-white/90">Tonton Video Kajian</span>
                    </div>

                    <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-3">
                        <div class="space-y-2">
                            <span class="inline-block text-[11px] font-bold px-2.5 py-0.5 rounded-full" :class="badgeClass(section.items[0].type)">
                                {{ section.items[0].type_label }}
                            </span>
                            <h3 class="text-base sm:text-lg font-bold text-ink-primary leading-snug">
                                {{ section.items[0].title }}
                            </h3>
                            <p v-if="section.items[0].summary" class="text-xs sm:text-sm text-ink-muted leading-relaxed line-clamp-3">
                                {{ section.items[0].summary }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-xs text-ink-muted pt-1 border-t border-black/5">
                            <span>{{ section.items[0].published_at_label || section.items[0].duration_label || 'Pilihan NURTALA' }}</span>
                            <span v-if="section.items[0].url" class="inline-flex items-center gap-1 font-semibold text-emerald-brand">
                                {{ section.items[0].cta_label || (section.items[0].is_video_only ? 'Tonton' : 'Baca') }}
                                <AppIcon :name="section.items[0].is_external ? 'external-link' : 'chevron-right'" :size="13" />
                            </span>
                        </div>
                    </div>
                </component>

                <!-- Kartu Samping -->
                <div
                    v-if="section.items.length > 1"
                    class="lg:col-span-5 flex flex-col gap-3"
                >
                    <component
                        :is="cardComponent(item)"
                        v-for="item in section.items.slice(1)"
                        :key="item.key"
                        v-bind="cardAttrs(item)"
                        class="nr-card-lift rounded-2xl bg-white border border-black/5 shadow-[0_6px_18px_rgba(20,46,42,0.04)] p-3.5 flex items-start gap-3 flex-1"
                    >
                        <div
                            v-if="isSafeMediaUrl(item.cover_image_url)"
                            class="w-16 h-16 rounded-xl overflow-hidden bg-sage-soft shrink-0"
                        >
                            <img
                                :src="item.cover_image_url"
                                :alt="item.cover_image_alt || item.title"
                                loading="lazy"
                                class="w-full h-full object-cover"
                            />
                        </div>
                        <div
                            v-else-if="item.has_youtube"
                            class="w-14 h-14 rounded-xl bg-gradient-to-br from-[#075B48] to-[#087E78] text-white flex items-center justify-center shrink-0"
                        >
                            <AppIcon name="play" :size="18" />
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full" :class="badgeClass(item.type)">
                                {{ item.type_label }}
                            </span>
                            <h3 class="text-sm font-bold text-ink-primary line-clamp-2 leading-snug">
                                {{ item.title }}
                            </h3>
                            <p v-if="item.summary" class="text-xs text-ink-muted line-clamp-2">
                                {{ item.summary }}
                            </p>
                        </div>
                    </component>
                </div>
            </div>

            <!-- Layout 3 & 4: CARDS GRID atau SLIDER MOBILE -->
            <div
                v-else
                :class="section.layout === 'slider'
                    ? 'flex overflow-x-auto snap-x snap-mandatory gap-3 pb-2 -mx-1 px-1 lg:grid lg:grid-cols-3 lg:overflow-visible lg:pb-0 lg:mx-0 lg:px-0'
                    : 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5'"
            >
                <component
                    :is="cardComponent(item)"
                    v-for="item in section.items"
                    :key="item.key"
                    v-bind="cardAttrs(item)"
                    class="nr-card-lift rounded-2xl bg-white border border-black/5 shadow-[0_6px_22px_rgba(20,46,42,0.05)] overflow-hidden flex flex-col"
                    :class="section.layout === 'slider' ? 'snap-start shrink-0 w-[82vw] max-w-[300px] lg:w-auto lg:max-w-none' : ''"
                >
                    <div
                        v-if="isSafeMediaUrl(item.cover_image_url)"
                        class="relative aspect-[16/9] w-full overflow-hidden bg-sage-soft"
                    >
                        <img
                            :src="item.cover_image_url"
                            :alt="item.cover_image_alt || item.title"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        />
                        <span
                            v-if="item.has_youtube"
                            class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 rounded-full bg-black/70 text-white text-[11px] font-semibold px-2.5 py-0.5"
                        >
                            <AppIcon name="play" :size="12" /> Video
                        </span>
                    </div>
                    <div
                        v-else-if="item.has_youtube"
                        class="relative aspect-[16/9] w-full bg-gradient-to-br from-[#075B48] to-[#087E78] flex flex-col items-center justify-center text-white gap-1.5"
                    >
                        <span class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center">
                            <AppIcon name="play" :size="20" />
                        </span>
                        <span class="text-[11px] font-medium text-warm-white/90">Video Kajian</span>
                    </div>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-2.5">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full" :class="badgeClass(item.type)">
                                    {{ item.type_label }}
                                </span>
                                <span v-if="item.duration_label" class="text-[11px] text-ink-muted truncate">
                                    {{ item.duration_label }}
                                </span>
                            </div>
                            <h3 class="text-sm font-bold text-ink-primary line-clamp-2 leading-snug">
                                {{ item.title }}
                            </h3>
                            <p v-if="item.summary" class="text-xs text-ink-muted line-clamp-2 leading-relaxed">
                                {{ item.summary }}
                            </p>
                        </div>

                        <div
                            v-if="item.published_at_label || item.cta_label || item.url"
                            class="flex items-center justify-between gap-2 text-[11px] text-ink-muted pt-2 border-t border-black/5"
                        >
                            <span class="truncate">{{ item.published_at_label || '' }}</span>
                            <span v-if="item.url" class="inline-flex items-center gap-0.5 font-semibold text-emerald-brand shrink-0">
                                {{ item.cta_label || (item.is_video_only ? 'Tonton' : 'Buka') }}
                                <AppIcon :name="item.is_external ? 'external-link' : 'chevron-right'" :size="12" />
                            </span>
                        </div>
                    </div>
                </component>
            </div>
        </section>
    </div>
</template>
