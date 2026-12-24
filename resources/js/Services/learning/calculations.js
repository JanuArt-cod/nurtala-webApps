// Terverifikasi dari hasil contract check live GET /api/v2/surat (114 surat, sum jumlahAyat = 6236)
export const TOTAL_QURAN_AYAHS = 6236;
export const TOTAL_QURAN_JUZ = 30;

export const MEMORIZATION_STATUSES = Object.freeze([
    {
        value: 'belum',
        label: 'Belum Dihafal',
        shortLabel: 'Belum',
        badgeClass: 'bg-[#EEF1EF] text-[#46534C]',
    },
    {
        value: 'sedang_dihafal',
        label: 'Sedang Dihafal',
        shortLabel: 'Proses',
        badgeClass: 'bg-[#FDF3DC] text-[#7A5812]',
    },
    {
        value: 'murajaah',
        label: 'Murajaah',
        shortLabel: 'Murajaah',
        badgeClass: 'bg-[#E6F4F3] text-[#087E78]',
    },
    {
        value: 'hafal',
        label: 'Sudah Hafal',
        shortLabel: 'Hafal',
        badgeClass: 'bg-[#E1F5EE] text-[#075B48]',
    },
]);

export const MEMORIZATION_STATUS_VALUES = Object.freeze(MEMORIZATION_STATUSES.map((s) => s.value));

export const ACTIVITY_TYPES = Object.freeze({
    readingLog: 'reading_log',
    memorizationRepeat: 'memorization_repeat',
    memorizationStatus: 'memorization_status',
    khatamLog: 'khatam_log',
});

export const READING_UNIT_TYPES = Object.freeze([
    { value: 'ayah', label: 'Ayat', defaultTarget: 10 },
    { value: 'page', label: 'Halaman', defaultTarget: 2 },
    { value: 'minutes', label: 'Menit', defaultTarget: 15 },
]);

export const KHATAM_PLAN_TYPES = Object.freeze([
    { value: 'ayah', label: 'Berdasarkan Ayat (6.236 ayat)', unitLabel: 'ayat', totalUnits: TOTAL_QURAN_AYAHS },
    { value: 'juz', label: 'Berdasarkan Juz (30 juz)', unitLabel: 'juz', totalUnits: TOTAL_QURAN_JUZ },
    { value: 'custom', label: 'Target Kustom (mis. halaman mushaf pribadi)', unitLabel: 'bagian', totalUnits: null },
]);

const WEEKDAY_SHORT_ID = Object.freeze(['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']);

function pad2(n) {
    return String(n).padStart(2, '0');
}

function isInvalidNumericInput(value) {
    if (value === null || value === undefined || typeof value === 'boolean') return true;
    if (typeof value === 'string' && value.trim() === '') return true;
    return false;
}

export function getLocalDateKey(input = new Date()) {
    const d = input instanceof Date ? input : new Date(input);
    if (Number.isNaN(d.getTime())) {
        return getLocalDateKey(new Date());
    }

    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
}

export function parseLocalDateKey(dateKey) {
    if (typeof dateKey !== 'string') return null;
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateKey.trim());
    if (!match) return null;

    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);
    const utc = new Date(Date.UTC(year, month - 1, day));

    if (
        utc.getUTCFullYear() !== year
        || utc.getUTCMonth() !== month - 1
        || utc.getUTCDate() !== day
    ) {
        return null;
    }

    return { year, month, day, utcMs: utc.getTime(), weekday: utc.getUTCDay() };
}

export function shiftLocalDateKey(dateKey, deltaDays) {
    const parsed = parseLocalDateKey(dateKey);
    if (!parsed) return dateKey;

    const next = new Date(parsed.utcMs + deltaDays * 86_400_000);
    return `${next.getUTCFullYear()}-${pad2(next.getUTCMonth() + 1)}-${pad2(next.getUTCDate())}`;
}

export function diffDaysBetweenKeys(startKey, endKey) {
    const start = parseLocalDateKey(startKey);
    const end = parseLocalDateKey(endKey);
    if (!start || !end) return 0;

    return Math.round((end.utcMs - start.utcMs) / 86_400_000);
}

export function normalizePositiveInt(value, { min = 1, max = 100000 } = {}) {
    if (isInvalidNumericInput(value)) return null;
    const parsed = Number(value);
    if (!Number.isInteger(parsed) || parsed < min || parsed > max) {
        return null;
    }

    return parsed;
}

