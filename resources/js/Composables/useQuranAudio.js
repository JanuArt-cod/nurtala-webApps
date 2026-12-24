import { computed, onBeforeUnmount, ref, unref, watch } from 'vue';

function isValidHttpsUrl(value) {
    if (typeof value !== 'string' || !value.startsWith('https://')) return false;
    try {
        const parsed = new URL(value);
        return parsed.protocol === 'https:' && parsed.hostname !== '';
    } catch {
        return false;
    }
}

function normalizeTrack(fallbackId, raw) {
    if (!raw || typeof raw !== 'object') return null;
    const url = typeof raw.url === 'string' ? raw.url.trim() : '';
    if (!isValidHttpsUrl(url)) return null;

    const reciterId = String(raw.reciter_id ?? fallbackId ?? '').trim();
    if (!reciterId) return null;

    const labelVerified = Boolean(raw.label_verified);
    const verifiedLabel =
        labelVerified && typeof raw.reciter_label === 'string' && raw.reciter_label.trim() !== ''
            ? raw.reciter_label.trim()
            : null;

    return {
        reciterId,
        label: verifiedLabel ?? `Qari ${reciterId}`,
        labelVerified,
        url,
    };
}

function extractTracks(audioMap) {
    if (!audioMap || typeof audioMap !== 'object' || Array.isArray(audioMap)) return [];
    const list = [];
    for (const [id, raw] of Object.entries(audioMap)) {
        const track = normalizeTrack(id, raw);
        if (track) list.push(track);
    }
    return list.sort((a, b) => a.reciterId.localeCompare(b.reciterId, undefined, { numeric: true }));
}

