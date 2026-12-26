<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Game;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use function App\rm_blank_lines;

class CommentController extends Controller
{
    public function storeComment(Request $request)
    {
        $id = $request->input('game_id');
        $comment = $request->input('comment');
        $uid = $request->user()->id;

        $lang = $request->user()->lang;
        $clean_comment = trim(rm_blank_lines(strip_tags($comment)));

        if (! Game::find($id)) {
            return back()->withErrors(['ok' => false, 'message' => 'game.not_found']);
        }
        if (! $lang) {
            return back()->withErrors(['ok' => false, 'message' => 'game.user_language_not_found']);
        }
        if (strlen($clean_comment) > config('app.max_comment_length')) {
            return back()->withErrors(['ok' => false, 'message' => 'game.too_long_message', 'length' => config('app.max_comment_length')]);
        }
        if (Comment::where(['game_id' => $id, 'writer' => $uid])->whereNull('deleted_at')->exists()) {
            return back()->withErrors(['ok' => false, 'message' => 'game.comment_already_exists']);
        }

        $tk = TranslationKeyController::ADD($clean_comment, $lang, 'game_comment');
        Comment::create(['translation_id' => $tk->id, 'game_id' => $id, 'writer' => $uid, 'lang' => $lang]);

        return back();
    }

    public function deleteComment(Request $request, Comment $comment): JsonResponse
    {
        $this->authorize('delete', $comment);

        $comment->forceFill([
            'deleted_at' => now(),
            'deleted_by' => $request->user()->id,
        ])->save();

        return response()->json(CommentResource::make($this->loadComment($comment->fresh()))->resolve());
    }

    public function updateComment(Request $request, Comment $comment): JsonResponse
    {
        $this->authorize('update', $comment);

        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:'.config('app.max_comment_length')],
        ]);

        $lang = $request->user()->lang ?? $comment->lang;
        $cleanComment = trim(rm_blank_lines(strip_tags($validated['comment'])));

        $tk = TranslationKeyController::ADD($cleanComment, $lang, 'game_comment');
        $comment->update([
            'translation_id' => $tk->id,
            'editor' => $request->user()->id,
        ]);

        return response()->json(CommentResource::make($this->loadComment($comment->fresh()))->resolve());
    }

    public function getComments(Request $request, string $gameId): JsonResponse
    {
        $game = Game::find($gameId);
        if (! $game) {
            return response()->json([]);
        }

        $rootId = $game->version_of ?? $game->id;
        $familyIds = Game::query()
            ->where('id', $rootId)
            ->orWhere('version_of', $rootId)
            ->pluck('id');

        $comments = Comment::query()
            ->whereIn('game_id', $familyIds)
            ->with(['writer.roles', 'editor.roles', 'deletedBy', 'onGame:id,name'])
            ->orderBy('created_at')
            ->get();

        return response()->json(CommentResource::collection($comments)->resolve());
    }

    private function loadComment(Comment $comment): Comment
    {
        return $comment->load(['translations', 'writtenIn', 'writer.roles', 'editor.roles', 'deletedBy']);
    }
}
