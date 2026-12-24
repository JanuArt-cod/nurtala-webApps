<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    tag: { type: Object, default: null },
});

const isEdit = computed(() => props.tag !== null);

const form = useForm({
    name: props.tag?.name ?? '',
});

const submit = () => {
    if (isEdit.value) {
        form.put(`${ROUTES.adminKebaikanTags}/${props.tag.id}`, { preserveScroll: true });
    } else {
        form.post(ROUTES.adminKebaikanTags, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${isEdit ? 'Ubah' : 'Tambah'} Tag — Admin NURTALA`" />

    <AdminLayout>
        <div class="max-w-xl space-y-5">
            <div class="flex items-center gap-3">
                <Link
                    :href="ROUTES.adminKebaikanTags"
                    class="p-2 rounded-xl border border-black/10 bg-white hover:bg-black/5 text-ink-primary shrink-0"
                    aria-label="Kembali ke daftar tag"
                >
                    <AppIcon name="arrow-left" :size="18" />
                </Link>
                <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">
                    {{ isEdit ? 'Ubah Tag' : 'Tambah Tag' }}
                </h1>
            </div>

            <form
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-5 sm:p-6 space-y-4"
                @submit.prevent="submit"
            >
                <div>
                    <label for="name" class="block text-xs font-semibold text-ink-primary mb-1.5">Nama Tag *</label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        maxlength="80"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.name" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.name }}</p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-3 border-t border-black/5">
                    <Link
                        :href="ROUTES.adminKebaikanTags"
                        class="px-5 py-2.5 rounded-full border border-black/15 text-sm font-semibold text-center text-ink-primary hover:bg-black/5"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-2.5 rounded-full bg-emerald-brand hover:bg-emerald-brand/90 text-warm-white text-sm font-semibold disabled:opacity-60 cursor-pointer"
                    >
                        {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan Tag') }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