export function normalizeNonNegativeInt(value, { max = 100000 } = {}) {
    if (isInvalidNumericInput(value)) return null;
    const parsed = Number(value);
    if (!Number.isInteger(parsed) || parsed < 0 || parsed > max) {
        return null;
    }

    return parsed;
}

export function validateSurahAyahRange(startAyah, endAyah, maxAyah) {
    const max = normalizePositiveInt(maxAyah, { min: 1, max: 300 });
    if (max === null) {
        return { valid: false, message: 'Jumlah ayat surat tidak valid.' };
    }

    const start = normalizePositiveInt(startAyah, { min: 1, max });
    const end = normalizePositiveInt(endAyah, { min: 1, max });

    if (start === null || end === null) {
        return { valid: false, message: `Nomor ayat harus berupa bilangan bulat antara 1 sampai ${max}.` };
    }
    if (start > end) {
        return { valid: false, message: 'Ayat awal tidak boleh lebih besar dari ayat akhir.' };
    }

    return { valid: true, startAyah: start, endAyah: end, count: end - start + 1 };
}

export function getReadingUnitLabel(unitType) {
    return READING_UNIT_TYPES.find((u) => u.value === unitType)?.label?.toLowerCase() || 'unit';
}

export function getMemorizationStatusMeta(status) {
    return MEMORIZATION_STATUSES.find((s) => s.value === status) || MEMORIZATION_STATUSES[0];
}

export function validateReadingGoalInput(input = {}) {
    const targetType = String(input.targetType || '').trim();
    const validTypes = READING_UNIT_TYPES.map((u) => u.value);
    if (!validTypes.includes(targetType)) {
        return { valid: false, message: 'Satuan target bacaan harian tidak valid.' };
    }

    const targetValue = normalizePositiveInt(input.targetValue, { min: 1, max: TOTAL_QURAN_AYAHS });
    if (targetValue === null) {
        return { valid: false, message: 'Target harian harus berupa bilangan bulat minimal 1.' };
    }

    const note = typeof input.note === 'string' ? input.note.trim().slice(0, 120) : '';

    return {
        valid: true,
        value: { targetType, targetValue, note },
    };
}

export function validateKhatamGoalInput(input = {}) {
    const planType = String(input.planType || '').trim();
    const planMeta = KHATAM_PLAN_TYPES.find((p) => p.value === planType);
    if (!planMeta) {
        return { valid: false, message: 'Jenis rencana khatam tidak valid.' };
    }

    const totalUnits = planMeta.totalUnits !== null
        ? planMeta.totalUnits
        : normalizePositiveInt(input.totalUnits, { min: 1, max: 100000 });
    if (totalUnits === null) {
        return { valid: false, message: 'Total unit rencana kustom harus bilangan bulat minimal 1.' };
    }

    const rawUnitLabel = planMeta.totalUnits !== null
        ? planMeta.unitLabel
        : (typeof input.unitLabel === 'string' ? input.unitLabel.trim().slice(0, 24) : '');
    const unitLabel = rawUnitLabel || 'bagian';

    const completedUnits = normalizeNonNegativeInt(input.completedUnits ?? 0, { max: totalUnits });
    if (completedUnits === null) {
        return { valid: false, message: `Progres saat ini harus bilangan bulat antara 0 sampai ${totalUnits}.` };
    }

    const startDate = String(input.startDate || '').trim();
    const targetDate = String(input.targetDate || '').trim();
    if (!parseLocalDateKey(startDate) || !parseLocalDateKey(targetDate)) {
        return { valid: false, message: 'Tanggal mulai dan tanggal target harus berformat YYYY-MM-DD yang valid.' };
    }
    if (diffDaysBetweenKeys(startDate, targetDate) < 0) {
        return { valid: false, message: 'Tanggal target tidak boleh lebih awal dari tanggal mulai.' };
    }

    const label = typeof input.label === 'string' ? input.label.trim().slice(0, 80) : '';

    return {
        valid: true,
        value: {
            planType,
            unitLabel,
            totalUnits,
            completedUnits,
            startDate,
            targetDate,
            label,
        },
    };
}

