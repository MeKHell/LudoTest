import { update } from '@/actions/App/Http/Controllers/SetLang';
import { useLang } from '@/hooks/useLang';
import { storeLocale } from '@/lib/locale';
import { router } from '@inertiajs/react';
import { Button } from './ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from './ui/select';

const languageNames: Record<string, string> = {
    de: 'Deutsch',
    fr: 'Français',
    en: 'English',
    it: 'Italiano',
};

function chooseLanguage(lang: string, locale: string): void {
    if (lang === locale) {
        return;
    }

    storeLocale(lang);
    router.flushAll();
    router.post(update(), { lang });
}

export function LanguageSelector({
    variant = 'buttons',
}: {
    variant?: 'buttons' | 'dropdown';
}) {
    const { locale, languages, t } = useLang();

    if (variant === 'dropdown') {
        return (
            <Select
                value={locale}
                onValueChange={(lang) => chooseLanguage(lang, locale)}
            >
                <SelectTrigger
                    className="w-auto min-w-32"
                    aria-label={t('auth.language')}
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent align="end">
                    {languages.map((lang) => (
                        <SelectItem key={lang} value={lang}>
                            {languageNames[lang] ?? lang.toLocaleUpperCase()}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        );
    }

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
