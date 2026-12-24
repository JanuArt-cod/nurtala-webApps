export const TASBIH_TARGET_PRESETS = Object.freeze([33, 99, 100, 1000, 0]);
export const MAX_CUSTOM_TARGET = 99999;
export const MAX_SAVED_SESSIONS = 50;

/**
 * Daftar lafaz zikir umum (tanpa klaim nomor/derajat hadis yang belum direview editor).
 * Default mengacu pada tampilan 06-tasbih-mobile.webp (Allahu Akbar, target 100).
 */
export const ZIKIR_PRESETS = Object.freeze([
    {
        id: 'allahu-akbar',
        arabic: 'اللَّهُ أَكْبَرُ',
        transliteration: 'Allahu Akbar',
        meaning: 'Allah Maha Besar',
        defaultTarget: 100,
        sourceNote: 'Bacaan zikir umum',
    },
    {
        id: 'subhanallah',
        arabic: 'سُبْحَانَ اللَّهِ',
        transliteration: 'Subhanallah',
        meaning: 'Maha Suci Allah',
        defaultTarget: 33,
        sourceNote: 'Bacaan zikir umum',
    },
    {
        id: 'alhamdulillah',
        arabic: 'الْحَمْدُ لِلَّهِ',
        transliteration: 'Alhamdulillah',
        meaning: 'Segala puji bagi Allah',
        defaultTarget: 33,
        sourceNote: 'Bacaan zikir umum',
    },
    {
        id: 'tahlil',
        arabic: 'لَا إِلَهَ إِلَّا اللَّهُ',
        transliteration: 'La ilaha illallah',
        meaning: 'Tiada tuhan selain Allah',
        defaultTarget: 100,
        sourceNote: 'Bacaan zikir umum',
    },
    {
        id: 'istighfar',
        arabic: 'أَسْتَغْفِرُ اللَّهَ',
        transliteration: 'Astaghfirullah',
        meaning: 'Aku memohon ampun kepada Allah',
        defaultTarget: 33,
        sourceNote: 'Bacaan zikir umum',
    },
    {
        id: 'tasbih-bihamdihi',
        arabic: 'سُبْحَانَ اللَّهِ وَبِحَمْدِهِ',
        transliteration: 'Subhanallahi wa bihamdihi',
        meaning: 'Maha Suci Allah dan segala puji bagi-Nya',
        defaultTarget: 100,
        sourceNote: 'Bacaan zikir umum',
    },
    {
        id: 'hawqalah',
        arabic: 'لَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللَّهِ',
        transliteration: 'La hawla wa la quwwata illa billah',
        meaning: 'Tiada daya dan kekuatan melainkan dengan izin Allah',
        defaultTarget: 33,
        sourceNote: 'Bacaan zikir umum',
    },
]);

export const DEFAULT_PRESET_ID = 'allahu-akbar';
export const CUSTOM_PRESET_ID = 'custom';

export function findZikirPreset(id) {
    return ZIKIR_PRESETS.find((item) => item.id === id) || ZIKIR_PRESETS[0];
}

export function sanitizeText(value, maxLen = 120) {
    if (typeof value !== 'string') return '';
    return value.replace(/[\u0000-\u001F\u007F]/g, '').trim().slice(0, maxLen);
}

export function sanitizeCustomZikir(raw) {
    if (!raw || typeof raw !== 'object') return null;

    const transliteration = sanitizeText(raw.transliteration, 80);
    const arabic = sanitizeText(raw.arabic, 200);
    const meaning = sanitizeText(raw.meaning, 120);

    if (!transliteration && !arabic) {
        return null;
    }

    return {
        id: CUSTOM_PRESET_ID,
        arabic,
        transliteration: transliteration || 'Zikir Kustom',
        meaning: meaning || 'Bacaan pilihan pribadi',
        defaultTarget: clampTarget(raw.defaultTarget ?? 33),
        sourceNote: 'Zikir kustom (tersimpan di perangkat)',
    };
}

export function resolveActiveZikir(presetId, customZikir) {
    if (presetId === CUSTOM_PRESET_ID) {
        const sanitized = sanitizeCustomZikir(customZikir);
        if (sanitized) return sanitized;
    }
    return findZikirPreset(presetId);
}

export function clampTarget(value) {
    const parsed = Number(value);
    if (!Number.isFinite(parsed) || parsed <= 0) return 0; // 0 = Mode Bebas
    return Math.min(MAX_CUSTOM_TARGET, Math.max(1, Math.floor(parsed)));
}

export function clampNonNegativeInt(value, max = 9999999) {
    const parsed = Number(value);
    if (!Number.isFinite(parsed) || parsed <= 0) return 0;
    return Math.min(max, Math.floor(parsed));
}

export function formatCounter(value) {
    const n = clampNonNegativeInt(value);
    return n < 1000 ? String(n).padStart(3, '0') : String(n);
}

export function formatDuration(totalSeconds) {
    const secs = clampNonNegativeInt(totalSeconds, 864000);
    const hours = Math.floor(secs / 3600);
    const mins = Math.floor((secs % 3600) / 60);
    const rem = secs % 60;

    if (hours > 0) {
        return `${hours}:${String(mins).padStart(2, '0')}:${String(rem).padStart(2, '0')}`;
    }

    return `${String(mins).padStart(2, '0')}:${String(rem).padStart(2, '0')}`;
}

export function formatSessionTimestamp(isoString) {
    if (typeof isoString !== 'string' || !isoString) return 'Waktu tidak tersedia';
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) return 'Waktu tidak tersedia';

    try {
        return new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(date);
    } catch {
        return date.toLocaleString('id-ID');
    }
}

export function isVibrationSupported() {
    return typeof navigator !== 'undefined' && typeof navigator.vibrate === 'function';
}

export function triggerVibration(pattern = 20) {
    if (!isVibrationSupported()) return false;
    try {
        return Boolean(navigator.vibrate(pattern));
    } catch {
        return false;
    }
}