export function computeDailyReadingSummary(goal, activities = [], todayKey = getLocalDateKey()) {
    if (!goal || !goal.active) {
        return {
            hasGoal: false,
            targetType: null,
            unitLabel: '',
            targetValue: 0,
            completedToday: 0,
            remainingToday: 0,
            percent: 0,
            reached: false,
        };
    }

    const targetType = goal.target_type;
    const targetValue = normalizePositiveInt(goal.target_value, { min: 1, max: TOTAL_QURAN_AYAHS }) ?? 1;

    const completedToday = activities.reduce((sum, event) => {
        if (event?.activity_type !== ACTIVITY_TYPES.readingLog) return sum;
        if (event?.local_date !== todayKey) return sum;
        if (event?.unit_type !== targetType) return sum;
        const amount = Number(event?.amount);
        return Number.isFinite(amount) && amount > 0 ? sum + amount : sum;
    }, 0);

    const remainingToday = Math.max(0, targetValue - completedToday);
    const reached = completedToday >= targetValue;
    const rawPercent = Math.round((completedToday / targetValue) * 100);
    const percent = reached ? 100 : Math.min(99, rawPercent);

    return {
        hasGoal: true,
        targetType,
        unitLabel: getReadingUnitLabel(targetType),
        targetValue,
        completedToday,
        remainingToday,
        percent,
        reached,
    };
}

export function computeKhatamSummary(goal, todayKey = getLocalDateKey()) {
    if (!goal || !goal.active) {
        return {
            hasGoal: false,
            planType: null,
            unitLabel: '',
            totalUnits: 0,
            completedUnits: 0,
            remainingUnits: 0,
            percent: 0,
            startDate: null,
            targetDate: null,
            daysRemaining: 0,
            recommendedPerDay: 0,
            isOverdue: false,
            isCompleted: false,
            formulaText: '',
        };
    }

    const totalUnits = Math.max(1, Number(goal.total_units) || 1);
    const rawCompleted = Number(goal.progress_state?.completed_units ?? 0);
    const completedUnits = Math.max(0, Math.min(totalUnits, Number.isFinite(rawCompleted) ? rawCompleted : 0));
    const remainingUnits = Math.max(0, totalUnits - completedUnits);
    const unitLabel = goal.unit_label || 'unit';

    const dayDiff = diffDaysBetweenKeys(todayKey, goal.target_date);
    const isCompleted = remainingUnits === 0;
    const isOverdue = !isCompleted && dayDiff < 0;
    const rawPercent = Math.round((completedUnits / totalUnits) * 100);
    const percent = isCompleted ? 100 : Math.min(99, rawPercent);
    // Inklusif hari ini jika tanggal target belum terlewati
    const daysRemaining = isCompleted ? 0 : Math.max(0, dayDiff + 1);
    const recommendedPerDay = isCompleted
        ? 0
        : (daysRemaining > 0 ? Math.ceil(remainingUnits / daysRemaining) : remainingUnits);

    let formulaText = '';
    if (isCompleted) {
        formulaText = `${completedUnits} dari ${totalUnits} ${unitLabel} selesai dicatat.`;
    } else if (isOverdue) {
        formulaText = `Sisa ${remainingUnits} ${unitLabel} melewati tanggal target (${goal.target_date}). Sesuaikan tanggal target bila diperlukan.`;
    } else {
        formulaText = `${remainingUnits} ${unitLabel} tersisa ÷ ${daysRemaining} hari = minimal ${recommendedPerDay} ${unitLabel}/hari (dibulatkan ke atas).`;
    }

    return {
        hasGoal: true,
        planType: goal.plan_type,
        unitLabel,
        totalUnits,
        completedUnits,
        remainingUnits,
        percent,
        startDate: goal.start_date,
        targetDate: goal.target_date,
        daysRemaining,
        recommendedPerDay,
        isOverdue,
        isCompleted,
        formulaText,
    };
}

