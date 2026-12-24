const BULAN_ID = Object.freeze([
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
]);

const ALLOWED_YOUTUBE_HOSTS = new Set([
    'youtube.com',
    'www.youtube.com',
    'm.youtube.com',
    'youtu.be',
    'www.youtube-nocookie.com',
]);

const YOUTUBE_VIDEO_ID_RE = /^[A-Za-z0-9_-]{11}$/;

export function isSafeExternalHttpsUrl(value) {
    if (typeof value !== 'string') return false;
    const trimmed = value.trim();
    if (!trimmed.startsWith('https://')) return false;
    try {
        const parsed = new URL(trimmed);
        return parsed.protocol === 'https:';
    } catch {
        return false;
    }
}

export function isSafeMediaUrl(value) {
    if (typeof value !== 'string') return false;
    const trimmed = value.trim();
    if (trimmed === '') return false;
    if (trimmed.startsWith('/') && !trimmed.startsWith('//')) return true;
    return isSafeExternalHttpsUrl(trimmed);
}

/**
 * Validasi gambar raster artikel/thumbnail (tolak SVG, protocol-relative, dan userinfo URL).
 */
export function isSafeArticleImageUrl(value) {
    if (typeof value !== 'string') return false;
    const trimmed = value.trim();
    if (trimmed === '' || trimmed.startsWith('//')) return false;

    const cleanPath = trimmed.split('?')[0].split('#')[0].toLowerCase();
    if (cleanPath.endsWith('.svg')) return false;

    if (trimmed.startsWith('/')) {
        return true;
    }

    try {
        const parsed = new URL(trimmed);
        if (parsed.protocol !== 'https:' || parsed.username || parsed.password) {
            return false;
        }
        return true;
    } catch {
        return false;
    }
}

export function isValidYouTubeVideoId(value) {
    return typeof value === 'string' && YOUTUBE_VIDEO_ID_RE.test(value.trim());
}

/**
 * Ekstraksi ID video 11 karakter dari ID langsung atau URL resmi YouTube (HTTPS).
 */
export function extractYouTubeVideoId(value) {
    if (typeof value !== 'string') return null;
    const trimmed = value.trim();
    if (trimmed === '' || trimmed.length > 500) return null;

    if (YOUTUBE_VIDEO_ID_RE.test(trimmed)) {
        return trimmed;
    }

    try {
        const parsed = new URL(trimmed);
        if (parsed.protocol !== 'https:') return null;
        if (parsed.username || parsed.password || parsed.port) return null;

        const host = parsed.hostname.toLowerCase();
        if (!ALLOWED_YOUTUBE_HOSTS.has(host)) return null;

        if (host === 'youtu.be') {
            const m = parsed.pathname.match(/^\/([A-Za-z0-9_-]{11})$/);
            return m ? m[1] : null;
        }

        if (parsed.pathname === '/watch') {
            const v = parsed.searchParams.get('v');
            return v && YOUTUBE_VIDEO_ID_RE.test(v) ? v : null;
        }

        const m = parsed.pathname.match(/^\/(?:shorts|live|embed)\/([A-Za-z0-9_-]{11})\/?$/);
        return m ? m[1] : null;
    } catch {
        return null;
    }
}

export function getSafeYouTubeWatchUrl(videoIdOrUrl) {
    const id = extractYouTubeVideoId(videoIdOrUrl);
    return id ? `https://www.youtube.com/watch?v=${id}` : null;
}

export function getSafeYouTubeEmbedUrl(videoIdOrUrl) {
    const id = extractYouTubeVideoId(videoIdOrUrl);
    return id ? `https://www.youtube-nocookie.com/embed/${id}?rel=0` : null;
}

export function getSafeYouTubeThumbnailUrl(videoIdOrUrl) {
    const id = extractYouTubeVideoId(videoIdOrUrl);
    return id ? `https://i.ytimg.com/vi/${id}/hqdefault.jpg` : null;
}

export function isSafeDakwahPath(value) {
    if (typeof value !== 'string') return false;
    const trimmed = value.trim();
    return /^\/(kebaikan|dakwah)(\/[a-z0-9-]+)*\/?(\?.*)?$/.test(trimmed);
}

/**
 * Memformat string tanggal lokal (YYYY-MM-DD atau YYYY-MM-DDTHH:mm:ss)
 * tanpa melewati new Date() agar tidak bergeser oleh zona waktu perangkat.
 */
export function formatLocalIsoDate(isoString) {
    if (typeof isoString !== 'string') return '';
    const match = isoString.trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) return '';
    const year = Number(match[1]);
    const monthIndex = Number(match[2]) - 1;
    const day = Number(match[3]);
    if (monthIndex < 0 || monthIndex > 11 || day < 1 || day > 31) return '';
    return `${day} ${BULAN_ID[monthIndex]} ${year}`;
}

