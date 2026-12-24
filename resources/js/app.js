import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { registerServiceWorker } from '@/Services/pwa/registerSw';
import { initAutoMotion } from '@/Services/motion/autoMotion';

const appName = 'NURTALA';

createInertiaApp({
  title: (title) => (title ? title : `${appName} — Platform Digital Islami`),
  resolve: (name) =>
    resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el);
  },
  progress: false,
});

registerServiceWorker();
initAutoMotion();