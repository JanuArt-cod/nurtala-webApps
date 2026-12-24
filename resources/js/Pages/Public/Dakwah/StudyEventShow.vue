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
    formatStudySchedule,
    isSafeExternalHttpsUrl,
    isSafeMediaUrl,
    shareOrCopyText,
} from '@/Services/dakwah/formatters';
import {
    getDakwahBookmarks,
    makeDakwahBookmarkId,
    toggleDakwahBookmark,
} from '@/Services/indexeddb/dakwahStorage';

const props = defineProps({
    event: { type: Object, required: true },
    meta: { type: Object, required: true },
});

const imageFailed = ref(false);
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

const eventPath = computed(() => `/dakwah/kajian/${props.event.slug}`);

const formattedSchedule = computed(() => (
    formatStudySchedule(props.event.starts_at_iso, props.event.ends_at_iso, props.event.timezone)
));

const showCoverImage = computed(() => (
    Boolean(props.event.cover_image_url)
    && isSafeMediaUrl(props.event.cover_image_url)
    && !imageFailed.value
));

const safeRegistrationUrl = computed(() => (
    isSafeExternalHttpsUrl(props.event.registration_url) ? props.event.registration_url : ''
));

async function syncBookmarkState() {
    try {
        const all = await getDakwahBookmarks();
        const id = makeDakwahBookmarkId('study_event', props.event.slug);
        bookmarked.value = all.some((entry) => entry.id === id);
    } catch {
        bookmarked.value = false;
    }
}

watch(() => props.event.slug, () => {
    imageFailed.value = false;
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
            type: 'study_event',
            slug: props.event.slug,
            title: props.event.title,
            subtitle: props.event.speaker || formattedSchedule.value || 'Kajian',
            url: eventPath.value,
        });
        bookmarked.value = res.bookmarked;
        notify(res.bookmarked ? 'Kajian disimpan ke daftar tersimpan.' : 'Kajian dihapus dari daftar tersimpan.');
    } catch (err) {
        notify(err?.message || 'Gagal menyimpan bookmark di browser.', 'error');
    } finally {
        bookmarkBusy.value = false;
    }
}

async function handleShare() {
    const infoLines = [
        props.event.speaker ? `Pemateri: ${props.event.speaker}` : '',
        formattedSchedule.value ? `Jadwal: ${formattedSchedule.value}` : '',
        props.event.location_text ? `Lokasi: ${props.event.location_text}` : '',
    ].filter(Boolean);

    const result = await shareOrCopyText({
        title: props.event.title,
        text: infoLines.join('\n'),
        url: buildAbsoluteDakwahUrl(eventPath.value),
    });

    if (result.status === 'copied') {
        notify('Informasi kajian dan tautan disalin.');
    } else if (result.status === 'error') {
        notify('Gagal membagikan informasi kajian.', 'error');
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
            <div class="mx-auto max-w-[780px] space-y-2.5">
                <Link
                    :href="ROUTES.kebaikan"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-warm-white/90 hover:text-gold-brand"
                >
                    <AppIcon name="back" :size="16" />
                    <span>Berbagi Kebaikan</span>
                </Link>

                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                    <span class="px-2.5 py-0.5 rounded-full bg-gold-brand text-dark-brand">
                        Kajian
                    </span>
                    <span v-if="event.duration_minutes" class="text-warm-white/85 tabular-nums">
                        {{ event.duration_minutes }} mnt
                    </span>
                </div>

                <h1 class="text-xl sm:text-2xl font-bold leading-snug break-words">
                    {{ event.title }}
                </h1>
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

                <article class="bg-white rounded-[var(--radius-lg)] p-5 sm:p-7 border border-black/5 shadow-[var(--shadow-card)] space-y-5">
                    <div v-if="showCoverImage" class="overflow-hidden rounded-[var(--radius-md)] border border-black/5">
                        <img
                            :src="event.cover_image_url"
                            :alt="event.cover_image_alt || event.title"
                            class="w-full max-h-[420px] object-cover"
                            @error="imageFailed = true"
                        />
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs bg-warm-white rounded-[var(--radius-md)] p-4 border border-black/5">
                        <div v-if="event.speaker" class="flex items-start gap-2 min-w-0">
                            <AppIcon name="user" :size="16" class="text-emerald-brand shrink-0 mt-0.5" />
                            <div class="min-w-0">
                                <dt class="text-ink-muted">Pemateri</dt>
                                <dd class="font-semibold text-ink-primary break-words">{{ event.speaker }}</dd>
                            </div>
                        </div>
                        <div v-if="event.organizer" class="flex items-start gap-2 min-w-0">
                            <AppIcon name="info" :size="16" class="text-emerald-brand shrink-0 mt-0.5" />
                            <div class="min-w-0">
                                <dt class="text-ink-muted">Penyelenggara</dt>
                                <dd class="font-semibold text-ink-primary break-words">{{ event.organizer }}</dd>
                            </div>
                        </div>
                        <div v-if="formattedSchedule" class="flex items-start gap-2 min-w-0">
                            <AppIcon name="calendar" :size="16" class="text-emerald-brand shrink-0 mt-0.5" />
                            <div class="min-w-0">
                                <dt class="text-ink-muted">Jadwal</dt>
                                <dd class="font-semibold text-ink-primary tabular-nums break-words">{{ formattedSchedule }}</dd>
                            </div>
                        </div>
                        <div v-if="event.location_text" class="flex items-start gap-2 min-w-0">
                            <AppIcon name="map-pin" :size="16" class="text-emerald-brand shrink-0 mt-0.5" />
                            <div class="min-w-0">
                                <dt class="text-ink-muted">Lokasi</dt>
                                <dd class="font-semibold text-ink-primary break-words">{{ event.location_text }}</dd>
                            </div>
                        </div>
                    </dl>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            v-if="safeRegistrationUrl"
                            :href="safeRegistrationUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="interactive-card inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-full bg-dark-brand text-warm-white text-xs sm:text-sm font-semibold"
                        >
                            <span>Tautan Pendaftaran</span>
                            <AppIcon name="external-link" :size="15" />
                        </a>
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

                    <!-- description_html sudah disanitasi allowlist server-side via ContentGovernanceService -->
                    <div class="dakwah-rich-text" v-html="event.description_html" />

                    <div v-if="event.categories?.length" class="flex flex-wrap gap-1.5 pt-3 border-t border-black/8">
                        <Link
                            v-for="cat in event.categories"
                            :key="cat.slug"
                            :href="`${ROUTES.kebaikan}?tab=kajian&kategori=${encodeURIComponent(cat.slug)}`"
                            class="px-2.5 py-1 rounded-full bg-sage-soft text-emerald-brand text-[11px] font-semibold hover:bg-emerald-brand/15"
                        >
                            {{ cat.name }}
                        </Link>
                    </div>

                    <section v-if="event.sources?.length" class="border-t border-black/10 pt-4 space-y-2">
                        <h2 class="text-sm font-bold text-emerald-brand">Sumber &amp; Rujukan</h2>
                        <ul class="space-y-2 text-xs text-ink-muted">
                            <li v-for="(src, idx) in event.sources" :key="src.id ?? idx" class="break-words leading-relaxed">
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

                <section v-if="event.related?.length" class="space-y-3">
                    <h2 class="text-base font-bold text-ink-primary">Kajian Lainnya</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <DakwahContentCard
                            v-for="rel in event.related"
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
