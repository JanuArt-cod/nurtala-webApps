export const WORSHIP_ENDPOINTS = Object.freeze({
    prayerProvinces: '/ibadah/wilayah/provinsi',
    prayerRegencies: '/ibadah/wilayah/kabkota',
    prayerSchedule: '/ibadah/jadwal-salat',
    imsakiyahProvinces: '/ibadah/imsakiyah/provinsi',
    imsakiyahRegencies: '/ibadah/imsakiyah/kabkota',
    imsakiyah: '/ibadah/imsakiyah',
    duas: '/ibadah/doa',
});

export const MONTH_OPTIONS_ID = Object.freeze([
    { value: 1, label: 'Januari' },
    { value: 2, label: 'Februari' },
    { value: 3, label: 'Maret' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mei' },
    { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' },
    { value: 8, label: 'Agustus' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Desember' },
]);

export const PRIMARY_PRAYER_FIELDS = Object.freeze([
    { key: 'imsak', label: 'Imsak', hint: 'Batas bersiap sebelum Subuh' },
    { key: 'subuh', label: 'Subuh', hint: null },
    { key: 'dzuhur', label: 'Dzuhur', hint: null },
    { key: 'ashar', label: 'Ashar', hint: null },
    { key: 'maghrib', label: 'Maghrib', hint: null },
    { key: 'isya', label: 'Isya', hint: null },
]);

export const SECONDARY_PRAYER_FIELDS = Object.freeze([
    { key: 'terbit', label: 'Terbit' },
    { key: 'dhuha', label: 'Dhuha' },
]);

export const HIJRI_OFFSET_OPTIONS = Object.freeze([-2, -1, 0, 1, 2]);

function pad2(num) {
    return String(num).padStart(2, '0');
}

export function getLocalDateKey(date = new Date()) {
    const d = date instanceof Date ? date : new Date(date);
    if (Number.isNaN(d.getTime())) {
        return getLocalDateKey(new Date());
    }
    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
}

export function parseIsoDateKey(dateKey) {
    if (typeof dateKey !== 'string') return null;
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateKey);
    if (!match) return null;

    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);
    const date = new Date(year, month - 1, day);

    if (
        Number.isNaN(date.getTime()) ||
        date.getFullYear() !== year ||
        date.getMonth() !== month - 1 ||
        date.getDate() !== day
    ) {
        return null;
    }

    return date;
}

export function formatIndonesianDate(input) {
    const date = typeof input === 'string' ? parseIsoDateKey(input) : input;
    if (!(date instanceof Date) || Number.isNaN(date.getTime())) {
        return typeof input === 'string' ? input : '';
    }

    try {
        return new Intl.DateTimeFormat('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(date);
    } catch {
        const monthLabel = MONTH_OPTIONS_ID[date.getMonth()]?.label ?? String(date.getMonth() + 1);
        return `${date.getDate()} ${monthLabel} ${date.getFullYear()}`;
    }
}

export function formatRetrievedAt(isoString) {
    if (typeof isoString !== 'string' || !isoString.trim()) return '';
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) return '';

    try {
        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    } catch {
        return '';
    }
}

export function clampHijriOffset(value) {
    const num = Number(value);
    if (!Number.isFinite(num)) return 0;
    const rounded = Math.trunc(num);
    if (rounded < -2) return -2;
    if (rounded > 2) return 2;
    return rounded;
}

/**
 * Menghitung perkiraan tanggal Hijriah menggunakan kalender Intl browser.
 * Memeriksa resolvedOptions().calendar agar tidak menampilkan tanggal Masehi
 * sebagai Hijriah pada browser yang belum mendukung kalender Islam.
 */
export function formatEstimatedHijriDate(baseDate = new Date(), offsetDays = 0) {
    const date = baseDate instanceof Date ? new Date(baseDate.getTime()) : new Date(baseDate);
    if (Number.isNaN(date.getTime())) return null;

    const safeOffset = clampHijriOffset(offsetDays);
    date.setDate(date.getDate() + safeOffset);

    const locales = ['id-ID-u-ca-islamic-umalqura', 'id-ID-u-ca-islamic'];

    for (const locale of locales) {
        try {
            const formatter = new Intl.DateTimeFormat(locale, {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            });
            const resolvedCalendar = formatter.resolvedOptions?.().calendar || '';
            if (!resolvedCalendar.startsWith('islamic')) {
                continue;
            }

            const formatted = formatter.format(date).replace(/\s+(AH|H)$/i, '').trim();
            if (!formatted) continue;

            return {
                formatted: `${formatted} H`,
                calendarMethod: resolvedCalendar === 'islamic-umalqura' ? 'Ummul Qura' : 'Kalender Islam',
                offsetDays: safeOffset,
            };
        } catch {
            // Lanjut ke kandidat locale berikutnya
        }
    }

    return null;
}

export function parseTimeToSeconds(hhmm) {
    if (typeof hhmm !== 'string') return null;
    const match = /^([01]\d|2[0-3]):([0-5]\d)$/.exec(hhmm.trim());
    if (!match) return null;
    return Number(match[1]) * 3600 + Number(match[2]) * 60;
}

export function formatCountdown(totalSeconds) {
    const safe = Math.max(0, Math.floor(Number(totalSeconds) || 0));
    const hours = Math.floor(safe / 3600);
    const minutes = Math.floor((safe % 3600) / 60);
    const seconds = safe % 60;
    return `${pad2(hours)}:${pad2(minutes)}:${pad2(seconds)}`;
}

/**
 * Menentukan jadwal berikutnya dan sisa waktu terhadap jam perangkat pengguna.
 * Bila seluruh waktu hari ini sudah berlalu, hanya memakai data hari esok bila
 * benar-benar tersedia pada array `days` bulan aktif (tanpa mengarang angka).
 */
export function resolveNextPrayerState(days, now = new Date()) {
    if (!Array.isArray(days) || days.length === 0) {
        return {
            status: 'unavailable',
            activeKey: null,
            label: null,
            time: null,
            isTomorrow: false,
            remainingSeconds: null,
        };
    }

    const todayKey = getLocalDateKey(now);
    const todayIndex = days.findIndex((item) => item?.date === todayKey);
    if (todayIndex === -1) {
        return {
            status: 'not_today',
            activeKey: null,
            label: null,
            time: null,
            isTomorrow: false,
            remainingSeconds: null,
        };
    }

    const today = days[todayIndex];
    const nowSeconds = now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds();

    for (const field of PRIMARY_PRAYER_FIELDS) {
        const targetSeconds = parseTimeToSeconds(today?.[field.key]);
        if (targetSeconds !== null && targetSeconds > nowSeconds) {
            return {
                status: 'upcoming',
                activeKey: field.key,
                label: field.label,
                time: today[field.key],
                isTomorrow: false,
                remainingSeconds: targetSeconds - nowSeconds,
            };
        }
    }

    const tomorrowDate = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
    const tomorrowKey = getLocalDateKey(tomorrowDate);
    const tomorrow = days.find((item) => item?.date === tomorrowKey);

    if (tomorrow) {
        const tomorrowImsakSeconds = parseTimeToSeconds(tomorrow.imsak);
        if (tomorrowImsakSeconds !== null) {
            return {
                status: 'tomorrow',
                activeKey: null,
                label: 'Imsak (Besok)',
                time: tomorrow.imsak,
                isTomorrow: true,
                remainingSeconds: 86400 - nowSeconds + tomorrowImsakSeconds,
            };
        }
    }

    return {
        status: 'all_passed',
        activeKey: null,
        label: null,
        time: null,
        isTomorrow: false,
        remainingSeconds: null,
    };
}

export function buildYearOptions(currentYear = new Date().getFullYear()) {
    const start = Math.max(1970, currentYear - 2);
    const end = Math.min(2100, currentYear + 3);
    const years = [];
    for (let y = start; y <= end; y += 1) {
        years.push(y);
    }
    return years;
}

export function getMonthAdjacent(month, year, delta) {
    const date = new Date(year, month - 1 + delta, 1);
    const nextYear = date.getFullYear();
    if (nextYear < 1970 || nextYear > 2100) {
        return null;
    }
    return {
        month: date.getMonth() + 1,
        year: nextYear,
    };
}

/**
 * Helper permintaan data ke rute internal Ibadah Harian dengan penanganan
 * pembatalan permintaan lama, batas waktu tunggu, dan error ramah pengguna.
 */
export async function fetchWorshipData(path, params = {}, { signal } = {}) {
    const query = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (value !== null && value !== undefined && String(value).trim() !== '') {
            query.set(key, String(value).trim());
        }
    });

    const url = query.toString() ? `${path}?${query.toString()}` : path;

    let response;
    try {
        response = await fetch(url, {
            method: 'GET',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            signal,
        });
    } catch (err) {
        if (err?.name === 'AbortError') {
            return { aborted: true, ok: false, data: null, error: null };
        }
        return {
            aborted: false,
            ok: false,
            data: null,
            error: {
                message: 'Tidak dapat terhubung saat ini. Periksa koneksi internet Anda lalu coba lagi.',
                retryable: true,
                retryAfterSeconds: null,
                status: 0,
            },
        };
    }

    const body = await response.json().catch(() => null);

    if (!response.ok || body?.status !== 'ok' || !body?.data) {
        const retryHeader = Number.parseInt(response.headers.get('Retry-After') || '', 10);
        const retryFromBody = Number.isInteger(body?.retry_after_seconds) ? body.retry_after_seconds : null;
        const retryAfterSeconds =
            retryFromBody !== null && retryFromBody > 0
                ? retryFromBody
                : Number.isFinite(retryHeader) && retryHeader > 0
                  ? retryHeader
                  : null;

        return {
            aborted: false,
            ok: false,
            data: null,
            error: {
                message:
                    typeof body?.message === 'string' && body.message.trim() !== ''
                        ? body.message
                        : 'Data belum dapat dimuat saat ini. Silakan coba kembali.',
                retryable: body?.retryable !== false,
                retryAfterSeconds,
                status: response.status,
            },
        };
    }

    return {
        aborted: false,
        ok: true,
        data: body.data,
        error: null,
    };
}