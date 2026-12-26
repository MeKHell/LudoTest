import '../css/app.css';

import { BreadCrumbProvider } from '@/hooks/useBreadcrumbs';
import { createInertiaApp } from '@inertiajs/react';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { initializeTheme } from './hooks/use-appearance';
import { attachLocaleHeader, seedStoredLocale } from './lib/locale';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

attachLocaleHeader();

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob<() => never>('./pages/**/*.tsx');
        return pages[`./pages/${name}.tsx`]() ?? pages[`./pages/404.tsx`]();
    },
    setup({ el, App, props }) {
        seedStoredLocale(
            typeof props.initialPage.props.locale === 'string'
                ? props.initialPage.props.locale
                : undefined,
        );

        const root = createRoot(el);

        root.render(
            <StrictMode>
                <BreadCrumbProvider>
                    <App {...props} />
                </BreadCrumbProvider>
            </StrictMode>,
        );
    },
    progress: {
        color: '#4B5563',
    },
    defaults: {
        form: {
            recentlySuccessfulDuration: 4000,
        },
    },
});

// This will set light / dark mode on load...
initializeTheme();
