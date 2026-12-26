import { update } from '@/actions/App/Http/Controllers/SetLang';
import { useLang } from '@/hooks/useLang';
import { router } from '@inertiajs/react';
import { Button } from './ui/button';

export function LanguageSelector() {
    const { locale, languages } = useLang();

    return (
        <div className="flex">
            {languages.map((lang) => (
                <Button
                    key={lang}
                    type="button"
                    variant={lang === locale ? 'secondary' : 'outline'}
                    onClick={() => {
                        if (lang !== locale) {
                            router.post(update(), { lang });
                        }
                    }}
                    className="mr-1"
                >
                    {lang.toLocaleUpperCase()}
                </Button>
            ))}
        </div>
    );
}
