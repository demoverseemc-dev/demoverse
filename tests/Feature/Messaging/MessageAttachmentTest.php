<?php

namespace Tests\Feature\Messaging;

use App\Models\Conversation;
use App\Models\MessageAttachment;
use App\Models\User;
use App\Services\GroupChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MessageAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private const GIF = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    private User $me;

    private User $artist;

    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->me = User::factory()->create();
        $this->artist = User::factory()->create(['name' => 'Rin Aoki']);
        $this->conversation = Conversation::between($this->me, $this->artist);
    }

    private function png(string $name = 'sketch.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    private function send(User $user, Conversation $conversation, array $data): TestResponse
    {
        return $this->actingAs($user)->post(route('messages.store', $conversation), $data, ['Accept' => 'application/json']);
    }

    public function test_images_can_be_sent_with_or_without_text_in_a_direct_chat(): void
    {
        $this->send($this->me, $this->conversation, ['body' => 'New sketch 🔥', 'images' => [$this->png('../../etc/my sketch<1>.png')]])
            ->assertOk()
            ->assertJsonPath('item.body', 'New sketch 🔥')
            ->assertJsonCount(1, 'item.attachments')
            ->assertJsonPath('item.attachments.0.width', 1)
            ->assertJsonPath('item.attachments.0.name', 'my sketch1.png');

        $this->send($this->me, $this->conversation, ['images' => [$this->png(), UploadedFile::fake()->createWithContent('loop.gif', base64_decode(self::GIF))]])
            ->assertOk()
            ->assertJsonPath('item.body', '')
            ->assertJsonCount(2, 'item.attachments');

        $attachments = MessageAttachment::all();
        $this->assertCount(3, $attachments);

        foreach ($attachments as $attachment) {
            $this->assertSame('local', $attachment->disk);
            $this->assertMatchesRegularExpression('#^messages/'.$this->conversation->id.'/\d{4}/\d{2}/[0-9a-f-]{36}\.(png|gif)$#', $attachment->storage_path);
            Storage::disk('local')->assertExists($attachment->storage_path);
        }

        $this->assertSame([], Storage::disk('public')->allFiles(), 'Private message images must never be written to the public disk.');
        $this->assertSame('image/gif', $attachments->last()->mime_type);
    }

    public function test_image_only_message_appears_as_a_photo_in_previews_and_notifications(): void
    {
        $this->send($this->me, $this->conversation, ['images' => [$this->png()]])->assertOk();

        $this->assertSame('Sent a photo', $this->artist->notifications()->sole()->data['body']);
        $this->actingAs($this->artist)->get(route('messages.index'))->assertSee('📷 Photo');
    }

    public function test_images_can_be_sent_in_a_group_chat(): void
    {
        $ken = User::factory()->create();
        $group = app(GroupChatService::class)->create($this->me, 'Team', null, [$this->artist->id, $ken->id]);

        $this->send($this->artist, $group, ['images' => [$this->png()]])
            ->assertOk()
            ->assertJsonCount(1, 'item.attachments');

        $attachment = MessageAttachment::sole();
        $this->actingAs($ken)->get(route('messages.attachments.show', $attachment))->assertOk();
    }

    public function test_participants_can_view_and_download_but_nobody_else_can(): void
    {
        $this->send($this->me, $this->conversation, ['images' => [$this->png('final art.png')]])->assertOk();
        $attachment = MessageAttachment::sole();
        $stranger = User::factory()->create();

        $this->actingAs($this->artist)->get($attachment->url())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'max-age=3600, private');

        $download = $this->actingAs($this->me)->get($attachment->downloadUrl())->assertOk();
        $this->assertStringContainsString('attachment;', (string) $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('final art.png', (string) $download->headers->get('Content-Disposition'));

        $this->actingAs($stranger)->get($attachment->url())->assertNotFound();
        $this->actingAs($stranger)->get($attachment->downloadUrl())->assertNotFound();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->send($this->me, $this->conversation, ['images' => [$this->png()]])->assertOk();
        auth()->logout();

        $this->get(MessageAttachment::sole()->url())->assertRedirect(route('login'));
    }

    public function test_removed_and_late_group_members_cannot_open_images_they_may_not_see(): void
    {
        $ken = User::factory()->create();
        $nao = User::factory()->create();
        $group = app(GroupChatService::class)->create($this->me, 'Team', null, [$this->artist->id, $ken->id]);
        $this->send($this->artist, $group, ['images' => [$this->png()]])->assertOk();
        $attachment = MessageAttachment::sole();

        app(GroupChatService::class)->removeMember($group, $this->me, $ken);
        $this->actingAs($ken)->get($attachment->url())->assertNotFound();

        $this->travel(2)->seconds();
        app(GroupChatService::class)->addMembers($group, $this->me, [$nao->id]);
        $this->actingAs($nao)->get($attachment->url())->assertNotFound();
    }

    public function test_files_that_are_not_real_images_are_rejected(): void
    {
        $fakePng = UploadedFile::fake()->createWithContent('evil.png', '<?php echo "pwned"; ?>');
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->send($this->me, $this->conversation, ['images' => [$fakePng]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images.0');

        $this->send($this->me, $this->conversation, ['images' => [$svg]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images.0');

        $this->assertSame(0, $this->conversation->messages()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_number_and_size_of_images_are_limited(): void
    {
        config(['demoverse.messaging.attachments.max_per_message' => 2, 'demoverse.messaging.attachments.max_kb' => 1]);

        $this->send($this->me, $this->conversation, ['images' => [$this->png(), $this->png(), $this->png()]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['images' => 'You can send up to 2 images at once.']);

        $this->send($this->me, $this->conversation, ['images' => [UploadedFile::fake()->create('huge.png', 2, 'image/png')]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images.0');

        $this->assertSame(0, $this->conversation->messages()->count());
    }

    public function test_attachments_cannot_be_sent_to_a_conversation_you_are_not_in(): void
    {
        $stranger = User::factory()->create();

        $this->send($stranger, $this->conversation, ['images' => [$this->png()]])->assertNotFound();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
