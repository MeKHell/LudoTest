import TextLink from '@/components/text-link';
import { useLang } from '@/hooks/useLang';
import AuthLayout from '@/layouts/auth-layout';
import { logout } from '@/routes';
import { Head } from '@inertiajs/react';

export default function VerifyEmail({ status }: { status?: string }) {
    const { t } = useLang();

    return (
        <AuthLayout
            title={t('auth.verify_title')}
            description={t('auth.verify_description')}
        >
            <Head title={t('auth.verify_head')} />

            {status === 'verification-link-sent' && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {t('auth.verification_sent')}
                </div>
            )}

            <div className="space-y-6 text-center">
                <TextLink href={logout()} className="mx-auto block text-sm">
                    {t('auth.log_out')}
                </TextLink>
            </div>
        </AuthLayout>
    );
}