export function formatStudySchedule(startsAtIso, endsAtIso = null, timezone = 'WIB') {
    if (typeof startsAtIso !== 'string' || startsAtIso.trim() === '') return '';
    const startMatch = startsAtIso.trim().match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/);
    if (!startMatch) return formatLocalIsoDate(startsAtIso);

    const startDate = formatLocalIsoDate(startsAtIso);
    const startTime = `${startMatch[4]}:${startMatch[5]}`;
    const tz = typeof timezone === 'string' && timezone.trim() !== '' ? ` ${timezone.trim()}` : '';

    if (typeof endsAtIso === 'string' && endsAtIso.trim() !== '') {
        const endMatch = endsAtIso.trim().match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/);
        if (endMatch) {
            const sameDay = endMatch[1] === startMatch[1] && endMatch[2] === startMatch[2] && endMatch[3] === startMatch[3];
            const endTime = `${endMatch[4]}:${endMatch[5]}`;
            if (sameDay) {
                return `${startDate} · ${startTime}–${endTime}${tz}`;
            }
            return `${startDate} ${startTime} – ${formatLocalIsoDate(endsAtIso)} ${endTime}${tz}`;
        }
    }

    return `${startDate} · ${startTime}${tz}`;
}

export function getKindAppearance(type, contentKind) {
    if (type === 'video' || contentKind === 'video') {
        return {
            label: 'Video',
            badgeClass: 'bg-[#FDECEC] text-[#9E2A2B]',
            iconBoxClass: 'bg-[#FDECEC] text-[#9E2A2B]',
            icon: 'play',
        };
    }
    if (type === 'study_event' || contentKind === 'kajian') {
        return {
            label: 'Kajian',
            badgeClass: 'bg-[#E1F5EE] text-[#075B48]',
            iconBoxClass: 'bg-[#E1F5EE] text-[#075B48]',
            icon: 'calendar',
        };
    }
    if (type === 'hadith' || contentKind === 'hadis') {
        return {
            label: 'Hadis',
            badgeClass: 'bg-[#FDF3DC] text-[#7A5812]',
            iconBoxClass: 'bg-[#FDF3DC] text-[#7A5812]',
            icon: 'scroll',
        };
    }
    if (contentKind === 'sirah') {
        return {
            label: 'Sirah',
            badgeClass: 'bg-[#FDF3DC] text-[#7A5812]',
            iconBoxClass: 'bg-[#FDF3DC] text-[#7A5812]',
            icon: 'book',
        };
    }
    if (contentKind === 'edukasi') {
        return {
            label: 'Edukasi',
            badgeClass: 'bg-[#E6F4F3] text-[#087E78]',
            iconBoxClass: 'bg-[#E6F4F3] text-[#087E78]',
            icon: 'sparkles',
        };
    }
    return {
        label: 'Artikel',
        badgeClass: 'bg-[#E6F1FB] text-[#1D5488]',
        iconBoxClass: 'bg-[#E6F1FB] text-[#1D5488]',
        icon: 'file-text',
    };
}

export function buildAbsoluteDakwahUrl(relativeUrl) {
    if (typeof window === 'undefined') return '';
    if (!isSafeDakwahPath(relativeUrl)) return window.location.href;
    return `${window.location.origin}${relativeUrl}`;
}

/**
 * Web Share API dengan fallback Clipboard API.
 * Mengembalikan { ok, status: 'shared' | 'copied' | 'cancelled' | 'error' }.
 */
export async function shareOrCopyText({ title, text = '', url = '' }) {
    const shareUrl = typeof url === 'string' && url !== ''
        ? url
        : (typeof window !== 'undefined' ? window.location.href : '');

    if (typeof navigator !== 'undefined' && typeof navigator.share === 'function') {
        try {
            await navigator.share({ title, text, url: shareUrl });
            return { ok: true, status: 'shared' };
        } catch (err) {
            if (err?.name === 'AbortError') {
                return { ok: true, status: 'cancelled' };
            }
            // Jatuh ke fallback salin teks jika browser menolak native share
        }
    }

    const composed = [title, text, shareUrl].filter((part) => typeof part === 'string' && part.trim() !== '').join('\n\n');
    return copyTextToClipboard(composed);
}

export async function copyTextToClipboard(text) {
    if (typeof text !== 'string' || text === '') {
        return { ok: false, status: 'error' };
    }

    if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(text);
            return { ok: true, status: 'copied' };
        } catch {
            // Coba fallback execCommand di bawah
        }
    }

    if (typeof document !== 'undefined') {
        try {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.top = '-9999px';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            const ok = document.execCommand('copy');
            document.body.removeChild(area);
            return { ok, status: ok ? 'copied' : 'error' };
        } catch {
            return { ok: false, status: 'error' };
        }
    }

    return { ok: false, status: 'error' };
}

// Alias kompatibilitas untuk komponen yang memakai penamaan ringkas
export {
    isSafeArticleImageUrl as isSafeRasterMediaUrl,
    isValidYouTubeVideoId as isValidYouTubeId,
    getSafeYouTubeWatchUrl as toSafeYouTubeUrl,
    getSafeYouTubeThumbnailUrl as getYouTubeThumbnailUrl,
};
