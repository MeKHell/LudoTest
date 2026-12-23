import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useLang } from '@/hooks/useLang';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useMemo, useState } from 'react';

interface ManagedUser {
    id: number;
    name: string;
    email: string;
    roles: string[];
    suspended: boolean;
    must_change_password: boolean;
    can_manage: boolean;
    can_suspend: boolean;
    can_reactivate: boolean;
    can_delete: boolean;
    can_force_password: boolean;
    can_change_role: boolean;
    is_admin: boolean;
}

const roleKeys: Record<string, string> = {
    'super-admin': 'admin.role_super_admin',
    admin: 'admin.role_admin',
    user: 'admin.role_user',
};

export default function AdminUsers({ users }: { users: ManagedUser[] }) {
    const { t } = useLang();
    const [query, setQuery] = useState('');
    const normalizedQuery = query.trim().toLowerCase();
    const visibleUsers = useMemo(() => {
        if (normalizedQuery === '') {
            return users;
        }

        return users.filter(
            (user) =>
                user.name.toLowerCase().includes(normalizedQuery) ||
                user.email.toLowerCase().includes(normalizedQuery),
        );
    }, [users, normalizedQuery]);

    return (
        <AppLayout
            breadcrumbs={[{ title: t('admin.title'), href: '/admin/users' }]}
        >
            <Head title={t('admin.title')} />

            <div className="flex flex-col gap-4 p-4">
                <Heading
                    title={t('admin.title')}
                    description={t('admin.description')}
                />

                <div className="grid max-w-md gap-2">
                    <Label htmlFor="admin-user-search">{t('admin.search')}</Label>
                    <div className="relative">
                        <Search className="text-muted-foreground absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2" />
                        <Input
                            id="admin-user-search"
                            type="search"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder={t('admin.search_placeholder')}
                            className="pl-10"
                            autoComplete="off"
                        />
                    </div>
                </div>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('admin.name')}</TableHead>
                            <TableHead>{t('admin.email')}</TableHead>
                            <TableHead>{t('admin.roles')}</TableHead>
                            <TableHead>{t('admin.status')}</TableHead>
                            <TableHead>{t('admin.actions')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {visibleUsers.length === 0 && (
                            <TableRow>
                                <TableCell colSpan={5}>
                                    {users.length === 0
                                        ? t('admin.empty')
                                        : t('admin.no_matches')}
                                </TableCell>
                            </TableRow>
                        )}
                        {visibleUsers.map((user) => (
                            <TableRow key={user.id}>
                                <TableCell>{user.name}</TableCell>
                                <TableCell>{user.email}</TableCell>
                                <TableCell>
                                    {user.roles
                                        .map((role) => t(roleKeys[role] ?? role))
                                        .join(', ')}
                                </TableCell>
                                <TableCell>
                                    <div className="flex flex-col gap-1">
                                        <span>
                                            {user.suspended
                                                ? t('admin.suspended')
                                                : t('admin.active')}
                                        </span>
                                        {user.must_change_password && (
                                            <span className="text-muted-foreground">
                                                {t('admin.password_change_required')}
                                            </span>
                                        )}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div className="flex flex-wrap gap-2">
                                        {user.can_change_role && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.patch(
                                                        `/admin/users/${user.id}/role`,
                                                        { admin: !user.is_admin },
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                {user.is_admin
                                                    ? t('admin.revoke_admin')
                                                    : t('admin.grant_admin')}
                                            </Button>
                                        )}
                                        {user.can_suspend && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.patch(
                                                        `/admin/users/${user.id}/suspend`,
                                                        {},
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                {t('admin.suspend')}
                                            </Button>
                                        )}
                                        {user.can_reactivate && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.patch(
                                                        `/admin/users/${user.id}/reactivate`,
                                                        {},
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                {t('admin.reactivate')}
                                            </Button>
                                        )}
                                        {user.can_force_password && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.post(
                                                        `/admin/users/${user.id}/force-password`,
                                                        {},
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                {t('admin.force_password')}
                                            </Button>
                                        )}
                                        {user.can_delete && (
                                            <DeleteAccountButton
                                                userId={user.id}
                                                name={user.name}
                                            />
                                        )}
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </AppLayout>
    );
}

function DeleteAccountButton({
    userId,
    name,
}: {
    userId: number;
    name: string;
}) {
    const { t } = useLang();

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="destructive" size="sm">
                    {t('admin.delete')}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>{t('admin.delete_confirm_title')}</DialogTitle>
                <DialogDescription>
                    {t('admin.delete_confirm_body', { name })}
                </DialogDescription>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">{t('admin.cancel')}</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        onClick={() =>
                            router.delete(`/admin/users/${userId}`, {
                                preserveScroll: true,
                            })
                        }
                    >
                        {t('admin.delete')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
