<script setup>
import { computed, ref, watch } from 'vue';
import {
    ACTIVITY_TYPES,
    KHATAM_PLAN_TYPES,
    READING_UNIT_TYPES,
    computeKhatamSummary,
    getLocalDateKey,
    getReadingUnitLabel,
    shiftLocalDateKey,
} from '@/Services/learning/calculations';

const props = defineProps({
    mode: { type: String, required: true }, // 'daily' | 'khatam' | 'stats'
    storageSupported: { type: Boolean, default: true },
    todayKey: { type: String, required: true },
    readingGoal: { type: Object, default: null },
    dailySummary: { type: Object, required: true },
    khatamGoals: { type: Array, default: () => [] },
    stats: { type: Object, required: true },
    activities: { type: Array, default: () => [] },
});

const emit = defineEmits([
    'save-reading-goal',
    'delete-reading-goal',
    'log-reading',
    'save-khatam-goal',
    'update-khatam-progress',
    'delete-khatam-goal',
    'delete-activity',
]);

// --- Target Bacaan Harian ---
const dailyType = ref(props.readingGoal?.target_type || 'ayah');
const dailyTarget = ref(String(props.readingGoal?.target_value || 10));
const dailyNote = ref(props.readingGoal?.note || '');
const dailyError = ref('');

const logUnitType = ref(props.readingGoal?.target_type || 'ayah');
const logAmount = ref('5');
const logNote = ref('');
const logError = ref('');

watch(
    () => props.readingGoal,
    (goal) => {
        if (!goal) return;
        dailyType.value = goal.target_type || 'ayah';
        dailyTarget.value = String(goal.target_value || 10);
        dailyNote.value = goal.note || '';
        logUnitType.value = goal.target_type || 'ayah';
    },
);

function selectDailyUnit(unitType) {
    dailyType.value = unitType;
    if (!props.readingGoal || props.readingGoal.target_type !== unitType) {
        const meta = READING_UNIT_TYPES.find((u) => u.value === unitType);
        if (meta) dailyTarget.value = String(meta.defaultTarget);
    }
}

function submitDailyGoal() {
    dailyError.value = '';
    emit('save-reading-goal', {
        targetType: dailyType.value,
        targetValue: dailyTarget.value,
        note: dailyNote.value,
        onError: (msg) => { dailyError.value = msg; },
    });
}

function submitReadingLog() {
    logError.value = '';
    emit('log-reading', {
        amount: logAmount.value,
        unitType: logUnitType.value,
        note: logNote.value,
        onSuccess: () => {
            logNote.value = '';
        },
        onError: (msg) => { logError.value = msg; },
    });
}

// --- Target Khatam ---
const khatamPlanType = ref('juz');
const khatamLabel = ref('');
const khatamTotalUnits = ref('');
const khatamUnitLabel = ref('');
const khatamCompletedUnits = ref('0');
const khatamStartDate = ref(getLocalDateKey());
const khatamTargetDate = ref(shiftLocalDateKey(getLocalDateKey(), 29));
const editingKhatamId = ref(null);
const khatamError = ref('');
const khatamProgressInputs = ref({});
const khatamProgressErrors = ref({});

const isCustomKhatam = computed(() => khatamPlanType.value === 'custom');

const khatamSummaries = computed(() => props.khatamGoals.map((goal) => ({
    goal,
    summary: computeKhatamSummary(goal, props.todayKey),
})));

watch(
    () => props.khatamGoals,
    (goals) => {
        const next = { ...khatamProgressInputs.value };
        for (const g of goals) {
            if (next[g.id] === undefined) {
                next[g.id] = String(g.progress_state?.completed_units ?? 0);
            }
        }
        khatamProgressInputs.value = next;
    },
    { immediate: true },
);

function resetKhatamForm() {
    editingKhatamId.value = null;
    khatamPlanType.value = 'juz';
    khatamLabel.value = '';
    khatamTotalUnits.value = '';
    khatamUnitLabel.value = '';
    khatamCompletedUnits.value = '0';
    khatamStartDate.value = props.todayKey;
    khatamTargetDate.value = shiftLocalDateKey(props.todayKey, 29);
    khatamError.value = '';
}

