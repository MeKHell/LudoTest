import AlertError from '@/components/alert-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { useLang } from '@/hooks/useLang';
import { fetchJson } from '@/lib/fetch-json';
import { cn } from '@/lib/utils';
import { game_internal } from '@/routes';
import { default as CommentAPI } from '@/routes/api/comment';
import { type Comment } from '@/types';
import { ReactNode, useMemo, useState } from 'react';

function csrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export default function CommentDisplay({
    comment,
    currentGameId,
    className,
    onChanged,
}: {
    comment: Comment;
    currentGameId: number;
    className: string;
    onChanged: () => void;
}): ReactNode {
    const { t, locale } = useLang();
    const timeFormatter = useMemo(
        () =>
            new Intl.DateTimeFormat(locale, {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
            }),
        [locale],
    );
    const originalText =
        comment.comment[comment.original_lang?.code] ??
        Object.values(comment.comment)[0] ??
        '';
    const [editing, setEditing] = useState(false);
    const [draft, setDraft] = useState(originalText);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const deleted = Boolean(comment.deleted_at);
    const moderated =
        deleted &&
        comment.deleted_by_id != null &&
        comment.deleted_by_id !== comment.writer_id;

    const saveEdit = async () => {
        setSaving(true);
        setError(null);

        try {
            await fetchJson(CommentAPI.update(comment.id).url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({ comment: draft }),
            });
            setEditing(false);
            onChanged();
        } catch {
            setError(t('comment.update_failed'));
        } finally {
            setSaving(false);
        }
    };

    const confirmDelete = async () => {
        setSaving(true);
        setError(null);

        try {
            await fetchJson(CommentAPI.delete(comment.id).url, {
                method: 'DELETE',
                headers: {
                    'X-XSRF-TOKEN': csrfToken(),
                },
            });
            setDeleteOpen(false);
            onChanged();
        } catch {
            setError(t('comment.delete_failed'));
        } finally {
            setSaving(false);
        }
    };

    return (
        <Card
            className={cn('gap-0 bg-background py-1 pr-0 pb-0 pl-1', className)}
        >
            <CardHeader className="gap-0 pl-2">
                <CardTitle className="text-xs font-light">
                    {comment.writer}{' • '}
                    {timeFormatter.format(new Date(comment.created_at))}
                    {comment.game_id !== currentGameId && (
                        <>
                            {' • '}
                            {t('comment.written_for_version')}{' '}
                            <TextLink href={game_internal.url(comment.game_id)}>
                                {comment.game_name}
                            </TextLink>
                        </>
                    )}
                </CardTitle>
                {comment.editor && !deleted && (
                    <CardDescription className="text-xs font-light">
                        {t(
                            comment.editor_id === comment.writer_id
                                ? 'comment.edited_by_date'
                                : 'comment.edited_by_moderator_date',
                            {
                                name: comment.editor,
                                date: timeFormatter.format(
                                    new Date(comment.updated_at),
                                ),
                            },
                        )}
                    </CardDescription>
                )}
            </CardHeader>
            <CardContent className="px-3 pt-1 pb-0">
                {deleted ? (
                    <p className="text-muted-foreground italic">
                        {moderated
                            ? t('comment.moderated_by_at', {
                                  name: comment.deleted_by ?? '',
                                  date: timeFormatter.format(
                                      new Date(comment.deleted_at as string),
                                  ),
                              })
                            : t('comment.deleted_at', {
                                  date: timeFormatter.format(
                                      new Date(comment.deleted_at as string),
                                  ),
                              })}
                    </p>
                ) : editing ? (
                    <Textarea
                        value={draft}
                        onChange={(event) => setDraft(event.target.value)}
                        className="bg-background"
                    />
                ) : (
                    originalText
                )}
                {error && (
                    <div className="mt-2">
                        <AlertError errors={[error]} />
                    </div>
                )}
            </CardContent>
            {!deleted &&
                (comment.can_edit || comment.can_delete || editing) && (
                    <CardFooter className="justify-end gap-0.5 px-0.5 pt-0.5 pb-0.5">
                        {editing ? (
                            <>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    className="h-7 px-3 text-sm"
                                    disabled={saving}
                                    onClick={() => {
                                        setEditing(false);
                                        setDraft(originalText);
                                        setError(null);
                                    }}
                                >
                                    {t('comment.cancel')}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    className="h-7 px-3 text-sm"
                                    disabled={saving || draft.trim() === ''}
                                    onClick={saveEdit}
                                >
                                    {t('comment.save')}
                                </Button>
                            </>
                        ) : (
                            <>
                                {comment.can_edit && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        className="h-7 px-3 text-sm"
                                        onClick={() => {
                                            setDraft(originalText);
                                            setEditing(true);
                                            setError(null);
                                        }}
                                    >
                                        {t('comment.edit')}
                                    </Button>
                                )}
                                {comment.can_delete && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        className="h-7 px-3 text-sm text-destructive"
                                        onClick={() => {
                                            setDeleteOpen(true);
                                            setError(null);
                                        }}
                                    >
                                        {t('comment.delete')}
                                    </Button>
                                )}
                            </>
                        )}
                    </CardFooter>
                )}
            <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {t('comment.delete_confirm_title')}
                        </DialogTitle>
                        <DialogDescription>
                            {t('comment.delete_confirm_body')}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={saving}
                            onClick={() => setDeleteOpen(false)}
                        >
                            {t('comment.cancel')}
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={saving}
                            onClick={confirmDelete}
                        >
                            {t('comment.delete')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </Card>
    );
}
