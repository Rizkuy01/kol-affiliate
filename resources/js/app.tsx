import '@fontsource/instrument-sans/400.css';
import '@fontsource/instrument-sans/500.css';
import '@fontsource/instrument-sans/600.css';
import '@fontsource/instrument-sans/700.css';
import '@fontsource/red-hat-mono/400.css';
import '@fontsource/red-hat-mono/500.css';
import '@fontsource/red-hat-text/500.css';
import '@fontsource/red-hat-text/600.css';
import '@fontsource/red-hat-text/700.css';
import '../css/app.css';
import { initializeAppearance } from './hooks/use-appearance';

import { createInertiaApp } from '@inertiajs/react';
import { IconContext } from '@phosphor-icons/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';

declare global {
    const route: typeof routeFn;
}

const appName = import.meta.env.VITE_APP_NAME || 'KOL & Affiliate Management';

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);

        // Ukuran bawaan ikon Phosphor 1em terlalu kecil di samping teks 14px; kelas size-* tetap menimpa.
        root.render(
            <IconContext.Provider value={{ size: 20, weight: 'regular' }}>
                <App {...props} />
            </IconContext.Provider>,
        );
    },
    progress: {
        color: 'var(--color-primary)',
    },
});

initializeAppearance();
