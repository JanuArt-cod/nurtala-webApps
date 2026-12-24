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
    copyTextToClipboard,
    isSafeExternalHttpsUrl,
    shareOrCopyText,
} from '@/Services/dakwah/formatters';
import {
    getDakwahBookmarks,
    makeDakwahBookmarkId,
    toggleDakwahBookmark,
} from '@/Services/indexeddb/dakwahStorage';

const props = defineProps({
    hadith: { type: Object, required: true },
    meta: { type: Object, required: true },
});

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

const hadithPath = computed(() => `/kebaikan/hadis/${props.hadith.slug}`);

async function syncBookmarkState() {
    try {
        const all = await getDakwahBookmarks();
        const id = makeDakwahBookmarkId('hadith', props.hadith.slug);
        bookmarked.value = all.some((entry) => entry.id === id);
    } catch {
        bookmarked.value = false;
    }
}

watch(() => props.hadith.slug, syncBookmarkState);
onMounted(syncBookmarkState);
onBeforeUnmount(() => {
    if (toastTimer) clearTimeout(toastTimer);
});

async function handleToggleBookmark() {
    if (bookmarkBusy.value) return;
    bookmarkBusy.value = true;
    try {
        const res = await toggleDakwahBookmark({
            type: 'hadith',
            slug: props.hadith.slug,
            title: props.hadith.title || props.hadith.collection_name,
            subtitle: props.hadith.collection_name,
            url: hadithPath.value,
        });
        bookmarked.value = res.bookmarked;
        notify(res.bookmarked ? 'Hadis disimpan ke daftar tersimpan.' : 'Hadis dihapus dari daftar tersimpan.');
    } catch (err) {
        notify(err?.message || 'Gagal menyimpan bookmark di browser.', 'error');
    } finally {
        bookmarkBusy.value = false;
    }
}

async function handleCopyText() {
    const h = props.hadith;
    const parts = [
        h.arabic_text,
        h.translation ? `"${h.translation}"` : '',
        `Rujukan: ${h.collection_name}${h.reference_number ? `, No. ${h.reference_number}` : ''}`,
    ].filter(Boolean);

    const res = await copyTextToClipboard(parts.join('\n\n'));
    if (res.ok) {
        notify('Matan dan terjemahan hadis disalin.');
    } else {
        notify('Gagal menyalin teks hadis.', 'error');
    }
}

async function handleShare() {
    const h = props.hadith;
    const textParts = [
        h.arabic_text,
        h.translation ? `"${h.translation}"` : '',
        `(${h.collection_name}${h.reference_number ? `, No. ${h.reference_number}` : ''})`,
    ].filter(Boolean);

    const result = await shareOrCopyText({
        title: h.title || `Hadis — ${h.collection_name}`,
        text: textParts.join('\n'),
        url: buildAbsoluteDakwahUrl(hadithPath.value),
    });

    if (result.status === 'copied') {
        notify('Hadis dan tautan disalin.');
    } else if (result.status === 'error') {
        notify('Gagal membagikan hadis.', 'error');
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
                    :href="ROUTES.kebaikanHadiths"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-warm-white/90 hover:text-gold-brand"
                >
                    <AppIcon name="back" :size="16" />
                    <span>Daftar Hadis</span>
                </Link>

                <span class="inline-block px-2.5 py-0.5 rounded-full bg-gold-brand text-dark-brand text-[11px] font-bold">
                    Hadis
                </span>

                <h1 class="text-xl sm:text-2xl font-bold leading-snug break-words">
                    {{ hadith.title || hadith.collection_name }}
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

                <article class="bg-white rounded-[var(--radius-lg)] p-5 sm:p-7 border border-gold-brand/40 shadow-[var(--shadow-card)] space-y-5">
                    <!-- Matan Arab dirender verbatim sebagai text node RTL -->
                    <p
                        dir="rtl"
                        lang="ar"
                        class="arabic-text text-2xl sm:text-[1.95rem] leading-[2.2] text-ink-primary break-words"
                    >
                        {{ hadith.arabic_text }}
                    </p>

                    <p v-if="hadith.transliteration" class="text-xs sm:text-sm italic text-ink-muted leading-relaxed break-words">
                        {{ hadith.transliteration }}
                    </p>

                    <p v-if="hadith.translation" class="text-sm sm:text-base text-ink-primary leading-relaxed break-words">
                        “{{ hadith.translation }}”
                    </p>

                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <DakwahBookmarkButton
                            variant="pill"
                            :bookmarked="bookmarked"
                            :busy="bookmarkBusy"
                            @toggle="handleToggleBookmark"
                        />
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold bg-white border border-black/10 text-ink-primary hover:border-emerald-brand/40 hover:text-emerald-brand cursor-pointer"
                            @click="handleCopyText"
                        >
                            <AppIcon name="copy" :size="15" />
                            <span>Salin Teks</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold bg-white border border-black/10 text-ink-primary hover:border-emerald-brand/40 hover:text-emerald-brand cursor-pointer"
                            @click="handleShare"
                        >
                            <AppIcon name="share" :size="15" />
                            <span>Bagikan</span>
                        </button>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 border-t border-black/10 pt-4 text-xs">
                        <div>
                            <dt class="text-ink-muted">Kitab / Koleksi</dt>
                            <dd class="font-semibold text-ink-primary break-words">{{ hadith.collection_name }}</dd>
                        </div>
                        <div v-if="hadith.narrator">
                            <dt class="text-ink-muted">Perawi</dt>
                            <dd class="font-semibold text-ink-primary break-words">{{ hadith.narrator }}</dd>
                        </div>
                        <div v-if="hadith.reference_number">
                            <dt class="text-ink-muted">Nomor / Lokasi</dt>
                            <dd class="font-semibold text-ink-primary break-words">{{ hadith.reference_number }}</dd>
                        </div>
                        <div v-if="hadith.grading">
                            <dt class="text-ink-muted">Derajat (menurut sumber)</dt>
                            <dd class="font-semibold text-ink-primary break-words">{{ hadith.grading }}</dd>
                        </div>
                    </dl>

                    <div v-if="hadith.categories?.length" class="flex flex-wrap gap-1.5">
                        <Link
                            v-for="cat in hadith.categories"
                            :key="cat.slug"
                            :href="`${ROUTES.kebaikanHadiths}?tab=hadis&kategori=${encodeURIComponent(cat.slug)}`"
                            class="px-2.5 py-1 rounded-full bg-sage-soft text-emerald-brand text-[11px] font-semibold hover:bg-emerald-brand/15"
                        >
                            {{ cat.name }}
                        </Link>
                    </div>

                    <section v-if="hadith.sources?.length" class="border-t border-black/10 pt-4 space-y-2">
                        <h2 class="text-sm font-bold text-emerald-brand">Sumber &amp; Rujukan</h2>
                        <ul class="space-y-2 text-xs text-ink-muted">
                            <li v-for="(src, idx) in hadith.sources" :key="src.id ?? idx" class="break-words leading-relaxed">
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

                <section v-if="hadith.related?.length" class="space-y-3">
                    <h2 class="text-base font-bold text-ink-primary">Hadis Lainnya</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <DakwahContentCard
                            v-for="rel in hadith.related"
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
