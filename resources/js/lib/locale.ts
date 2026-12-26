import { router } from '@inertiajs/react';

const STORAGE_KEY = 'locale';
const COOKIE_MAX_AGE = 60 * 60 * 24 * 365;

let headerAttached = false;
let recoveringLocale = false;

function canUseDom(): boolean {
    return typeof window !== 'undefined';
}

export function readStoredLocale(): string | null {
    if (!canUseDom()) {
        return null;
    }

    const stored = window.localStorage.getItem(STORAGE_KEY);

    return stored && stored.length > 0 ? stored : null;
}

export function storeLocale(lang: string): void {
    if (!canUseDom()) {
        return;
    }

    window.localStorage.setItem(STORAGE_KEY, lang);

    const secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `locale=${encodeURIComponent(lang)}; path=/; max-age=${COOKIE_MAX_AGE}; SameSite=Lax${secure}`;
}

export function seedStoredLocale(locale: string | undefined): void {
    if (!canUseDom() || !locale || readStoredLocale()) {
        return;
    }

    window.localStorage.setItem(STORAGE_KEY, locale);
}

export function localeRequestHeaders(): Record<string, string> {
    const locale = readStoredLocale();

    return locale ? { 'X-Locale': locale } : {};
}

export function attachLocaleHeader(): void {
    if (headerAttached) {
        return;
    }

    headerAttached = true;

    router.on('before', (event) => {
        const locale = readStoredLocale();

        if (!locale) {
            return;
        }

        event.detail.visit.headers['X-Locale'] = locale;
    });

    router.on('success', (event) => {
        const stored = readStoredLocale();
        const pageLocale = event.detail.page.props.locale;

        if (
            recoveringLocale ||
            !stored ||
            typeof pageLocale !== 'string' ||
            stored === pageLocale
        ) {
            return;
        }

        recoveringLocale = true;
        router.flushAll();
        router.reload({
            onFinish: () => {
                recoveringLocale = false;
            },
        });
    });
}
