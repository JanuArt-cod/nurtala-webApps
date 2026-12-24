<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import DakwahBookmarkButton from '@/Components/Dakwah/DakwahBookmarkButton.vue';
import DakwahContentCard from '@/Components/Dakwah/DakwahContentCard.vue';
import { ROUTES } from '@/Config/routes';
import {
    buildAbsoluteDakwahUrl,
    extractYouTubeVideoId,
    formatLocalIsoDate,
    getYouTubeThumbnailUrl,
    isSafeExternalHttpsUrl,
    isSafeRasterMediaUrl,
    isValidYouTubeId,
    shareOrCopyText,
    toSafeYouTubeUrl,
} from '@/Services/dakwah/formatters';
import {
    getDakwahBookmarks,
    makeDakwahBookmarkId,
    toggleDakwahBookmark,
} from '@/Services/indexeddb/dakwahStorage';

const props = defineProps({
    article: { type: Object, required: true },
    meta: { type: Object, required: true },
});

const imageFailed = ref(false);
const ytThumbFailed = ref(false);
const bookmarked = ref(false);
const bookmarkBusy = ref(false);
const toastMessage = ref('');
const toastTone = ref('success');
let toastTimer = null;

function notify(message, tone = 'success') {
    toastMessage.value = message;
    toastTone.value = tone;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastMessage.value = '';
    }, 3200);
}

const showCoverImage = computed(() => (
    isSafeRasterMediaUrl(props.article.featured_image_url) && !imageFailed.value
));

const safeYouTubeUrl = computed(() => toSafeYouTubeUrl(props.article.youtube_url));
const resolvedVideoId = computed(() => {
    if (isValidYouTubeId(props.article.youtube_video_id)) {
        return props.article.youtube_video_id.trim();
    }
    return extractYouTubeVideoId(props.article.youtube_url);
});
const showYouTubeCard = computed(() => Boolean(props.article.has_youtube && safeYouTubeUrl.value));
const youTubeThumbUrl = computed(() => (
    ytThumbFailed.value ? null : getYouTubeThumbnailUrl(resolvedVideoId.value)
));

const hasBodyHtml = computed(() => (
    typeof props.article.body_html === 'string' && props.article.body_html.trim() !== ''
));

const publishedDate = computed(() => formatLocalIsoDate(props.article.published_at_iso));
const articlePath = computed(() => `/kebaikan/artikel/${props.article.slug}`);
const backHref = computed(() => (
    props.article.is_video_only ? ROUTES.kebaikanVideos : ROUTES.kebaikanArticles
));
const backLabel = computed(() => (
    props.article.is_video_only ? 'Video Pilihan' : 'Daftar Artikel'
));

async function syncBookmarkState() {
    try {
        const all = await getDakwahBookmarks();
        const id = makeDakwahBookmarkId('article', props.article.slug);
        bookmarked.value = all.some((entry) => entry.id === id);
    } catch {
        bookmarked.value = false;
    }
}

watch(() => props.article.slug, () => {
    imageFailed.value = false;
    ytThumbFailed.value = false;
    syncBookmarkState();
});

onMounted(syncBookmarkState);
onBeforeUnmount(() => {
    if (toastTimer) clearTimeout(toastTimer);
});

async function handleToggleBookmark() {
    if (bookmarkBusy.value) return;
    bookmarkBusy.value = true;
    try {
        const res = await toggleDakwahBookmark({
            type: 'article',
            slug: props.article.slug,
            title: props.article.title,
            subtitle: props.article.is_video_only ? 'Video' : (props.article.kind_label || 'Artikel'),
            url: articlePath.value,
        });
        bookmarked.value = res.bookmarked;
        notify(res.bookmarked ? 'Artikel disimpan ke daftar tersimpan.' : 'Artikel dihapus dari daftar tersimpan.');
    } catch (err) {
        notify(err?.message || 'Gagal menyimpan bookmark di browser.', 'error');
    } finally {
        bookmarkBusy.value = false;
    }
}

