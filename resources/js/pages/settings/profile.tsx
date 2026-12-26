import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { type SharedData } from '@/types';
import { Transition } from '@headlessui/react';
import { Form, Head, usePage } from '@inertiajs/react';

import DeleteUser from '@/components/delete-user';
import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useLang } from '@/hooks/useLang';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { edit } from '@/routes/profile';

export default function Profile({
    mustVerifyEmail,
    status,
    registrationTokens,
}: {
    mustVerifyEmail: boolean;
    status?: string;
    registrationTokens: { id: number; token: string }[];
}) {
    const { auth } = usePage<SharedData>().props;
    const { t } = useLang();

    const breadcrumbs = [
        {
            title: t('settings.profile_settings'),
            href: edit().url,
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={t('settings.profile_settings')} />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall
                        title={t('settings.profile_information')}
                        description={t(
                            'settings.profile_information_description',
                        )}
                    />

                    <Form
                        {...ProfileController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        className="space-y-6"
                    >
                        {({ processing, recentlySuccessful, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">
                                        {t('settings.name')}
                                    </Label>

                                    <Input
                                        id="name"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.name}
                                        name="name"
                                        required
                                        autoComplete="name"
                                        placeholder={t(
                                            'settings.name_placeholder',
                                        )}
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">
                                        {t('settings.email')}
                                    </Label>

                                    <Input
                                        id="email"
                                        type="email"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.email}
                                        name="email"
                                        required
                                        autoComplete="username"
                                        placeholder={t(
                                            'settings.email_placeholder',
                                        )}
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.email}
                                    />
                                </div>

                                {mustVerifyEmail &&
                                    auth.user.email_verified_at === null && (
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            {t('settings.email_unverified')}
                                            {status ===
                                                'verification-link-sent' && (
                                                <span className="mt-2 block text-sm font-medium text-green-600">
                                                    {t(
                                                        'settings.verification_sent',
                                                    )}
                                                </span>
                                            )}
                                        </p>
                                    )}

                                <div className="flex items-center gap-4">
                                    <Button
                                        disabled={processing}
                                        data-test="update-profile-button"
                                    >
                                        {t('settings.save')}
                                    </Button>

                                    <Transition
                                        show={recentlySuccessful}
                                        enter="transition ease-in-out"
                                        enterFrom="opacity-0"
                                        leave="transition ease-in-out"
                                        leaveTo="opacity-0"
                                    >
                                        <p className="text-sm text-neutral-600">
                                            {t('settings.saved')}
                                        </p>
                                    </Transition>
                                </div>
                            </>
                        )}
                    </Form>
                </div>

                <div className="space-y-6">
                    <HeadingSmall
                        title={t('settings.invite_title')}
                        description={t('settings.invite_description')}
                    />

                    {registrationTokens.length > 0 && (
                        <ul className="space-y-2">
                            {registrationTokens.map((invite) => (
                                <li key={invite.id}>
                                    <Input
                                        readOnly
                                        value={invite.token}
                                        aria-label={t('settings.invite_unused')}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}

                    <Form
                        {...ProfileController.storeRegistrationToken.form()}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing, errors }) => (
                            <div className="space-y-2">
                                <Button
                                    disabled={
                                        processing ||
                                        registrationTokens.length >= 5
                                    }
                                    data-test="generate-registration-token"
                                >
                                    {t('settings.generate_token')}
                                </Button>
                                <InputError
                                    message={errors.registration_token}
                                />
                            </div>
                        )}
                    </Form>
                </div>

                <DeleteUser />
            </SettingsLayout>
        </AppLayout>
    );
}
