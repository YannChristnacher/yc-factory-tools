import { createInertiaApp } from '@inertiajs/vue3';
import ui from '@nuxt/ui/vue-plugin';
import type { DefineComponent } from 'vue';
import AppLayout from '@/modules/core/Layouts/AppLayout.vue';
import AuthLayout from '@/modules/core/Layouts/AuthLayout.vue';
import RootLayout from '@/modules/core/Layouts/RootLayout.vue';
import { isAuthUrl } from '@/modules/core/Services/layout.service';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const pages = import.meta.glob<{ default: DefineComponent }>(
    './modules/*/Pages/**/*.vue',
);

void createInertiaApp({
    // Page names are paths relative to resources/js, e.g. "modules/_example/Pages/Index".
    resolve: async (name) => {
        const page = pages[`./${name}.vue`];

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return (await page()).default;
    },
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (_name, page) => [
        RootLayout,
        isAuthUrl(page.url) ? AuthLayout : AppLayout,
    ],
    withApp: (app) => {
        app.use(ui);
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#394053',
    },
});
