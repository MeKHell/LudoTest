import TextLink from '@/components/text-link';
import { useLang } from '@/hooks/useLang';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';
import { request } from '@/routes/password';
import { Head } from '@inertiajs/react';

export default function ForcedPasswordReset() {
    const { t } = useLang();

    return (
        <AuthLayout
            title={t('auth.forced_reset_title')}
            description={t('auth.forced_reset_description')}
        >
            <Head title={t('auth.forced_reset_title')} />

            <div className="space-y-6 text-center text-sm text-muted-foreground">
                <p>
                    {t('auth.forced_reset_missing_email')}{' '}
                    <TextLink href={request()}>
                        {t('auth.forced_reset_forgot')}
                    </TextLink>
                </p>

                <div className="space-x-1">
                    <span>{t('auth.forced_reset_return')}</span>
                    <TextLink href={login()}>
                        {t('auth.forced_reset_login')}
                    </TextLink>
                </div>
            </div>
        </AuthLayout>
    );
}
