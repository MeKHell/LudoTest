import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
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
import { ChevronDown, Search } from 'lucide-react';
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
                    <Label htmlFor="admin-user-search">
                        {t('admin.search')}
                    </Label>
                    <div className="relative">
                        <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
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
                                    <div className="flex flex-col gap-1">
                                        {user.roles.map((role) => (
                                            <span key={role}>
                                                {t(roleKeys[role] ?? role)}
                                            </span>
                                        ))}
                                    </div>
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
                                                {t(
                                                    'admin.password_change_required',
                                                )}
                                            </span>
                                        )}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <UserActionsMenu user={user} />
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </AppLayout>
    );
}

function UserActionsMenu({ user }: { user: ManagedUser }) {
    const { t } = useLang();
    const [menuOpen, setMenuOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteConfirmation, setDeleteConfirmation] = useState('');
    const [deleteError, setDeleteError] = useState<string | null>(null);
    const deleteNameMatches = deleteConfirmation === user.name;
    const hasActions =
        user.can_change_role ||
        user.can_suspend ||
        user.can_reactivate ||
        user.can_force_password ||
        user.can_delete;

    if (!hasActions) {
        return null;
    }

    return (
        <>
            <DropdownMenu open={menuOpen} onOpenChange={setMenuOpen}>
                <DropdownMenuTrigger asChild>
                    <Button variant="outline" size="sm">
                        {t('admin.actions')}
                        <ChevronDown />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    {user.can_change_role && (
                        <DropdownMenuItem
                            onSelect={() =>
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
                        </DropdownMenuItem>
                    )}
                    {user.can_suspend && (
                        <DropdownMenuItem
                            onSelect={() =>
                                router.patch(
                                    `/admin/users/${user.id}/suspend`,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {t('admin.suspend')}
                        </DropdownMenuItem>
                    )}
                    {user.can_reactivate && (
                        <DropdownMenuItem
                            onSelect={() =>
                                router.patch(
                                    `/admin/users/${user.id}/reactivate`,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {t('admin.reactivate')}
                        </DropdownMenuItem>
                    )}
                    {user.can_force_password && (
                        <DropdownMenuItem
                            onSelect={() =>
                                router.post(
                                    `/admin/users/${user.id}/force-password`,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {t('admin.force_password')}
                        </DropdownMenuItem>
                    )}
                    {user.can_delete && (
                        <>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                className="text-destructive focus:text-destructive"
                                onSelect={(event) => {
                                    event.preventDefault();
                                    setMenuOpen(false);
                                    setDeleteOpen(true);
                                }}
                            >
                                {t('admin.delete')}
                            </DropdownMenuItem>
                        </>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>
            {user.can_delete && (
                <Dialog
                    open={deleteOpen}
                    onOpenChange={(open) => {
                        setDeleteOpen(open);
                        if (!open) {
                            setDeleteConfirmation('');
                            setDeleteError(null);
                        }
                    }}
                >
                    <DialogContent>
                        <DialogTitle>
                            {t('admin.delete_confirm_title')}
                        </DialogTitle>
                        <DialogDescription>
                            {t('admin.delete_confirm_body', {
                                name: user.name,
                            })}
                        </DialogDescription>
                        <form
                            className="grid gap-4"
                            onSubmit={(event) => {
                                event.preventDefault();
                                if (!deleteNameMatches) {
                                    setDeleteError(t('admin.delete_failed'));
                                    return;
                                }

                                setDeleteError(null);

                                const showDeleteFailed = () => {
                                    setDeleteError(t('admin.delete_failed'));
                                };
                                const stopInvalid = router.on(
                                    'invalid',
                                    (event) => {
                                        event.preventDefault();
                                        showDeleteFailed();
                                    },
                                );
                                const stopException = router.on(
                                    'exception',
                                    (event) => {
                                        event.preventDefault();
                                        showDeleteFailed();
                                    },
                                );

                                router.delete(`/admin/users/${user.id}`, {
                                    data: { name: deleteConfirmation },
                                    preserveScroll: true,
                                    onError: showDeleteFailed,
                                    onSuccess: () => {
                                        setDeleteOpen(false);
                                        setDeleteConfirmation('');
                                        setDeleteError(null);
                                    },
                                    onFinish: () => {
                                        stopInvalid();
                                        stopException();
                                    },
                                });
                            }}
                        >
                            <div className="grid gap-2">
                                <Label htmlFor={`delete-confirm-${user.id}`}>
                                    {t('admin.delete_confirm_name', {
                                        name: user.name,
                                    })}
                                </Label>
                                <Input
                                    id={`delete-confirm-${user.id}`}
                                    value={deleteConfirmation}
                                    onChange={(event) => {
                                        setDeleteConfirmation(
                                            event.target.value,
                                        );
                                        setDeleteError(null);
                                    }}
                                    autoComplete="off"
                                    autoFocus
                                    className="border-border"
                                />
                                <InputError
                                    message={deleteError ?? undefined}
                                />
                            </div>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        {t('admin.cancel')}
                                    </Button>
                                </DialogClose>
                                <Button type="submit" variant="destructive">
                                    {t('admin.delete')}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            )}
        </>
    );
}