function editKhatam(goal) {
    editingKhatamId.value = goal.id;
    khatamPlanType.value = goal.plan_type;
    khatamLabel.value = goal.label || '';
    khatamTotalUnits.value = goal.plan_type === 'custom' ? String(goal.total_units) : '';
    khatamUnitLabel.value = goal.plan_type === 'custom' ? (goal.unit_label || '') : '';
    khatamCompletedUnits.value = String(goal.progress_state?.completed_units ?? 0);
    khatamStartDate.value = goal.start_date;
    khatamTargetDate.value = goal.target_date;
    khatamError.value = '';
}

function submitKhatamGoal() {
    khatamError.value = '';
    emit('save-khatam-goal', {
        existingId: editingKhatamId.value,
        input: {
            planType: khatamPlanType.value,
            totalUnits: isCustomKhatam.value ? khatamTotalUnits.value : null,
            unitLabel: isCustomKhatam.value ? khatamUnitLabel.value : '',
            completedUnits: khatamCompletedUnits.value,
            startDate: khatamStartDate.value,
            targetDate: khatamTargetDate.value,
            label: khatamLabel.value,
        },
        onSuccess: () => resetKhatamForm(),
        onError: (msg) => { khatamError.value = msg; },
    });
}

function submitKhatamUpdate(goal, overrideValue = null) {
    khatamProgressErrors.value = { ...khatamProgressErrors.value, [goal.id]: '' };
    const value = overrideValue !== null ? overrideValue : khatamProgressInputs.value[goal.id];
    emit('update-khatam-progress', {
        goalId: goal.id,
        completedUnits: value,
        onSuccess: (updatedGoal) => {
            khatamProgressInputs.value = {
                ...khatamProgressInputs.value,
                [goal.id]: String(updatedGoal.progress_state?.completed_units ?? 0),
            };
        },
        onError: (msg) => {
            khatamProgressErrors.value = { ...khatamProgressErrors.value, [goal.id]: msg };
        },
    });
}

// --- Statistik 7 Hari ---
const maxChartEvents = computed(() => {
    const values = (props.stats?.last7Days || []).map((d) => d.totalEvents);
    return Math.max(1, ...values);
});

const recentActivities = computed(() => props.activities.slice(0, 20));

function describeActivity(event) {
    if (!event) return 'Aktivitas belajar';
    if (event.activity_type === ACTIVITY_TYPES.readingLog) {
        return `Catat bacaan +${event.amount} ${getReadingUnitLabel(event.unit_type)}`;
    }
    if (event.activity_type === ACTIVITY_TYPES.memorizationRepeat) {
        return `Pengulangan Q.S. ${event.surah_number}:${event.ayah_number} (+${event.amount}x)`;
    }
    if (event.activity_type === ACTIVITY_TYPES.memorizationStatus) {
        if (event.meta?.range_start && event.meta?.range_end) {
            return `Status rentang Q.S. ${event.surah_number}:${event.meta.range_start}-${event.meta.range_end} → ${event.meta.to}`;
        }
        return `Status Q.S. ${event.surah_number}:${event.ayah_number} → ${event.meta?.to || ''}`;
    }
    if (event.activity_type === ACTIVITY_TYPES.khatamLog) {
        return `Progres khatam +${event.amount} (${event.meta?.completed_units ?? 0}/${event.meta?.total_units ?? 0})`;
    }
    return 'Aktivitas pembelajaran';
}

function formatTime(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return d.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
}
</script>

