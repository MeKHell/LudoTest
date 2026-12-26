<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $deleted = $this->isDeleted();
        $user = $request->user();

        return [
            'id' => $this->id,
            'game_id' => $this->game_id,
            'game_name' => $this->onGame?->name,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'original_lang' => $this->writtenIn,
            'comment' => $deleted ? [] : new TranslationKeyResource($this->translations),
            'writer' => $this->writer()->first()?->name,
            'writer_id' => $this->authorId(),
            'editor' => $this->editor()->first()?->name,
            'editor_id' => $this->editorId(),
            'deleted_at' => $this->deleted_at,
            'deleted_by' => $this->deletedBy()->first()?->name,
            'deleted_by_id' => $this->deleted_by,
            'can_edit' => $user?->can('update', $this->resource) ?? false,
            'can_delete' => $user?->can('delete', $this->resource) ?? false,
        ];
    }
}
