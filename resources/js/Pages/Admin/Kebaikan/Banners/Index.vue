<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import ConfirmDeleteModal from '@/Components/Admin/ConfirmDeleteModal.vue';
import { ROUTES } from '@/Config/routes';
import { isSafeExternalHttpsUrl, isSafeMediaUrl } from '@/Services/dakwah/formatters';

const props = defineProps({
    banners: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({ status: '' }) },
});

const statusFilter = ref(props.filters?.status || '');
const pendingDelete = ref(null);
const deleting = ref(false);
const togglingId = ref(null);

const applyFilter = () => {
    const query = {};
    if (statusFilter.value) query.status = statusFilter.value;
    router.get(ROUTES.adminKebaikanBanners, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const toggleStatus = (banner) => {
    togglingId.value = banner.id;
    router.patch(`${ROUTES.adminKebaikanBanners}/${banner.id}/toggle-status`, {}, {
        preserveScroll: true,
        onFinish: () => {
            togglingId.value = null;
        },
    });
};

const confirmDelete = () => {
    if (!pendingDelete.value) return;
    deleting.value = true;
    router.delete(`${ROUTES.adminKebaikanBanners}/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            pendingDelete.value = null;
        },
    });
};

const formatWindow = (banner) => {
    if (!banner.starts_at && !banner.ends_at) return 'Selalu aktif saat Tayang';
    const fmt = (iso) => {
        if (!iso) return '—';
        try {
            return new Intl.DateTimeFormat('id-ID', {
                day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
            }).format(new Date(iso));
        } catch {
            return iso;
        }
    };
    return `${fmt(banner.starts_at)} s.d. ${fmt(banner.ends_at)}`;
};
</script>

<template>
    <Head title="Banner Kebaikan — Admin NURTALA" />

    <AdminLayout>
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">Banner Kebaikan</h1>
                    <p class="text-sm text-ink-muted mt-0.5">
                        Kelola slide carousel pada halaman publik Berbagi Kebaikan beserta tautan video YouTube opsional.
                    </p>
                </div>
                <Link
                    :href="ROUTES.adminKebaikanBannersCreate"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-brand hover:bg-emerald-brand/90 text-warm-white px-4 py-2.5 text-sm font-semibold shrink-0 transition-colors"
                >
                    <AppIcon name="plus" :size="17" />
                    <span>Tambah Banner</span>
                </Link>
            </div>

            <!-- Filter status -->
            <div class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-4 flex flex-wrap items-center gap-3">
                <label for="banner-status-filter" class="text-xs font-semibold text-ink-primary">Filter Status</label>
                <select
                    id="banner-status-filter"
                    v-model="statusFilter"
                    class="rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none"
                    @change="applyFilter"
                >
                    <option value="">Semua Status</option>
                    <option value="published">Tayang</option>
                    <option value="draft">Draf / Disembunyikan</option>
                    <option value="archived">Arsip</option>
                </select>
                <span class="text-xs text-ink-muted sm:ml-auto tabular-nums">{{ banners.length }} banner</span>
            </div>

            <!-- Empty state -->
            <div
                v-if="banners.length === 0"
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-8 text-center space-y-2"
            >
                <p class="text-sm font-semibold text-ink-primary">Belum ada banner Kebaikan.</p>
                <p class="text-xs text-ink-muted">Tambahkan banner pertama agar carousel halaman /kebaikan menampilkan konten pilihan.</p>
            </div>

            <!-- Mobile card list (< 1024px) -->
            <div v-else class="grid grid-cols-1 gap-3 lg:hidden">
                <article
                    v-for="banner in banners"
                    :key="`m-${banner.id}`"
                    class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-4 space-y-3"
                >
                    <div class="flex gap-3 items-start">
                        <img
                            v-if="isSafeMediaUrl(banner.image_url)"
                            :src="banner.image_url"
                            :alt="banner.image_alt"
                            class="w-24 h-16 rounded-xl object-cover bg-[#E7EFE9] shrink-0"
                        />
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <StatusBadge :status="banner.status" />
                                <span class="text-[11px] font-semibold text-ink-muted tabular-nums">Urutan {{ banner.sort_order }}</span>
                            </div>
                            <h2 class="text-sm font-bold text-ink-primary break-words">{{ banner.title }}</h2>
                            <p v-if="banner.label" class="text-[11px] text-emerald-brand font-semibold">{{ banner.label }}</p>
                        </div>
                    </div>

                    <div class="text-xs text-ink-muted space-y-1">
                        <p>{{ formatWindow(banner) }}</p>
                        <p v-if="isSafeExternalHttpsUrl(banner.youtube_url)">
                            <a
                                :href="banner.youtube_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-emerald-brand font-semibold hover:underline break-all"
                            >
                                <AppIcon name="external-link" :size="13" />
                                <span>Tautan YouTube ({{ banner.youtube_video_id }})</span>
                            </a>
                        </p>
                        <p v-else>Banner statis (tanpa tautan YouTube)</p>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-2 border-t border-black/5">
                        <Link
                            :href="`${ROUTES.adminKebaikanBanners}/${banner.id}/edit`"
                            class="px-3 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-ink-primary hover:bg-black/5"
                        >
                            Ubah
                        </Link>
                        <button
                            type="button"
                            :disabled="togglingId === banner.id"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-emerald-brand hover:bg-[#E1F5EE] disabled:opacity-60 cursor-pointer"
                            @click="toggleStatus(banner)"
                        >
                            <AppIcon :name="banner.status === 'published' ? 'eye-off' : 'eye'" :size="14" />
                            <span>{{ banner.status === 'published' ? 'Sembunyikan' : 'Tampilkan' }}</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-[#F2CACA] text-xs font-semibold text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                            @click="pendingDelete = banner"
                        >
                            <AppIcon name="trash" :size="14" />
                            <span>Hapus</span>
                        </button>
                    </div>
                </article>
            </div>

            <!-- Desktop table (>= 1024px) -->
            <div
                v-if="banners.length > 0"
                class="hidden lg:block bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#F2F5F2] text-xs font-semibold text-ink-muted border-b border-black/5">
                                <th class="py-3 px-4">Banner</th>
                                <th class="py-3 px-4">YouTube</th>
                                <th class="py-3 px-4">Periode Tayang</th>
                                <th class="py-3 px-4">Urutan</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5 text-sm">
                            <tr v-for="banner in banners" :key="banner.id" class="hover:bg-black/[0.015]">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3 min-w-[240px]">
                                        <img
                                            v-if="isSafeMediaUrl(banner.image_url)"
                                            :src="banner.image_url"
                                            :alt="banner.image_alt"
                                            class="w-20 h-12 rounded-lg object-cover bg-[#E7EFE9] shrink-0"
                                        />
                                        <div class="min-w-0">
                                            <p v-if="banner.label" class="text-[11px] font-semibold text-emerald-brand truncate">{{ banner.label }}</p>
                                            <p class="font-semibold text-ink-primary truncate max-w-[280px]">{{ banner.title }}</p>
                                            <p v-if="banner.subtitle" class="text-xs text-ink-muted truncate max-w-[280px]">{{ banner.subtitle }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <a
                                        v-if="isSafeExternalHttpsUrl(banner.youtube_url)"
                                        :href="banner.youtube_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-brand hover:underline"
                                    >
                                        <AppIcon name="play" :size="13" />
                                        <span>{{ banner.youtube_video_id }}</span>
                                    </a>
                                    <span v-else class="text-xs text-ink-muted">Statis</span>
                                </td>
                                <td class="py-3 px-4 text-xs text-ink-muted whitespace-nowrap">
                                    {{ formatWindow(banner) }}
                                </td>
                                <td class="py-3 px-4 text-xs font-semibold tabular-nums text-ink-primary">
                                    {{ banner.sort_order }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <StatusBadge :status="banner.status" />
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <Link
                                            :href="`${ROUTES.adminKebaikanBanners}/${banner.id}/edit`"
                                            class="px-2.5 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-ink-primary hover:bg-black/5"
                                        >
                                            Ubah
                                        </Link>
                                        <button
                                            type="button"
                                            :disabled="togglingId === banner.id"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-emerald-brand hover:bg-[#E1F5EE] disabled:opacity-60 cursor-pointer"
                                            @click="toggleStatus(banner)"
                                        >
                                            <AppIcon :name="banner.status === 'published' ? 'eye-off' : 'eye'" :size="14" />
                                            <span>{{ banner.status === 'published' ? 'Sembunyikan' : 'Tampilkan' }}</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="p-1.5 rounded-lg border border-[#F2CACA] text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                                            :aria-label="`Hapus banner ${banner.title}`"
                                            @click="pendingDelete = banner"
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
        </div>

        <ConfirmDeleteModal
            :open="pendingDelete !== null"
            title="Hapus Banner Kebaikan"
            :message="`Hapus banner &quot;${pendingDelete?.title ?? ''}&quot;? Gambar terkait juga akan dihapus dari penyimpanan.`"
            :processing="deleting"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
