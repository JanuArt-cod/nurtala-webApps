<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import ConfirmDeleteModal from '@/Components/Admin/ConfirmDeleteModal.vue';
import { ROUTES } from '@/Config/routes';

defineProps({
    tags: { type: Array, default: () => [] },
});

const pendingDelete = ref(null);
const deleting = ref(false);

const confirmDelete = () => {
    if (!pendingDelete.value) return;
    deleting.value = true;
    router.delete(`${ROUTES.adminKebaikanTags}/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            pendingDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="Tag — Admin NURTALA" />

    <AdminLayout>
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">Tag</h1>
                    <p class="text-sm text-ink-muted mt-0.5">Penanda topik tambahan untuk artikel dan video.</p>
                </div>
                <Link
                    :href="ROUTES.adminKebaikanTagsCreate"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-brand hover:bg-emerald-brand/90 text-warm-white px-4 py-2.5 text-sm font-semibold shrink-0 transition-colors"
                >
                    <AppIcon name="plus" :size="17" />
                    <span>Tambah Tag</span>
                </Link>
            </div>

            <div
                v-if="tags.length === 0"
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-8 text-center text-sm text-ink-muted"
            >
                Belum ada tag.
            </div>

            <!-- Mobile card list -->
            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3 lg:hidden">
                <article
                    v-for="tag in tags"
                    :key="`m-${tag.id}`"
                    class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-4 flex flex-col gap-3"
                >
                    <div>
                        <h2 class="text-sm font-bold text-ink-primary break-words">{{ tag.name }}</h2>
                        <p class="text-xs text-ink-muted font-mono break-all">{{ tag.slug }}</p>
                        <p class="text-xs text-ink-muted mt-1 tabular-nums">{{ tag.articles_count }} artikel/video</p>
                    </div>
                    <div class="flex gap-2 pt-2 border-t border-black/5">
                        <Link
                            :href="`${ROUTES.adminKebaikanTags}/${tag.id}/edit`"
                            class="px-3 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-ink-primary hover:bg-black/5"
                        >
                            Ubah
                        </Link>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-[#F2CACA] text-xs font-semibold text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                            @click="pendingDelete = tag"
                        >
                            <AppIcon name="trash" :size="14" />
                            <span>Hapus</span>
                        </button>
                    </div>
                </article>
            </div>

            <!-- Desktop table -->
            <div
                v-if="tags.length > 0"
                class="hidden lg:block bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#F2F5F2] text-xs font-semibold text-ink-muted border-b border-black/5">
                                <th class="py-3 px-4">Nama Tag</th>
                                <th class="py-3 px-4">Slug</th>
                                <th class="py-3 px-4">Digunakan</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5 text-sm">
                            <tr v-for="tag in tags" :key="tag.id" class="hover:bg-black/[0.015]">
                                <td class="py-3 px-4 font-semibold text-ink-primary">{{ tag.name }}</td>
                                <td class="py-3 px-4 text-xs text-ink-muted font-mono">{{ tag.slug }}</td>
                                <td class="py-3 px-4 text-xs text-ink-muted tabular-nums">{{ tag.articles_count }} konten</td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <Link
                                            :href="`${ROUTES.adminKebaikanTags}/${tag.id}/edit`"
                                            class="px-2.5 py-1.5 rounded-lg border border-black/15 text-xs font-semibold text-ink-primary hover:bg-black/5"
                                        >
                                            Ubah
                                        </Link>
                                        <button
                                            type="button"
                                            class="p-1.5 rounded-lg border border-[#F2CACA] text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                                            :aria-label="`Hapus tag ${tag.name}`"
                                            @click="pendingDelete = tag"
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
            title="Hapus Tag"
            :message="`Hapus tag &quot;${pendingDelete?.name ?? ''}&quot;? Tag akan dilepas dari semua artikel terkait.`"
            :processing="deleting"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
