import { onMounted, onUnmounted, ref } from 'vue';

export function useReducedMotion() {
    const prefersReduced = ref(false);
    let mq;

    const update = () => {
        prefersReduced.value = Boolean(mq?.matches);
    };

    onMounted(() => {
        if (typeof window === 'undefined' || !window.matchMedia) return;
        mq = window.matchMedia('(prefers-reduced-motion: reduce)');
        update();
        mq.addEventListener?.('change', update);
    });

    onUnmounted(() => {
        mq?.removeEventListener?.('change', update);
    });

    return { prefersReduced };
}