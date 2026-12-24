<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import ConfirmDeleteModal from '@/Components/Admin/ConfirmDeleteModal.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    articles: { type: Object, required: true },
    filters: { type: Object, default: () => ({ status: '', kind: '', q: '' }) },
});

const statusFilter = ref(props.filters?.status || '');
const kindFilter = ref(props.filters?.kind || '');
const search = ref(props.filters?.q || '');
const pendingDelete = ref(null);
const deleting = ref(false);
const togglingId = ref(null);

const kindLabel = (kind) => ({ artikel: 'Artikel', edukasi: 'Edukasi', sirah: 'Sirah' }[kind] || kind);

const applyFilter = () => {
    const query = {};
    if (statusFilter.value) query.status = statusFilter.value;
    if (kindFilter.value) query.kind = kindFilter.value;
    if (search.value.trim()) query.q = search.value.trim();

    router.get(ROUTES.adminKebaikanArticles, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilter = () => {
    statusFilter.value = '';
    kindFilter.value = '';
    search.value = '';
    applyFilter();
};

const toggleStatus = (article) => {
    togglingId.value = article.id;
    router.patch(`${ROUTES.adminKebaikanArticles}/${article.id}/toggle-status`, {}, {
        preserveScroll: true,
        onFinish: () => {
            togglingId.value = null;
        },
    });
};

const confirmDelete = () => {
    if (!pendingDelete.value) return;
    deleting.value = true;
    router.delete(`${ROUTES.adminKebaikanArticles}/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            pendingDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="Artikel &amp; Video — Admin NURTALA" />

    <AdminLayout>
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">Artikel &amp; Video</h1>
                    <p class="text-sm text-ink-muted mt-0.5">
                        Kelola artikel teks, video YouTube saja, maupun artikel yang disertai video YouTube.
                    </p>
                </div>
                <Link
                    :href="ROUTES.adminKebaikanArticlesCreate"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-brand hover:bg-emerald-brand/90 text-warm-white px-4 py-2.5 text-sm font-semibold shrink-0 transition-colors"
                >
                    <AppIcon name="plus" :size="17" />
                    <span>Tambah Konten</span>
                </Link>
            </div>

            <!-- Filter bar -->
            <form
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3"
                @submit.prevent="applyFilter"
            >
                <div class="relative lg:col-span-2">
                    <label for="article-q" class="sr-only">Cari judul konten</label>
                    <AppIcon name="search" :size="16" class="text-ink-muted absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        id="article-q"
                        v-model="search"
                        type="search"
                        placeholder="Cari judul konten..."
                        class="w-full rounded-xl border border-black/15 pl-9 pr-3 py-2 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                </div>

                <div>
                    <label for="article-kind" class="sr-only">Filter jenis</label>
                    <select
                        id="article-kind"
                        v-model="kindFilter"
                        class="w-full rounded-xl border border-black/15 bg-white px-3 py-2 text-sm focus:border-emerald-brand focus:outline-none"
                        @change="applyFilter"
                    >
                        <option value="">Semua Jenis</option>
                        <option value="artikel">Artikel</option>
                        <option value="edukasi">Edukasi</option>
                        <option value="sirah">Sirah</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <label for="article-status" class="sr-only">Filter status</label>
                    <select
                        id="article-status"
                        v-model="statusFilter"
                        class="flex-1 min-w-0 rounded-xl border border-black/15 bg-white px-3 py-2 text-sm focus:border-emerald-brand focus:outline-none"
                        @change="applyFilter"
                    >
                        <option value="">Semua Status</option>
                        <option value="published">Tayang</option>
                        <option value="draft">Draf</option>
                        <option value="archived">Arsip</option>
                    </select>
                    <button
                        type="submit"
                        class="px-3.5 py-2 rounded-xl bg-[#E7EFE9] text-emerald-brand text-xs font-semibold hover:bg-[#d8e6dc] shrink-0 cursor-pointer"
                    >
                        Cari
                    </button>
                </div>
            </form>

            <!-- Empty state -->
            <div
                v-if="articles.data.length === 0"
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-8 text-center space-y-2"
            >
                <p class="text-sm font-semibold text-ink-primary">Tidak ada konten ditemukan.</p>
                <button
                    v-if="statusFilter || kindFilter || search"
                    type="button"
                    class="text-xs font-semibold text-emerald-brand hover:underline cursor-pointer"
                    @click="resetFilter"
                >
                    Atur ulang filter
                </button>
            </div>

            <!-- Mobile card list -->
            <div v-else class="grid grid-cols-1 gap-3 lg:hidden">
                <article
                    v-for="item in articles.data"
                    :key="`m-${item.id}`"
                    class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-4 space-y-3"
                >
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <StatusBadge :status="item.status" />
                            <span class="px-2 py-0.5 rounded-full bg-[#E7EFE9] text-emerald-brand text-[11px] font-semibold">
                                {{ kindLabel(item.content_kind) }}
                            </span>
                            <span
                                v-if="item.has_youtube"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#FDF3DC] text-[#7A5812] text-[11px] font-semibold"
                            >
                                <AppIcon name="play" :size="11" />
                                {{ item.is_video_only ? 'Video Saja' : '+ Video' }}
                            </span>
                            <span v-if="item.is_featured" class="text-[11px] font-semibold text-[#7A5812]">★ Pilihan</span>
                        </div>
                        <h2 class="text-sm font-bold text-ink-primary break-words">{{ item.title }}</h2>
                        <p class="text-xs text-ink-muted break-words">
                            {{ item.categories?.length ? item.categories.join(', ') : 'Tanpa kategori' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-2 border-t border-black/5">
                        <Link
                            :href="`${ROUTES.adminKebaikanArticles}/${item.id}/edit`"
                            class="px-3 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-ink-primary hover:bg-black/5"
                        >
                            Ubah
                        </Link>
                        <button
                            type="button"
                            :disabled="togglingId === item.id"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-emerald-brand hover:bg-[#E1F5EE] disabled:opacity-60 cursor-pointer"
                            @click="toggleStatus(item)"
                        >
                            <AppIcon :name="item.status === 'published' ? 'eye-off' : 'eye'" :size="14" />
                            <span>{{ item.status === 'published' ? 'Sembunyikan' : 'Terbitkan' }}</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-[#F2CACA] text-xs font-semibold text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                            @click="pendingDelete = item"
                        >
                            <AppIcon name="trash" :size="14" />
                            <span>Hapus</span>
                        </button>
                    </div>
                </article>
            </div>

            <!-- Desktop table -->
            <div
                v-if="articles.data.length > 0"
                class="hidden lg:block bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#F2F5F2] text-xs font-semibold text-ink-muted border-b border-black/5">
                                <th class="py-3 px-4">Judul</th>
                                <th class="py-3 px-4">Jenis / Format</th>
                                <th class="py-3 px-4">Kategori</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5 text-sm">
                            <tr v-for="item in articles.data" :key="item.id" class="hover:bg-black/[0.015]">
                                <td class="py-3 px-4 max-w-[340px]">
                                    <p class="font-semibold text-ink-primary truncate">
                                        <span v-if="item.is_featured" class="text-[#B88921] mr-1" title="Konten Pilihan">★</span>
                                        {{ item.title }}
                                    </p>
                                    <p class="text-xs text-ink-muted font-mono truncate">{{ item.slug }}</p>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full bg-[#E7EFE9] text-emerald-brand text-[11px] font-semibold">
                                            {{ kindLabel(item.content_kind) }}
                                        </span>
                                        <span
                                            v-if="item.has_youtube"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#FDF3DC] text-[#7A5812] text-[11px] font-semibold"
                                        >
                                            <AppIcon name="play" :size="11" />
                                            {{ item.is_video_only ? 'Video Saja' : '+ Video' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-xs text-ink-muted">
                                    {{ item.categories?.length ? item.categories.join(', ') : '—' }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <StatusBadge :status="item.status" />
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <Link
                                            :href="`${ROUTES.adminKebaikanArticles}/${item.id}/edit`"
                                            class="px-2.5 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-ink-primary hover:bg-black/5"
                                        >
                                            Ubah
                                        </Link>
                                        <button
                                            type="button"
                                            :disabled="togglingId === item.id"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-emerald-brand hover:bg-[#E1F5EE] disabled:opacity-60 cursor-pointer"
                                            @click="toggleStatus(item)"
                                        >
                                            <AppIcon :name="item.status === 'published' ? 'eye-off' : 'eye'" :size="14" />
                                            <span>{{ item.status === 'published' ? 'Sembunyikan' : 'Terbitkan' }}</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="p-1.5 rounded-lg border border-[#F2CACA] text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                                            :aria-label="`Hapus konten ${item.title}`"
                                            @click="pendingDelete = item"
                                        >
                                            <AppIcon name="trash" :size="15" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <AdminPagination :paginator="articles" />
        </div>

        <ConfirmDeleteModal
            :open="pendingDelete !== null"
            title="Hapus Konten"
            :message="`Hapus &quot;${pendingDelete?.title ?? ''}&quot;? Relasi kategori, tag, sumber, serta gambar sampul akan dibersihkan.`"
            :processing="deleting"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