export function computeLast7DaysSeries(activities = [], todayKey = getLocalDateKey()) {
    const byDate = new Map();

    for (const event of activities) {
        const key = event?.local_date;
        if (!key) continue;

        const bucket = byDate.get(key) || { repeats: 0, readingLogs: 0, totalEvents: 0 };
        bucket.totalEvents += 1;

        if (event.activity_type === ACTIVITY_TYPES.memorizationRepeat) {
            const amount = Number(event.amount);
            if (Number.isFinite(amount) && amount > 0) bucket.repeats += amount;
        } else if (event.activity_type === ACTIVITY_TYPES.readingLog) {
            bucket.readingLogs += 1;
        }

        byDate.set(key, bucket);
    }

    const series = [];
    for (let offset = -6; offset <= 0; offset += 1) {
        const dateKey = shiftLocalDateKey(todayKey, offset);
        const parsed = parseLocalDateKey(dateKey);
        const bucket = byDate.get(dateKey) || { repeats: 0, readingLogs: 0, totalEvents: 0 };

        series.push({
            dateKey,
            label: parsed ? WEEKDAY_SHORT_ID[parsed.weekday] : dateKey.slice(5),
            repeats: bucket.repeats,
            readingLogs: bucket.readingLogs,
            totalEvents: bucket.totalEvents,
        });
    }

    return series;
}

export function computeCurrentStreakDays(activities = [], todayKey = getLocalDateKey()) {
    const activeDates = new Set(
        activities
            .map((e) => e?.local_date)
            .filter((d) => typeof d === 'string' && parseLocalDateKey(d) !== null),
    );

    if (activeDates.size === 0) return 0;

    // Jika hari ini belum ada catatan, cek mulai kemarin agar tidak langsung memutus hitungan
    let cursor = activeDates.has(todayKey) ? todayKey : shiftLocalDateKey(todayKey, -1);
    if (!activeDates.has(cursor)) return 0;

    let streak = 0;
    while (activeDates.has(cursor)) {
        streak += 1;
        cursor = shiftLocalDateKey(cursor, -1);
    }

    return streak;
}

export function computeLocalStats(memorizationRecords = [], activities = [], todayKey = getLocalDateKey()) {
    const statusCounts = {
        belum: 0,
        sedang_dihafal: 0,
        murajaah: 0,
        hafal: 0,
    };

    let currentRecordRepeats = 0;

    for (const record of memorizationRecords) {
        const status = MEMORIZATION_STATUS_VALUES.includes(record?.status) ? record.status : 'belum';
        const repeats = Number(record?.repeat_count);
        const validRepeats = Number.isFinite(repeats) && repeats > 0 ? repeats : 0;
        currentRecordRepeats += validRepeats;

        if (status !== 'belum' || validRepeats > 0) {
            statusCounts[status] += 1;
        }
    }

    let loggedRepeatsTotal = 0;
    let todayRepeats = 0;
    let totalReadingLogs = 0;
    const activeDates = new Set();

    for (const event of activities) {
        if (event?.local_date && parseLocalDateKey(event.local_date) !== null) {
            activeDates.add(event.local_date);
        }

        if (event?.activity_type === ACTIVITY_TYPES.memorizationRepeat) {
            const amount = Number(event?.amount);
            if (Number.isFinite(amount) && amount > 0) {
                loggedRepeatsTotal += amount;
                if (event.local_date === todayKey) {
                    todayRepeats += amount;
                }
            }
        } else if (event?.activity_type === ACTIVITY_TYPES.readingLog) {
            totalReadingLogs += 1;
        }
    }

    const totalTrackedAyahs = statusCounts.sedang_dihafal + statusCounts.murajaah + statusCounts.hafal;
    const masteredOrReviewPercent = totalTrackedAyahs > 0
        ? Math.round(((statusCounts.hafal + statusCounts.murajaah * 0.5) / totalTrackedAyahs) * 100)
        : 0;

    return {
        statusCounts,
        totalTrackedAyahs,
        memorizedCount: statusCounts.hafal,
        reviewCount: statusCounts.murajaah,
        learningCount: statusCounts.sedang_dihafal,
        trackedCompletionPercent: Math.min(100, masteredOrReviewPercent),
        loggedRepeatsTotal,
        currentRecordRepeats,
        todayRepeats,
        totalReadingLogs,
        totalActivities: activities.length,
        activeDaysCount: activeDates.size,
        currentStreakDays: computeCurrentStreakDays(activities, todayKey),
        last7Days: computeLast7DaysSeries(activities, todayKey),
        disclaimer: 'Statistik dihitung hanya dari catatan Anda di perangkat ini; bukan penilaian tajwid, kefasihan bacaan, atau kemampuan hafalan.',
    };
}