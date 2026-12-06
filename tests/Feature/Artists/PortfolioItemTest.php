<?php

namespace Tests\Feature\Artists;

use App\Models\ActivityEvent;
use App\Models\PortfolioItem;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioItemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * Store a file on the faked public disk and record it as an unattached upload.
     */
    private function storedUpload(User $owner, string $kind = 'portfolio', ?string $path = null): Upload
    {
        $path ??= $kind.'/2026/11/'.fake()->uuid().'.png';
        Storage::disk('public')->put($path, 'image-bytes');

        return Upload::create([
            'user_id' => $owner->id,
            'kind' => $kind,
            'disk' => 'public',
            'path' => $path,
            'original_name' => basename($path),
            'mime' => 'image/png',
            'size' => 11,
            'width' => 1600,
            'height' => 1200,
        ]);
    }

    /**
     * A portfolio item whose image is a real stored upload (not bundled demo art).
     *
     * @param  array<string, mixed>  $attributes
     */
    private function itemWithStoredImage(User $owner, array $attributes = []): PortfolioItem
    {
        $upload = $this->storedUpload($owner);
        $upload->forceFill(['attached_at' => now()])->save();

        return PortfolioItem::factory()->for($owner)->create(['image_path' => $upload->path] + $attributes);
    }

    public function test_guests_cannot_reach_the_artwork_editor(): void
    {
        $item = PortfolioItem::factory()->create();

        $this->get(route('portfolio.create'))->assertRedirect(route('login'));
        $this->post(route('portfolio.store'), ['title' => 'Nope'])->assertRedirect(route('login'));
        $this->get(route('portfolio.edit', $item))->assertRedirect(route('login'));
        $this->put(route('portfolio.update', $item), ['title' => 'Nope'])->assertRedirect(route('login'));
        $this->delete(route('portfolio.destroy', $item))->assertRedirect(route('login'));

        $this->assertModelExists($item);
    }

    public function test_unverified_users_cannot_add_artwork(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('portfolio.create'))->assertRedirect(route('verification.notice'));
    }

    public function test_create_page_renders_the_artwork_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('portfolio.create'))
            ->assertOk()
            ->assertSee('Add artwork')
            ->assertSee('name="image_upload_id"', false);
    }

    public function test_artist_can_add_artwork_with_their_own_portfolio_upload(): void
    {
        $artist = User::factory()->create();
        $upload = $this->storedUpload($artist);

        $response = $this->actingAs($artist)
            ->postJson(route('portfolio.store'), [
                'title' => 'Neon Skyline at Dusk',
                'description' => 'Painted in Krita.',
                'image_upload_id' => $upload->id,
                'created_on' => '2026-01-15',
                'is_public' => '1',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Artwork added to your portfolio');

        $item = PortfolioItem::query()->sole();
        $response->assertJsonPath('redirect', route('portfolio.show', $item));

        $this->assertTrue($item->user->is($artist));
        $this->assertSame('Neon Skyline at Dusk', $item->title);
        $this->assertSame($upload->path, $item->image_path);
        $this->assertSame(1600, (int) $item->image_width);
        $this->assertSame('2026-01-15', $item->created_on->toDateString());
        $this->assertTrue($item->is_public);
        $this->assertNotNull($upload->fresh()->attached_at);
    }

    public function test_adding_public_artwork_logs_portfolio_created_activity(): void
    {
        $artist = User::factory()->create();

        $this->actingAs($artist)
            ->postJson(route('portfolio.store'), [
                'title' => 'Forest Spirit',
                'image_upload_id' => $this->storedUpload($artist)->id,
                'is_public' => '1',
            ])
            ->assertOk();

        $item = PortfolioItem::query()->sole();
        $event = ActivityEvent::query()->sole();

        $this->assertSame('portfolio.created', $event->type);
        $this->assertSame($artist->id, $event->user_id);
        $this->assertSame($item->getMorphClass(), $event->subject_type);
        $this->assertSame($item->id, (int) $event->subject_id);
        $this->assertSame('Forest Spirit', $event->data['title']);
        $this->assertSame(route('portfolio.show', $item), $event->data['url']);
    }

    public function test_adding_hidden_artwork_does_not_log_public_activity(): void
    {
        $artist = User::factory()->create();

        $this->actingAs($artist)
            ->postJson(route('portfolio.store'), [
                'title' => 'Secret Sketch',
                'image_upload_id' => $this->storedUpload($artist)->id,
            ])
            ->assertOk();

        $this->assertFalse(PortfolioItem::query()->sole()->is_public);
        $this->assertDatabaseCount('activity_events', 0);
    }

    public function test_artwork_requires_an_image_and_a_title(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('portfolio.store'), ['description' => 'No image'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image_upload_id' => 'Upload an image of your artwork.', 'title']);

        $this->assertDatabaseCount('portfolio_items', 0);
    }

    public function test_creation_date_cannot_be_in_the_future(): void
    {
        $artist = User::factory()->create();

        $this->actingAs($artist)
            ->postJson(route('portfolio.store'), [
                'title' => 'Time Traveller',
                'image_upload_id' => $this->storedUpload($artist)->id,
                'created_on' => now()->addDay()->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('created_on');
    }

    public function test_upload_of_another_kind_cannot_be_used_as_artwork(): void
    {
        $artist = User::factory()->create();
        $avatar = $this->storedUpload($artist, 'avatar');

        $this->actingAs($artist)
            ->postJson(route('portfolio.store'), ['title' => 'Wrong kind', 'image_upload_id' => $avatar->id])
            ->assertUnprocessable();

        $this->assertDatabaseCount('portfolio_items', 0);
        $this->assertNull($avatar->fresh()->attached_at);
    }

    public function test_another_users_upload_cannot_be_used_as_artwork(): void
    {
        $artist = User::factory()->create();
        $foreign = $this->storedUpload(User::factory()->create());

        $this->actingAs($artist)
            ->postJson(route('portfolio.store'), ['title' => 'Stolen', 'image_upload_id' => $foreign->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'That upload could not be found. Please upload the image again.');

        $this->assertDatabaseCount('portfolio_items', 0);
        $this->assertNull($foreign->fresh()->attached_at);
    }

    public function test_public_artwork_is_visible_to_guests(): void
    {
        $item = PortfolioItem::factory()->create(['title' => 'Public Piece']);

        $this->get(route('portfolio.show', $item))
            ->assertOk()
            ->assertSee('Public Piece')
            ->assertDontSee(route('portfolio.edit', $item));
    }

    public function test_hidden_artwork_is_not_found_for_others_but_visible_to_the_owner(): void
    {
        $artist = User::factory()->create();
        $item = PortfolioItem::factory()->for($artist)->create(['title' => 'Hidden Piece', 'is_public' => false]);

        $this->get(route('portfolio.show', $item))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('portfolio.show', $item))->assertNotFound();

        $this->actingAs($artist)
            ->get(route('portfolio.show', $item))
            ->assertOk()
            ->assertSee('Hidden Piece')
            ->assertSee('Private — only you can see this')
            ->assertSee(route('portfolio.edit', $item));
    }

    public function test_artwork_of_a_private_profile_is_not_found_for_others(): void
    {
        $artist = User::factory()->privateProfile()->create();
        $item = PortfolioItem::factory()->for($artist)->create();

        $this->actingAs(User::factory()->create())->get(route('portfolio.show', $item))->assertNotFound();
        $this->actingAs($artist)->get(route('portfolio.show', $item))->assertOk();
    }

    public function test_artwork_of_an_unverified_artist_is_not_found_for_others(): void
    {
        $artist = User::factory()->unverified()->create();
        $item = PortfolioItem::factory()->for($artist)->create();

        $this->get(route('portfolio.show', $item))->assertNotFound();
    }

    public function test_only_the_owner_can_open_the_edit_page(): void
    {
        $artist = User::factory()->create();
        $item = PortfolioItem::factory()->for($artist)->create(['title' => 'Editable']);

        $this->actingAs(User::factory()->create())->get(route('portfolio.edit', $item))->assertForbidden();

        $this->actingAs($artist)
            ->get(route('portfolio.edit', $item))
            ->assertOk()
            ->assertSee('value="Editable"', false);
    }

    public function test_owner_can_update_artwork_details_and_keep_the_image(): void
    {
        $artist = User::factory()->create();
        $item = $this->itemWithStoredImage($artist, ['title' => 'Old Title', 'is_public' => true]);
        $originalPath = $item->image_path;

        $this->actingAs($artist)
            ->putJson(route('portfolio.update', $item), ['title' => 'New Title', 'description' => 'Reworked'])
            ->assertOk()
            ->assertJson(['message' => 'Artwork updated', 'redirect' => route('portfolio.show', $item)]);

        $item->refresh();
        $this->assertSame('New Title', $item->title);
        $this->assertSame('Reworked', $item->description);
        $this->assertFalse($item->is_public);
        $this->assertSame($originalPath, $item->image_path);
        Storage::disk('public')->assertExists($originalPath);
    }

    public function test_replacing_the_artwork_image_deletes_the_previous_file(): void
    {
        $artist = User::factory()->create();
        $item = $this->itemWithStoredImage($artist);
        $oldPath = $item->image_path;
        $replacement = $this->storedUpload($artist);

        $this->actingAs($artist)
            ->putJson(route('portfolio.update', $item), [
                'title' => $item->title,
                'image_upload_id' => $replacement->id,
                'is_public' => '1',
            ])
            ->assertOk();

        $this->assertSame($replacement->path, $item->fresh()->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($replacement->path);
        $this->assertDatabaseMissing('uploads', ['path' => $oldPath]);
    }

    public function test_image_cannot_be_removed_without_a_replacement(): void
    {
        $artist = User::factory()->create();
        $item = $this->itemWithStoredImage($artist);

        $this->actingAs($artist)
            ->putJson(route('portfolio.update', $item), ['title' => $item->title, 'remove_image_upload_id' => '1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image_upload_id');

        Storage::disk('public')->assertExists($item->image_path);
    }

    public function test_others_cannot_update_artwork(): void
    {
        $item = PortfolioItem::factory()->create(['title' => 'Untouched']);

        $this->actingAs(User::factory()->create())
            ->putJson(route('portfolio.update', $item), ['title' => 'Hijacked'])
            ->assertForbidden();

        $this->assertSame('Untouched', $item->fresh()->title);
    }

    public function test_owner_can_delete_artwork_and_its_file_and_activity(): void
    {
        $artist = User::factory()->create();
        $item = $this->itemWithStoredImage($artist);
        $path = $item->image_path;
        ActivityEvent::create([
            'user_id' => $artist->id,
            'type' => 'portfolio.created',
            'subject_type' => $item->getMorphClass(),
            'subject_id' => $item->id,
            'data' => ['title' => $item->title],
            'is_public' => true,
            'created_at' => now(),
        ]);

        $this->actingAs($artist)
            ->deleteJson(route('portfolio.destroy', $item))
            ->assertOk()
            ->assertJson(['message' => 'Artwork deleted', 'redirect' => route('artists.show', $artist)]);

        $this->assertModelMissing($item);
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('uploads', ['path' => $path]);
        $this->assertDatabaseCount('activity_events', 0);
    }

    public function test_others_cannot_delete_artwork(): void
    {
        $artist = User::factory()->create();
        $item = $this->itemWithStoredImage($artist);

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('portfolio.destroy', $item))
            ->assertForbidden();

        $this->assertModelExists($item);
        Storage::disk('public')->assertExists($item->image_path);
    }
}
