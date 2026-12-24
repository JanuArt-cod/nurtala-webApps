<script setup>
import { computed } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';

const props = defineProps({
    verse: { type: Object, required: true },
    isHighlighted: { type: Boolean, default: false },
    isPlaying: { type: Boolean, default: false },
    isBookmarked: { type: Boolean, default: false },
    isLastRead: { type: Boolean, default: false },
    showTransliteration: { type: Boolean, default: true },
    showTranslation: { type: Boolean, default: true },
    arabicScale: { type: String, default: 'md' },
    canPlayAudio: { type: Boolean, default: false },
    canViewTafsir: { type: Boolean, default: false },
});

const emit = defineEmits(['play', 'bookmark', 'mark-last-read', 'open-tafsir']);

const arabicSizeClass = computed(() => {
    if (props.arabicScale === 'sm') return 'text-[1.45rem] sm:text-[1.6rem]';
    if (props.arabicScale === 'lg') return 'text-[2.1rem] sm:text-[2.35rem]';
    return 'text-[1.75rem] sm:text-[1.95rem]';
});
</script>

<template>
    <article
        :id="`ayat-${verse.ayah_number}`"
        class="nurtala-card rounded-[1.375rem] p-4 sm:p-5 border transition-colors"
        :class="
            isHighlighted
                ? 'bg-[#F2F8F5] border-[#075B48]/40 shadow-[var(--shadow-card-hover)]'
                : 'bg-white border-black/5 shadow-[var(--shadow-card)]'
        "
    >
        <header class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-4 border-b border-black/6">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span
                    class="inline-flex items-center justify-center min-w-[2.5rem] h-8 px-2.5 rounded-full text-xs font-bold tabular-nums"
                    :class="isHighlighted ? 'bg-[#075B48] text-[#F8F8F3]' : 'bg-[#E7EFE9] text-[#075B48]'"
                >
                    {{ verse.surah_number }}:{{ verse.ayah_number }}
                </span>

                <span
                    v-if="isLastRead"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#FDF3DC] text-[#7A5812]"
                >
                    <AppIcon name="check" :size="12" />
                    Terakhir dibaca
                </span>
            </div>

            <div class="flex items-center gap-1">
                <button
                    v-if="canPlayAudio"
                    type="button"
                    class="w-8 h-8 rounded-full grid place-items-center transition-colors"
                    :class="
                        isPlaying
                            ? 'bg-[#075B48] text-[#D6AD55]'
                            : 'text-[#55645C] hover:bg-[#E7EFE9] hover:text-[#075B48]'
                    "
                    :aria-label="isPlaying ? `Jeda audio ayat ${verse.ayah_number}` : `Putar audio ayat ${verse.ayah_number}`"
                    @click="emit('play', verse.ayah_number)"
                >
                    <AppIcon :name="isPlaying ? 'pause' : 'play'" :size="16" />
                </button>

                <button
                    type="button"
                    class="w-8 h-8 rounded-full grid place-items-center transition-colors"
                    :class="
                        isBookmarked
                            ? 'bg-[#FDF3DC] text-[#7A5812]'
                            : 'text-[#55645C] hover:bg-[#E7EFE9] hover:text-[#075B48]'
                    "
                    :aria-pressed="isBookmarked"
                    :aria-label="isBookmarked ? `Hapus bookmark ayat ${verse.ayah_number}` : `Simpan bookmark ayat ${verse.ayah_number}`"
                    @click="emit('bookmark', verse.ayah_number)"
                >
                    <AppIcon :name="isBookmarked ? 'bookmark-filled' : 'bookmark'" :size="16" />
                </button>

                <button
                    type="button"
                    class="px-2.5 h-8 rounded-full text-[11px] font-semibold transition-colors whitespace-nowrap"
                    :class="
                        isLastRead
                            ? 'bg-[#E1F5EE] text-[#075B48]'
                            : 'text-[#55645C] hover:bg-[#E7EFE9] hover:text-[#075B48]'
                    "
                    :aria-label="`Tandai ayat ${verse.ayah_number} sebagai terakhir dibaca`"
                    @click="emit('mark-last-read', verse.ayah_number)"
                >
                    Tandai
                </button>

                <button
                    v-if="canViewTafsir"
                    type="button"
                    class="px-2.5 h-8 rounded-full text-[11px] font-semibold text-[#075B48] bg-[#E7EFE9] hover:bg-[#d7e6dc] transition-colors whitespace-nowrap"
                    :aria-label="`Lihat tafsir ayat ${verse.ayah_number}`"
                    @click="emit('open-tafsir', verse.ayah_number)"
                >
                    Tafsir
                </button>
            </div>
        </header>

        <!-- Teks Arab dirender verbatim sebagai text node RTL tanpa mutasi string -->
        <p
            class="arabic-text text-[#142E2A] leading-[2.2] mb-4"
            :class="arabicSizeClass"
            dir="rtl"
            lang="ar"
        >
            {{ verse.arabic_text }}
        </p>

        <div class="space-y-2">
            <p
                v-if="showTransliteration && verse.transliteration"
                class="text-sm italic text-[#075B48]/90 leading-relaxed"
            >
                {{ verse.transliteration }}
            </p>
            <p
                v-if="showTranslation && verse.translation_id"
                class="text-sm sm:text-[0.95rem] text-[#25312B] leading-relaxed"
            >
                {{ verse.translation_id }}
            </p>
        </div>
    </article>
</template>