<?php

namespace App\Models;

use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperComment
 */
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory;

    protected $fillable = [
        'translation_id',
        'lang',
        'game_id',
        'writer',
        'editor',
    ];

    protected $with = ['translations', 'writtenIn', 'writer'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }

    public function authorId(): int
    {
        return (int) $this->getAttributes()['writer'];
    }

    public function editorId(): ?int
    {
        $editor = $this->getAttributes()['editor'] ?? null;

        return $editor === null ? null : (int) $editor;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    /**
     * @return BelongsTo<User,Comment>
     */
    public function writer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'writer');
    }

    /**
     * @return BelongsTo<User,Comment>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor');
    }

    /**
     * @return BelongsTo<User,Comment>
     */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * @return BelongsTo<Game,Comment>
     */
    public function onGame(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game_id');
    }

    /**
     * @return BelongsTo<Language,Comment>
     */
    public function writtenIn(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'lang');
    }

    public function translations(): BelongsTo
    {
        return $this->belongsTo(TranslationKey::class, 'translation_id');
    }
}