async function handleShare() {
    const result = await shareOrCopyText({
        title: props.article.title,
        text: props.article.excerpt || '',
        url: buildAbsoluteDakwahUrl(articlePath.value),
    });
    if (result.status === 'copied') {
        notify('Judul dan tautan artikel disalin.');
    } else if (result.status === 'error') {
        notify('Gagal membagikan artikel.', 'error');
    }
}
</script>

<template>
    <Head>
        <title>{{ meta.title }}</title>
        <meta name="description" :content="meta.description" />
        <meta name="robots" :content="meta.robots" />
        <link rel="canonical" :href="meta.canonical" />
    </Head>

    <PublicLayout>
        <section class="bg-gradient-to-br from-emerald-brand to-teal-brand text-warm-white pt-5 pb-11 px-4 lg:px-6">
            <div class="mx-auto max-w-[780px] space-y-3">
                <Link
                    :href="backHref"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-warm-white/90 hover:text-gold-brand"
                >
                    <AppIcon name="back" :size="16" />
                    <span>{{ backLabel }}</span>
                </Link>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-semibold">
                    <span class="px-2.5 py-0.5 rounded-full bg-gold-brand text-dark-brand">
                        {{ article.kind_label || 'Artikel' }}
                    </span>
                    <span v-if="!article.is_video_only && article.reading_minutes" class="text-warm-white/85 tabular-nums">
                        {{ article.reading_minutes }} mnt baca
                    </span>
                    <span v-if="publishedDate" class="text-warm-white/80">
                        {{ publishedDate }}
                    </span>
                </div>

                <h1 class="text-xl sm:text-2xl lg:text-[1.7rem] font-bold leading-snug break-words">
                    {{ article.title }}
                </h1>

                <p v-if="article.author_name" class="inline-flex items-center gap-1.5 text-xs text-warm-white/85">
                    <AppIcon name="user" :size="14" />
                    <span>{{ article.author_name }}</span>
                </p>
            </div>
        </section>

        <div class="curved-sheet -mt-6 px-4 lg:px-6 pt-5 pb-12">
            <div class="mx-auto max-w-[780px] space-y-6">
                <div
                    v-if="toastMessage"
                    role="status"
                    aria-live="polite"
                    class="rounded-[var(--radius-md)] px-4 py-2.5 text-xs font-medium border"
                    :class="toastTone === 'error'
                        ? 'bg-[#FDECEC] text-[#9B1C1C] border-[#F5C2C2]'
                        : 'bg-[#E1F5EE] text-emerald-brand border-emerald-brand/20'"
                >
                    {{ toastMessage }}
                </div>

                <article class="bg-white rounded-[var(--radius-lg)] p-5 sm:p-7 border border-black/5 shadow-[var(--shadow-card)] space-y-5 min-w-0 max-w-full">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-black/8">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            <Link
                                v-for="cat in article.categories"
                                :key="cat.slug"
                                :href="`${ROUTES.kebaikanArticles}?kategori=${encodeURIComponent(cat.slug)}`"
                                class="px-2.5 py-1 rounded-full bg-sage-soft text-emerald-brand text-[11px] font-semibold hover:bg-emerald-brand/15"
                            >
                                {{ cat.name }}
                            </Link>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <DakwahBookmarkButton
                                variant="pill"
                                :bookmarked="bookmarked"
                                :busy="bookmarkBusy"
                                @toggle="handleToggleBookmark"
                            />
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold bg-white border border-black/10 text-ink-primary hover:border-emerald-brand/40 hover:text-emerald-brand cursor-pointer"
                                @click="handleShare"
                            >
                                <AppIcon name="share" :size="15" />
                                <span>Bagikan</span>
                            </button>
                        </div>
                    </div>

                    <!-- Gambar sampul opsional -->
                    <div v-if="showCoverImage" class="overflow-hidden rounded-[var(--radius-md)] border border-black/5 aspect-[16/9] max-h-[440px] w-full">
                        <img
                            :src="article.featured_image_url"
                            :alt="article.featured_image_alt || article.title"
                            class="w-full h-full object-cover"
                            @error="imageFailed = true"
                        />
                    </div>

                    <p v-if="article.excerpt" class="text-sm sm:text-[15px] font-medium text-ink-muted leading-relaxed break-words">
                        {{ article.excerpt }}
                    </p>

                    <!-- Video YouTube opsional (kartu thumbnail + buka tab baru, tanpa iframe) -->
                    <a
                        v-if="showYouTubeCard"
                        :href="safeYouTubeUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="group block overflow-hidden rounded-[var(--radius-md)] border border-black/10 bg-dark-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand"
                    >
                        <div class="relative aspect-[16/9] max-h-[380px] w-full overflow-hidden">
                            <img
                                v-if="youTubeThumbUrl"
                                :src="youTubeThumbUrl"
                                :alt="`Thumbnail video: ${article.title}`"
                                loading="lazy"
                                decoding="async"
                                class="w-full h-full object-cover transition-transform duration-300 ease-out group-hover:scale-[1.02] motion-reduce:transition-none"
                                @error="ytThumbFailed = true"
                            />
                            <div
                                v-else
                                aria-hidden="true"
                                class="w-full h-full bg-[radial-gradient(circle_at_85%_18%,rgba(214,173,85,0.22),transparent_48%),linear-gradient(135deg,#142e2a_0%,#075b48_65%,#087e78_100%)]"
                            />

                            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-dark-brand/85 via-dark-brand/25 to-transparent" />

                            <div class="absolute inset-0 flex items-center justify-center">
                                <span class="w-14 h-14 rounded-full bg-gold-brand text-dark-brand flex items-center justify-center shadow-lg transition-transform group-hover:scale-105">
                                    <AppIcon name="play" :size="24" />
                                </span>
                            </div>

                            <div class="absolute bottom-3 inset-x-3 sm:inset-x-4 flex flex-wrap items-center justify-between gap-2 text-warm-white">
                                <span class="text-xs font-semibold">
                                    {{ article.is_video_only ? 'Video Pilihan' : 'Video Pendamping' }}
                                </span>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-dark-brand/80 border border-white/20 text-[11px] font-semibold">
                                    <span>Tonton di YouTube</span>
                                    <AppIcon name="external-link" :size="12" />
                                </span>
                            </div>
                        </div>
                    </a>

                    <!-- body_html sudah disanitasi allowlist server-side via ContentGovernanceService -->
                    <div v-if="hasBodyHtml" class="dakwah-rich-text break-words" v-html="article.body_html" />

                    <div v-if="article.tags?.length" class="flex flex-wrap items-center gap-1.5 pt-3 border-t border-black/8">
                        <Link
                            v-for="tag in article.tags"
                            :key="tag.slug"
                            :href="`${ROUTES.kebaikanArticles}?tag=${encodeURIComponent(tag.slug)}`"
                            class="px-2.5 py-1 rounded-full bg-warm-white border border-black/8 text-[11px] font-medium text-ink-muted hover:text-emerald-brand"
                        >
                            #{{ tag.name }}
                        </Link>
                    </div>

                    <section v-if="article.sources?.length" class="border-t border-black/10 pt-4 space-y-2">
                        <h2 class="text-sm font-bold text-emerald-brand">Sumber &amp; Rujukan</h2>
                        <ul class="space-y-2 text-xs text-ink-muted">
                            <li v-for="(src, idx) in article.sources" :key="src.id ?? idx" class="break-words leading-relaxed">
                                <a
                                    v-if="isSafeExternalHttpsUrl(src.url)"
                                    :href="src.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 font-semibold text-emerald-brand underline underline-offset-2"
                                >
                                    <span>{{ src.title }}</span>
                                    <AppIcon name="external-link" :size="13" />
                                </a>
                                <span v-else class="font-semibold text-ink-primary">{{ src.title }}</span>
                                <span v-if="src.author"> · {{ src.author }}</span>
                                <span v-if="src.publisher"> — {{ src.publisher }}</span>
                                <span v-if="src.identifier"> ({{ src.identifier }})</span>
                            </li>
                        </ul>
                    </section>
                </article>

                <section v-if="article.related?.length" class="space-y-3">
                    <h2 class="text-base font-bold text-ink-primary">Bacaan Terkait</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <DakwahContentCard
                            v-for="rel in article.related"
                            :key="rel.id"
                            :item="rel"
                            compact
                        />
                    </div>
                </section>
            </div>
        </div>
    </PublicLayout>
</template>
