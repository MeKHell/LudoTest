<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Game;
use App\Models\Language;
use App\Models\Role;
use App\Models\Translation;
use App\Models\TranslationKey;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $other;

    protected Game $game;

    protected Comment $comment;

    protected Language $lang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, LanguageSeeder::class]);

        $this->lang = Language::first();
        $this->owner = $this->userWithRole('user');
        $this->other = $this->userWithRole('user');

        $this->game = Game::create(['name' => 'Test Game']);
        $this->comment = $this->makeComment($this->owner, 'Original comment');
    }

    public function test_owner_can_update_comment(): void
    {
        $response = $this->actingAs($this->owner)->putJson(
            route('api.comment.update', $this->comment),
            ['comment' => 'Updated comment text']
        );

        $response->assertOk();
        $this->assertDatabaseHas('translation_keys', ['context' => 'game_comment']);
        $this->assertSame($this->owner->id, $this->comment->fresh()->editor);
    }

    public function test_other_user_cannot_update_comment(): void
    {
        $response = $this->actingAs($this->other)->putJson(
            route('api.comment.update', $this->comment),
            ['comment' => 'Hacked comment']
        );

        $response->assertForbidden();
    }

    public function test_owner_can_delete_comment(): void
    {
        $response = $this->actingAs($this->owner)->deleteJson(
            route('api.comment.delete', $this->comment)
        );

        $response->assertOk()
            ->assertJsonPath('deleted_by_id', $this->owner->id)
            ->assertJsonPath('comment', []);

        $this->assertDatabaseHas('comments', [
            'id' => $this->comment->id,
            'deleted_by' => $this->owner->id,
        ]);
        $this->assertNotNull($this->comment->fresh()->deleted_at);
    }

    public function test_other_user_cannot_delete_comment(): void
    {
        $response = $this->actingAs($this->other)->deleteJson(
            route('api.comment.delete', $this->comment)
        );

        $response->assertForbidden();
        $this->assertNull($this->comment->fresh()->deleted_at);
    }

    public function test_owner_can_post_a_new_comment_after_deleting(): void
    {
        $this->actingAs($this->owner)->deleteJson(
            route('api.comment.delete', $this->comment)
        )->assertOk();

        $this->actingAs($this->owner)->post(route('api.comment.store'), [
            'game_id' => $this->game->id,
            'comment' => 'A replacement comment',
        ])->assertRedirect();

        $this->assertSame(2, Comment::where('game_id', $this->game->id)->where('writer', $this->owner->id)->count());
        $this->assertSame(1, Comment::where('game_id', $this->game->id)->where('writer', $this->owner->id)->whereNull('deleted_at')->count());
    }

    public function test_admin_can_edit_and_delete_a_regular_users_comment(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->putJson(
            route('api.comment.update', $this->comment),
            ['comment' => 'Edited by admin']
        )->assertOk();

        $this->actingAs($admin)->deleteJson(
            route('api.comment.delete', $this->comment)
        )->assertOk()
            ->assertJsonPath('deleted_by_id', $admin->id);

        $this->assertSame($admin->id, $this->comment->fresh()->deleted_by);
    }

    public function test_admin_cannot_edit_or_delete_a_super_admin_comment(): void
    {
        $admin = $this->userWithRole('admin');
        $superAdmin = $this->userWithRole('super-admin');
        $comment = $this->makeComment($superAdmin, 'Super admin comment', 'super_admin_comment_hash');

        $this->actingAs($admin)->putJson(
            route('api.comment.update', $comment),
            ['comment' => 'Nope']
        )->assertForbidden();

        $this->actingAs($admin)->deleteJson(
            route('api.comment.delete', $comment)
        )->assertForbidden();

        $this->assertNull($comment->fresh()->deleted_at);
    }

    public function test_admin_cannot_edit_or_delete_a_comment_last_edited_by_a_super_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $superAdmin = $this->userWithRole('super-admin');

        $this->actingAs($superAdmin)->putJson(
            route('api.comment.update', $this->comment),
            ['comment' => 'Edited by super admin']
        )->assertOk();

        $this->actingAs($admin)->putJson(
            route('api.comment.update', $this->comment),
            ['comment' => 'Nope']
        )->assertForbidden();

        $this->actingAs($admin)->deleteJson(
            route('api.comment.delete', $this->comment)
        )->assertForbidden();
    }

    public function test_super_admin_can_edit_and_delete_any_non_deleted_comment(): void
    {
        $superAdmin = $this->userWithRole('super-admin');

        $this->actingAs($superAdmin)->putJson(
            route('api.comment.update', $this->comment),
            ['comment' => 'Edited by super admin']
        )->assertOk();

        $this->actingAs($superAdmin)->deleteJson(
            route('api.comment.delete', $this->comment)
        )->assertOk();

        $this->assertNotNull($this->comment->fresh()->deleted_at);
    }

    public function test_deleted_comments_remain_listed_without_original_text(): void
    {
        $this->actingAs($this->owner)->deleteJson(
            route('api.comment.delete', $this->comment)
        )->assertOk();

        $response = $this->actingAs($this->other)->getJson(
            route('api.comment.get', $this->game->id)
        );

        $response->assertOk()
            ->assertJsonPath('0.id', $this->comment->id)
            ->assertJsonPath('0.comment', [])
            ->assertJsonPath('0.can_edit', false)
            ->assertJsonPath('0.can_delete', false)
            ->assertJsonMissing(['Original comment']);
    }

    public function test_comments_from_other_versions_of_the_same_game_are_listed(): void
    {
        $version = Game::create(['name' => 'Test Game FR', 'version_of' => $this->game->id]);
        $otherGame = Game::create(['name' => 'Unrelated Game']);

        $tk = TranslationKey::create(['hash' => 'version_comment_hash', 'context' => 'game_comment']);
        Translation::create(['translation_id' => $tk->id, 'language_code' => $this->lang->code, 'text' => 'Version comment']);
        Comment::create(['translation_id' => $tk->id, 'game_id' => $version->id, 'writer' => $this->other->id, 'lang' => $this->lang->code]);

        $tk2 = TranslationKey::create(['hash' => 'other_game_comment_hash', 'context' => 'game_comment']);
        Translation::create(['translation_id' => $tk2->id, 'language_code' => $this->lang->code, 'text' => 'Unrelated comment']);
        Comment::create(['translation_id' => $tk2->id, 'game_id' => $otherGame->id, 'writer' => $this->other->id, 'lang' => $this->lang->code]);

        $this->actingAs($this->owner)->getJson(route('api.comment.get', $this->game->id))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('1.game_id', $version->id)
            ->assertJsonPath('1.game_name', 'Test Game FR');

        $this->actingAs($this->owner)->getJson(route('api.comment.get', $version->id))
            ->assertOk()
            ->assertJsonCount(2);
    }

    public function test_a_new_comment_uses_the_resolved_request_locale(): void
    {
        $this->owner->update(['lang' => 'de']);
        $this->comment->delete();

        $this->actingAs($this->owner)
            ->withHeaders(['X-Locale' => 'it'])
            ->post(route('api.comment.store'), [
                'game_id' => $this->game->id,
                'comment' => 'Commento in italiano',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('comments', [
            'game_id' => $this->game->id,
            'writer' => $this->owner->id,
            'lang' => 'it',
        ]);
    }

    public function test_deleted_comment_cannot_be_updated_or_deleted_again(): void
    {
        $this->actingAs($this->owner)->deleteJson(
            route('api.comment.delete', $this->comment)
        )->assertOk();

        $this->actingAs($this->owner)->putJson(
            route('api.comment.update', $this->comment),
            ['comment' => 'Too late']
        )->assertForbidden();

        $this->actingAs($this->owner)->deleteJson(
            route('api.comment.delete', $this->comment)
        )->assertForbidden();
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->withoutTwoFactor()->create(['lang' => $this->lang->code]);
        $user->roles()->attach(Role::where('slug', $slug)->firstOrFail());

        if ($slug !== 'user') {
            $user->roles()->attach(Role::where('slug', 'user')->firstOrFail());
        }

        return $user;
    }

    private function makeComment(User $writer, string $text, string $hash = 'comment_hash'): Comment
    {
        $tk = TranslationKey::create(['hash' => $hash, 'context' => 'game_comment']);
        Translation::create([
            'translation_id' => $tk->id,
            'language_code' => $this->lang->code,
            'text' => $text,
        ]);

        return Comment::create([
            'translation_id' => $tk->id,
            'game_id' => $this->game->id,
            'writer' => $writer->id,
            'lang' => $this->lang->code,
        ]);
    }
}
