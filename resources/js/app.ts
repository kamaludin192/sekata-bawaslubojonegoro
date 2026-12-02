import { createApp, h, type DefineComponent } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { purgeLegacyClientStorage } from '@/lib/storageCleanup';
import { initializeDarkMode } from '@/Composables/useDarkMode';

purgeLegacyClientStorage();
initializeDarkMode();

const appName = import.meta.env.VITE_APP_NAME || 'SEKATA';

createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#881337',
    },
});
