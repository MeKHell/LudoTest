<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Comment $comment): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Comment $comment): bool
    {
        return $this->canModify($user, $comment);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $this->canModify($user, $comment);
    }

    public function restore(User $user, Comment $comment): bool
    {
        return false;
    }

    public function forceDelete(User $user, Comment $comment): bool
    {
        return false;
    }

    private function canModify(User $user, Comment $comment): bool
    {
        if ($comment->isDeleted()) {
            return false;
        }

        if ($user->id === $comment->authorId() || $user->isSuperAdmin()) {
            return true;
        }

        if (! $user->hasRole('admin')) {
            return false;
        }

        $author = $comment->writer()->with('roles')->first();

        if ($author?->isSuperAdmin()) {
            return false;
        }

        $editorId = $comment->editorId();

        if ($editorId === null) {
            return true;
        }

        $editor = $comment->editor()->with('roles')->first();

        return ! $editor?->isSuperAdmin();
    }
}
