import { update } from '@/actions/App/Http/Controllers/SetLang';
import { useLang } from '@/hooks/useLang';
import { storeLocale } from '@/lib/locale';
import { router } from '@inertiajs/react';
import { Button } from './ui/button';

function chooseLanguage(lang: string, locale: string): void {
    if (lang === locale) {
        return;
    }

    storeLocale(lang);
    router.flushAll();
    router.post(update(), { lang });
}

export function LanguageSelector() {
    const { locale, languages } = useLang();

    return (
        <div className="flex">
            {languages.map((lang) => (
                <Button
                    key={lang}
                    type="button"
                    variant={lang === locale ? 'secondary' : 'outline'}
                    onClick={() => chooseLanguage(lang, locale)}
                    className="mr-1"
                >
                    {lang.toLocaleUpperCase()}
                </Button>
            ))}
        </div>
    );
}