export function useQuranAudio(detailRef, { initialReciterId = null, autoNext = ref(true), onVerseChange = null } = {}) {
    const selectedReciterId = ref(initialReciterId);
    const activeScope = ref(null); // 'verse' | 'surah' | null
    const activeAyahNumber = ref(null);
    const isVisible = ref(false);
    const isLoading = ref(false);
    const isPlaying = ref(false);
    const audioError = ref(null);
    const currentTime = ref(0);
    const duration = ref(0);

    let audioEl = null;
    let playToken = 0;

    const versesList = computed(() => (Array.isArray(detailRef.value?.verses) ? detailRef.value.verses : []));

    const availableReciters = computed(() => {
        const detail = detailRef.value;
        if (!detail) return [];

        const map = new Map();
        for (const t of extractTracks(detail.surah?.audio_full)) {
            map.set(t.reciterId, t);
        }
        for (const verse of versesList.value) {
            for (const t of extractTracks(verse?.audio)) {
                if (!map.has(t.reciterId)) map.set(t.reciterId, t);
            }
        }
        return Array.from(map.values()).sort((a, b) =>
            a.reciterId.localeCompare(b.reciterId, undefined, { numeric: true }),
        );
    });

    const hasFullAudio = computed(() => extractTracks(detailRef.value?.surah?.audio_full).length > 0);
    const hasAnyAudio = computed(() => {
        if (hasFullAudio.value) return true;
        return versesList.value.some((v) => extractTracks(v?.audio).length > 0);
    });

    const currentReciter = computed(() => {
        const list = availableReciters.value;
        if (!list.length) return null;
        return list.find((r) => r.reciterId === selectedReciterId.value) ?? list[0];
    });

    function hasActiveSrc() {
        return Boolean(audioEl && audioEl.getAttribute('src'));
    }

    function ensureAudioElement() {
        if (typeof window === 'undefined' || typeof Audio === 'undefined') return null;
        if (audioEl) return audioEl;

        audioEl = new Audio();
        audioEl.preload = 'none';

        audioEl.addEventListener('loadstart', () => {
            if (!hasActiveSrc()) return;
            isLoading.value = true;
            audioError.value = null;
        });
        audioEl.addEventListener('canplay', () => {
            if (!hasActiveSrc()) return;
            isLoading.value = false;
        });
        audioEl.addEventListener('playing', () => {
            if (!hasActiveSrc()) return;
            isLoading.value = false;
            isPlaying.value = true;
            audioError.value = null;
        });
        audioEl.addEventListener('pause', () => {
            isPlaying.value = false;
        });
        audioEl.addEventListener('timeupdate', () => {
            if (!hasActiveSrc()) return;
            currentTime.value = Number.isFinite(audioEl.currentTime) ? audioEl.currentTime : 0;
        });
        audioEl.addEventListener('durationchange', () => {
            if (!hasActiveSrc()) return;
            duration.value = Number.isFinite(audioEl.duration) ? audioEl.duration : 0;
        });
        audioEl.addEventListener('ended', handleEnded);
        audioEl.addEventListener('error', () => {
            if (!isVisible.value || !hasActiveSrc()) return;
            isLoading.value = false;
            isPlaying.value = false;
            audioError.value = 'Audio tidak dapat diputar. Periksa koneksi internet Anda lalu coba kembali.';
        });

        return audioEl;
    }

    function resetAudioElement() {
        playToken += 1;
        if (audioEl) {
            audioEl.pause();
            audioEl.removeAttribute('src');
            audioEl.load();
        }
        isPlaying.value = false;
        isLoading.value = false;
        currentTime.value = 0;
        duration.value = 0;
    }

    function getTrackUrlForVerse(ayahNumber, reciterId) {
        const verse = versesList.value.find((v) => Number(v.ayah_number) === Number(ayahNumber));
        if (!verse) return null;
        const tracks = extractTracks(verse.audio);
        return tracks.find((t) => t.reciterId === reciterId)?.url ?? null;
    }

    function getTrackUrlForFullSurah(reciterId) {
        const tracks = extractTracks(detailRef.value?.surah?.audio_full);
        return tracks.find((t) => t.reciterId === reciterId)?.url ?? null;
    }

    async function startUrl(url) {
        const el = ensureAudioElement();
        if (!el) {
            audioError.value = 'Pemutar audio tidak didukung di browser ini.';
            return;
        }

        const token = ++playToken;
        audioError.value = null;
        currentTime.value = 0;
        duration.value = 0;
        isLoading.value = true;
        isVisible.value = true;

        if (el.getAttribute('src') !== url) {
            el.src = url;
        }

        try {
            await el.play();
        } catch (err) {
            if (token !== playToken || err?.name === 'AbortError') return;
            isLoading.value = false;
            isPlaying.value = false;
            audioError.value = 'Pemutaran audio memerlukan interaksi atau sedang terputus.';
        }
    }

    async function playVerse(ayahNumber) {
        const reciterId = currentReciter.value?.reciterId;
        if (!reciterId) return;

        if (activeScope.value === 'verse' && Number(activeAyahNumber.value) === Number(ayahNumber) && hasActiveSrc()) {
            await togglePlayPause();
            return;
        }

        const url = getTrackUrlForVerse(ayahNumber, reciterId);
        activeScope.value = 'verse';
        activeAyahNumber.value = Number(ayahNumber);
        if (typeof onVerseChange === 'function') {
            onVerseChange(Number(ayahNumber));
        }

        if (!url) {
            resetAudioElement();
            isVisible.value = true;
            audioError.value = 'Audio untuk ayat ini belum tersedia pada qari terpilih.';
            return;
        }

        await startUrl(url);
    }

    async function playFullSurah() {
        const reciterId = currentReciter.value?.reciterId;
        if (!reciterId) return;

        if (activeScope.value === 'surah' && hasActiveSrc()) {
            await togglePlayPause();
            return;
        }

        const url = getTrackUrlForFullSurah(reciterId);
        activeScope.value = 'surah';
        activeAyahNumber.value = null;

        if (!url) {
            resetAudioElement();
            isVisible.value = true;
            audioError.value = 'Audio surat penuh belum tersedia pada qari terpilih.';
            return;
        }

        await startUrl(url);
    }

    async function togglePlayPause() {
        const el = audioEl;
        if (!el || !hasActiveSrc()) return;
        if (el.paused) {
            const token = ++playToken;
            try {
                audioError.value = null;
                await el.play();
            } catch (err) {
                if (token !== playToken || err?.name === 'AbortError') return;
                audioError.value = 'Pemutaran audio gagal dilanjutkan.';
            }
        } else {
            playToken += 1;
            el.pause();
        }
    }

    function seekTo(seconds) {
        if (!audioEl || !hasActiveSrc() || !Number.isFinite(seconds)) return;
        const max = Number.isFinite(duration.value) && duration.value > 0 ? duration.value : seconds;
        audioEl.currentTime = Math.max(0, Math.min(seconds, max));
        currentTime.value = audioEl.currentTime;
    }

    function findVerseIndex(ayahNumber) {
        return versesList.value.findIndex((v) => Number(v.ayah_number) === Number(ayahNumber));
    }

    async function playPrevVerse() {
        if (activeScope.value !== 'verse' || activeAyahNumber.value === null) return;
        const idx = findVerseIndex(activeAyahNumber.value);
        if (idx > 0) {
            await playVerse(Number(versesList.value[idx - 1].ayah_number));
        }
    }

    async function playNextVerse() {
        if (activeScope.value !== 'verse' || activeAyahNumber.value === null) return;
        const idx = findVerseIndex(activeAyahNumber.value);
        if (idx >= 0 && idx + 1 < versesList.value.length) {
            await playVerse(Number(versesList.value[idx + 1].ayah_number));
        }
    }

    async function handleEnded() {
        isPlaying.value = false;
        isLoading.value = false;

        if (activeScope.value === 'verse' && Boolean(unref(autoNext)) && activeAyahNumber.value !== null) {
            const idx = findVerseIndex(activeAyahNumber.value);
            if (idx >= 0 && idx + 1 < versesList.value.length) {
                await playVerse(Number(versesList.value[idx + 1].ayah_number));
            }
        }
    }

    async function setReciter(reciterId) {
        const cleanId = typeof reciterId === 'string' ? reciterId.trim() : String(reciterId ?? '').trim();
        if (!cleanId) return;

        selectedReciterId.value = cleanId;
        if (!isVisible.value) return;

        let url = null;
        if (activeScope.value === 'surah') {
            url = getTrackUrlForFullSurah(cleanId);
        } else if (activeScope.value === 'verse' && activeAyahNumber.value !== null) {
            url = getTrackUrlForVerse(activeAyahNumber.value, cleanId);
        }

        if (url) {
            await startUrl(url);
            return;
        }

        resetAudioElement();
        audioError.value = activeScope.value === 'surah'
            ? 'Audio surat penuh belum tersedia pada qari terpilih.'
            : 'Audio untuk ayat ini belum tersedia pada qari terpilih.';
    }

    function stopAndClose() {
        resetAudioElement();
        activeScope.value = null;
        activeAyahNumber.value = null;
        audioError.value = null;
        isVisible.value = false;
    }

    watch(
        availableReciters,
        (list) => {
            if (!list.length) {
                selectedReciterId.value = null;
                return;
            }
            if (!selectedReciterId.value || !list.some((r) => r.reciterId === selectedReciterId.value)) {
                selectedReciterId.value = list[0].reciterId;
            }
        },
        { immediate: true },
    );

    watch(
        () => detailRef.value?.surah?.number,
        () => {
            stopAndClose();
        },
    );

    onBeforeUnmount(() => {
        stopAndClose();
        audioEl = null;
    });

    return {
        availableReciters,
        selectedReciterId,
        currentReciter,
        hasFullAudio,
        hasAnyAudio,
        activeScope,
        activeAyahNumber,
        isVisible,
        isLoading,
        isPlaying,
        audioError,
        currentTime,
        duration,
        playVerse,
        playFullSurah,
        togglePlayPause,
        seekTo,
        playPrevVerse,
        playNextVerse,
        setReciter,
        stopAndClose,
    };
}