<template>
    <!-- MODE: TARGET BACAAN HARIAN -->
    <div v-if="mode === 'daily'" class="space-y-4 min-w-0">
        <!-- Ringkasan Progres Hari Ini -->
        <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-ink-primary">Target Bacaan Harian</h2>
                    <p class="text-xs text-ink-muted">{{ todayKey }}</p>
                </div>
                <span
                    v-if="dailySummary.hasGoal"
                    class="text-xs font-bold px-2.5 py-1 rounded-full"
                    :class="dailySummary.reached ? 'bg-[#E1F5EE] text-[#075B48]' : 'bg-[#FDF3DC] text-[#7A5812]'"
                >
                    {{ dailySummary.reached ? 'Target Tercapai' : `${dailySummary.percent}%` }}
                </span>
            </div>

            <div v-if="dailySummary.hasGoal" class="space-y-2">
                <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                    <p class="font-semibold text-ink-primary">
                        {{ dailySummary.completedToday }} / {{ dailySummary.targetValue }} {{ dailySummary.unitLabel }}
                    </p>
                    <p class="text-xs text-ink-muted">
                        <template v-if="dailySummary.reached">Target hari ini terpenuhi.</template>
                        <template v-else>Sisa {{ dailySummary.remainingToday }} {{ dailySummary.unitLabel }} lagi.</template>
                    </p>
                </div>
                <div class="h-2.5 rounded-full bg-sage-soft overflow-hidden">
                    <div
                        class="h-full rounded-full bg-gold-brand transition-[width] duration-300 ease-out motion-reduce:transition-none"
                        :style="{ width: `${dailySummary.percent}%` }"
                    />
                </div>
                <p v-if="readingGoal?.note" class="text-xs text-ink-muted italic">
                    Catatan target: {{ readingGoal.note }}
                </p>
            </div>
            <p v-else class="text-xs text-ink-muted leading-relaxed">
                Belum ada target harian. Atur target di bawah sesuai rutinitas Anda.
            </p>
        </section>

        <!-- Form Catat Bacaan -->
        <section v-if="storageSupported" class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3">
            <h3 class="text-sm font-bold text-ink-primary">Catat Bacaan Hari Ini</h3>
            <form class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] gap-2.5 items-end" @submit.prevent="submitReadingLog">
                <div>
                    <label for="log-amount" class="block text-xs font-semibold text-ink-primary mb-1">Jumlah</label>
                    <input
                        id="log-amount"
                        v-model="logAmount"
                        type="number"
                        inputmode="numeric"
                        min="1"
                        max="6236"
                        class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary"
                    />
                </div>
                <div>
                    <label for="log-unit" class="block text-xs font-semibold text-ink-primary mb-1">Satuan</label>
                    <select
                        id="log-unit"
                        v-model="logUnitType"
                        class="w-full rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary"
                    >
                        <option v-for="u in READING_UNIT_TYPES" :key="u.value" :value="u.value">{{ u.label }}</option>
                    </select>
                </div>
                <button
                    type="submit"
                    class="rounded-xl bg-emerald-brand text-warm-white px-4 py-2.5 text-sm font-semibold hover:bg-dark-brand transition-colors motion-reduce:transition-none"
                >
                    + Catat
                </button>
                <div class="sm:col-span-3">
                    <input
                        v-model="logNote"
                        type="text"
                        maxlength="120"
                        placeholder="Catatan opsional (mis. Surat Al-Kahfi ayat 1-10)"
                        class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs text-ink-primary"
                    />
                </div>
            </form>
            <p v-if="dailySummary.hasGoal && logUnitType !== dailySummary.targetType" class="text-[11px] text-[#7A5812]">
                Satuan ini berbeda dari target harian Anda ({{ dailySummary.unitLabel }}), sehingga tercatat di riwayat tanpa menambah persentase target saat ini.
            </p>
            <p v-if="logError" class="text-xs text-[#7D2E25]" role="alert">{{ logError }}</p>
        </section>

        <!-- Form Pengaturan Target Harian -->
        <section v-if="storageSupported" class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3">
            <h3 class="text-sm font-bold text-ink-primary">
                {{ readingGoal ? 'Ubah Target Harian' : 'Buat Target Harian' }}
            </h3>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="u in READING_UNIT_TYPES"
                    :key="u.value"
                    type="button"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors motion-reduce:transition-none"
                    :class="dailyType === u.value
                        ? 'bg-emerald-brand text-warm-white border-emerald-brand'
                        : 'bg-warm-white text-ink-primary border-black/10 hover:border-emerald-brand'"
                    @click="selectDailyUnit(u.value)"
                >
                    {{ u.label }}
                </button>
            </div>
            <form class="space-y-3" @submit.prevent="submitDailyGoal">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="daily-target-val" class="block text-xs font-semibold text-ink-primary mb-1">
                            Target per hari ({{ getReadingUnitLabel(dailyType) }})
                        </label>
                        <input
                            id="daily-target-val"
                            v-model="dailyTarget"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="6236"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary"
                        />
                    </div>
                    <div>
                        <label for="daily-target-note" class="block text-xs font-semibold text-ink-primary mb-1">Catatan (opsional)</label>
                        <input
                            id="daily-target-note"
                            v-model="dailyNote"
                            type="text"
                            maxlength="120"
                            placeholder="Mis. Setelah Subuh & Maghrib"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary"
                        />
                    </div>
                </div>
                <p v-if="dailyError" class="text-xs text-[#7D2E25]" role="alert">{{ dailyError }}</p>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="submit"
                        class="rounded-xl bg-teal-brand text-white px-4 py-2 text-sm font-semibold hover:opacity-95"
                    >
                        Simpan Target Harian
                    </button>
                    <button
                        v-if="readingGoal"
                        type="button"
                        class="rounded-xl border border-[#E5B8B2] text-[#7D2E25] px-4 py-2 text-sm font-semibold hover:bg-[#FDF2F0]"
                        @click="emit('delete-reading-goal', readingGoal.id)"
                    >
                        Hapus Target
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- MODE: TARGET KHATAM -->
    <div v-else-if="mode === 'khatam'" class="space-y-4 min-w-0">
        <!-- Daftar Target Khatam -->
        <section class="space-y-3">
            <div
                v-if="khatamSummaries.length === 0"
                class="nurtala-card bg-white rounded-[var(--radius-lg)] p-5 border border-dashed border-emerald-brand/25 text-center space-y-1"
            >
                <p class="text-sm font-semibold text-ink-primary">Belum ada rencana khatam</p>
                <p class="text-xs text-ink-muted">
                    Buat rencana berdasarkan ayat (6.236), juz (30), atau unit kustom untuk menghitung kebutuhan harian secara transparan.
                </p>
            </div>

            <article
                v-for="{ goal, summary } in khatamSummaries"
                :key="goal.id"
                class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-ink-primary break-words">
                            {{ goal.label || `Rencana Khatam (${summary.totalUnits} ${summary.unitLabel})` }}
                        </h3>
                        <p class="text-xs text-ink-muted">
                            {{ summary.startDate }} s.d. {{ summary.targetDate }}
                        </p>
                    </div>
                    <span
                        class="text-xs font-bold px-2.5 py-1 rounded-full shrink-0"
                        :class="summary.isCompleted
                            ? 'bg-[#E1F5EE] text-[#075B48]'
                            : (summary.isOverdue ? 'bg-[#FDF2F0] text-[#7D2E25]' : 'bg-[#FDF3DC] text-[#7A5812]')"
                    >
                        {{ summary.isCompleted ? 'Selesai' : (summary.isOverdue ? 'Lewat Target' : `${summary.percent}%`) }}
                    </span>
                </div>

                <div class="space-y-1.5">
                    <div class="flex flex-wrap justify-between gap-2 text-xs text-ink-primary font-semibold">
                        <span>{{ summary.completedUnits }} / {{ summary.totalUnits }} {{ summary.unitLabel }}</span>
                        <span>{{ summary.percent }}%</span>
                    </div>
                    <div class="h-2.5 rounded-full bg-sage-soft overflow-hidden">
                        <div
                            class="h-full rounded-full bg-gold-brand transition-[width] duration-300 ease-out motion-reduce:transition-none"
                            :style="{ width: `${summary.percent}%` }"
                        />
                    </div>
                    <p class="text-xs text-ink-muted leading-relaxed">
                        {{ summary.formulaText }}
                    </p>
                </div>

                <div v-if="storageSupported" class="pt-3 border-t border-black/5 space-y-2">
                    <form class="flex flex-wrap items-center gap-2" @submit.prevent="submitKhatamUpdate(goal)">
                        <label :for="`khatam-prog-${goal.id}`" class="text-xs font-semibold text-ink-muted">Progres selesai:</label>
                        <input
                            :id="`khatam-prog-${goal.id}`"
                            v-model="khatamProgressInputs[goal.id]"
                            type="number"
                            inputmode="numeric"
                            min="0"
                            :max="summary.totalUnits"
                            class="w-24 rounded-lg border border-black/15 px-2.5 py-1.5 text-xs text-ink-primary"
                        />
                        <button
                            type="submit"
                            class="px-3 py-1.5 rounded-lg bg-emerald-brand text-warm-white text-xs font-semibold hover:bg-dark-brand"
                        >Simpan</button>
                        <button
                            v-if="summary.completedUnits < summary.totalUnits"
                            type="button"
                            class="px-3 py-1.5 rounded-lg bg-sage-soft text-emerald-brand text-xs font-semibold hover:bg-emerald-brand hover:text-warm-white transition-colors motion-reduce:transition-none"
                            @click="submitKhatamUpdate(goal, summary.completedUnits + 1)"
                        >+1 {{ summary.unitLabel }}</button>
                    </form>
                    <p v-if="khatamProgressErrors[goal.id]" class="text-xs text-[#7D2E25]" role="alert">
                        {{ khatamProgressErrors[goal.id] }}
                    </p>
                    <div class="flex flex-wrap gap-3 pt-1">
                        <button type="button" class="text-xs font-semibold text-teal-brand hover:underline" @click="editKhatam(goal)">
                            Edit Rencana
                        </button>
                        <button type="button" class="text-xs font-semibold text-[#7D2E25] hover:underline" @click="emit('delete-khatam-goal', goal.id)">
                            Hapus Rencana
                        </button>
                    </div>
                </div>
            </article>
        </section>

        <!-- Form Tambah/Edit Target Khatam -->
        <section v-if="storageSupported" class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3">
            <h2 class="text-base font-bold text-ink-primary">
                {{ editingKhatamId ? 'Edit Rencana Khatam' : 'Buat Rencana Khatam' }}
            </h2>
            <form class="space-y-3" @submit.prevent="submitKhatamGoal">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="khatam-plan-type" class="block text-xs font-semibold text-ink-primary mb-1">Jenis Rencana</label>
                        <select
                            id="khatam-plan-type"
                            v-model="khatamPlanType"
                            class="w-full rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary"
                        >
                            <option v-for="p in KHATAM_PLAN_TYPES" :key="p.value" :value="p.value">{{ p.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="khatam-label" class="block text-xs font-semibold text-ink-primary mb-1">Nama Rencana (opsional)</label>
                        <input
                            id="khatam-label"
                            v-model="khatamLabel"
                            type="text"
                            maxlength="80"
                            placeholder="Mis. Khatam 30 Hari"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary"
                        />
                    </div>
                </div>

                <div v-if="isCustomKhatam" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="khatam-total" class="block text-xs font-semibold text-ink-primary mb-1">Total Unit</label>
                        <input
                            id="khatam-total"
                            v-model="khatamTotalUnits"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="100000"
                            placeholder="Mis. 604"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary"
                        />
                    </div>
                    <div>
                        <label for="khatam-unit-label" class="block text-xs font-semibold text-ink-primary mb-1">Nama Satuan</label>
                        <input
                            id="khatam-unit-label"
                            v-model="khatamUnitLabel"
                            type="text"
                            maxlength="24"
                            placeholder="Mis. halaman"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="khatam-start" class="block text-xs font-semibold text-ink-primary mb-1">Tanggal Mulai</label>
                        <input
                            id="khatam-start"
                            v-model="khatamStartDate"
                            type="date"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary"
                        />
                    </div>
                    <div>
                        <label for="khatam-target" class="block text-xs font-semibold text-ink-primary mb-1">Tanggal Target</label>
                        <input
                            id="khatam-target"
                            v-model="khatamTargetDate"
                            type="date"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary"
                        />
                    </div>
                    <div>
                        <label for="khatam-completed" class="block text-xs font-semibold text-ink-primary mb-1">Progres Awal</label>
                        <input
                            id="khatam-completed"
                            v-model="khatamCompletedUnits"
                            type="number"
                            inputmode="numeric"
                            min="0"
                            max="100000"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary"
                        />
                    </div>
                </div>

                <p v-if="khatamError" class="text-xs text-[#7D2E25]" role="alert">{{ khatamError }}</p>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="submit"
                        class="rounded-xl bg-emerald-brand text-warm-white px-4 py-2 text-sm font-semibold hover:bg-dark-brand"
                    >
                        {{ editingKhatamId ? 'Simpan Perubahan' : 'Buat Rencana' }}
                    </button>
                    <button
                        v-if="editingKhatamId"
                        type="button"
                        class="rounded-xl bg-sage-soft text-ink-primary px-4 py-2 text-sm font-medium"
                        @click="resetKhatamForm"
                    >
                        Batal
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- MODE: STATISTIK LOKAL -->
    <div v-else class="space-y-4 min-w-0">
        <!-- Ringkasan Angka Lokal -->
        <section class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="nurtala-card bg-white rounded-[var(--radius-lg)] p-3.5 border border-black/5 shadow-[var(--shadow-card)]">
                <p class="text-[11px] font-medium text-ink-muted">Sudah Hafal</p>
                <p class="text-xl font-bold text-emerald-brand mt-0.5 tabular-nums">{{ stats.memorizedCount }}</p>
                <p class="text-[10px] text-ink-muted">ayat</p>
            </div>
            <div class="nurtala-card bg-white rounded-[var(--radius-lg)] p-3.5 border border-black/5 shadow-[var(--shadow-card)]">
                <p class="text-[11px] font-medium text-ink-muted">Murajaah</p>
                <p class="text-xl font-bold text-teal-brand mt-0.5 tabular-nums">{{ stats.reviewCount }}</p>
                <p class="text-[10px] text-ink-muted">ayat</p>
            </div>
            <div class="nurtala-card bg-white rounded-[var(--radius-lg)] p-3.5 border border-black/5 shadow-[var(--shadow-card)]">
                <p class="text-[11px] font-medium text-ink-muted">Sedang Dihafal</p>
                <p class="text-xl font-bold text-[#7A5812] mt-0.5 tabular-nums">{{ stats.learningCount }}</p>
                <p class="text-[10px] text-ink-muted">ayat</p>
            </div>
            <div class="nurtala-card bg-white rounded-[var(--radius-lg)] p-3.5 border border-black/5 shadow-[var(--shadow-card)]">
                <p class="text-[11px] font-medium text-ink-muted">Total Ulang</p>
                <p class="text-xl font-bold text-ink-primary mt-0.5 tabular-nums">{{ stats.loggedRepeatsTotal }}</p>
                <p class="text-[10px] text-ink-muted">{{ stats.todayRepeats }}x hari ini</p>
            </div>
        </section>

        <!-- Grafik 7 Hari Terakhir -->
        <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-ink-primary">Aktivitas 7 Hari Terakhir</h2>
                <span class="text-xs font-semibold text-teal-brand">
                    {{ stats.activeDaysCount }} hari aktif
                </span>
            </div>
            <div class="grid grid-cols-7 gap-1.5 sm:gap-2 items-end h-32 pt-2">
                <div
                    v-for="day in stats.last7Days"
                    :key="day.dateKey"
                    class="flex flex-col items-center justify-end gap-1 h-full min-w-0"
                    :title="`${day.dateKey}: ${day.totalEvents} aktivitas, ${day.repeats} ulang`"
                >
                    <span class="text-[10px] font-semibold text-ink-muted tabular-nums">{{ day.totalEvents }}</span>
                    <div class="w-full max-w-[2.25rem] flex-1 bg-sage-soft rounded-lg flex items-end overflow-hidden">
                        <div
                            class="w-full rounded-lg transition-[height] duration-300 ease-out motion-reduce:transition-none"
                            :class="day.dateKey === todayKey ? 'bg-gold-brand' : 'bg-emerald-brand'"
                            :style="{ height: day.totalEvents > 0 ? `${Math.max(14, Math.round((day.totalEvents / maxChartEvents) * 100))}%` : '0%' }"
                        />
                    </div>
                    <span class="text-[10px] font-medium text-ink-primary truncate">{{ day.label }}</span>
                </div>
            </div>
            <p class="text-[11px] text-ink-muted leading-relaxed">
                Ringkasan ini dihitung dari catatan mandiri Anda dan bukan penilaian tajwid maupun kelancaran bacaan.
            </p>
        </section>

        <!-- Riwayat Aktivitas Lokal Terbaru -->
        <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3">
            <h3 class="text-sm font-bold text-ink-primary">Aktivitas Terbaru</h3>
            <p v-if="recentActivities.length === 0" class="text-xs text-ink-muted">
                Belum ada aktivitas belajar.
            </p>
            <ul v-else class="divide-y divide-black/5">
                <li
                    v-for="event in recentActivities"
                    :key="event.id"
                    class="py-2.5 flex items-start justify-between gap-3 min-w-0"
                >
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-ink-primary break-words">{{ describeActivity(event) }}</p>
                        <p class="text-[11px] text-ink-muted">{{ formatTime(event.occurred_at) }}</p>
                    </div>
                    <button
                        v-if="storageSupported"
                        type="button"
                        class="text-[11px] font-medium text-[#7D2E25] hover:underline shrink-0"
                        @click="emit('delete-activity', event.id)"
                    >
                        Hapus
                    </button>
                </li>
            </ul>
        </section>
    </div>
</template>
