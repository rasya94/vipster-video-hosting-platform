<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function upload(User $user, int $kb)
    {
        return $this->actingAs($user)->post('/videos', [
            'title' => 'My clip',
            'video' => UploadedFile::fake()->create('clip.mp4', $kb, 'video/mp4'),
            'thumbnail' => UploadedFile::fake()->image('thumb.jpg', 640, 360),
            'duration' => 42,
        ]);
    }

    private function makeVideo(User $author): Video
    {
        return $author->videos()->create(['title' => 'Hello world', 'video_path' => 'videos/a.mp4', 'thumbnail_path' => 'thumbnails/a.jpg']);
    }

    public function test_guest_must_sign_up_to_upload(): void
    {
        $this->get('/upload')->assertRedirect('/login');

        $this->post('/register', [
            'name' => 'Rasya', 'email' => 'r@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'bio' => 'Hi',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertSame('Hi', User::first()->bio);
    }

    public function test_upload_up_to_10_mb_is_stored_and_larger_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->upload($user, 10240)->assertRedirect();
        $video = Video::first();
        Storage::disk('public')->assertExists([$video->video_path, $video->thumbnail_path]);
        $this->assertSame(42, $video->duration);

        $this->upload($user, 10241)->assertSessionHasErrors('video');
        $this->assertSame(1, Video::count());
    }

    public function test_reactions_toggle_and_switch(): void
    {
        $video = $this->makeVideo(User::factory()->create());
        $viewer = User::factory()->create();
        $react = fn ($type) => $this->actingAs($viewer)->post("/videos/{$video->id}/react", ['type' => $type]);

        $react('like');
        $this->assertSame(1, $video->reactions()->sum('value'));
        $react('dislike');
        $this->assertSame(-1, $video->reactions()->sum('value'));
        $this->assertSame(1, $video->reactions()->count());
        $react('dislike');
        $this->assertSame(0, $video->reactions()->count());
    }

    public function test_subscribe_toggles_and_self_subscribe_is_blocked(): void
    {
        $author = User::factory()->create();
        $fan = User::factory()->create();

        $this->actingAs($fan)->post("/channels/{$author->id}/subscribe");
        $this->assertSame(1, $author->subscribers()->count());
        $this->actingAs($fan)->post("/channels/{$author->id}/subscribe");
        $this->assertSame(0, $author->subscribers()->count());

        $this->actingAs($author)->post("/channels/{$author->id}/subscribe")->assertStatus(422);
    }

    public function test_view_counted_once_per_session_and_comment_shown(): void
    {
        $video = $this->makeVideo(User::factory()->create());
        $viewer = User::factory()->create();

        $this->actingAs($viewer)->post("/videos/{$video->id}/comments", ['body' => 'Nice one']);
        $this->get("/videos/{$video->id}")->assertOk()->assertSee('Nice one')->assertSee('1 Comment');
        $this->get("/videos/{$video->id}");
        $this->assertSame(1, $video->fresh()->views);
    }

    public function test_home_recommends_and_searches(): void
    {
        $this->makeVideo(User::factory()->create(['name' => 'Zed']));

        $this->get('/')->assertOk()->assertSee('Hello world')->assertSee('Recommended');
        $this->get('/?q=hello')->assertOk()->assertSee('Hello world');
        $this->get('/?q=zed')->assertOk()->assertSee('Hello world');
        $this->get('/?q=nothing')->assertOk()->assertDontSee('Hello world');
    }

    public function test_only_owner_can_delete(): void
    {
        $author = User::factory()->create();
        $video = $this->makeVideo($author);

        $this->actingAs(User::factory()->create())->delete("/videos/{$video->id}")->assertForbidden();
        $this->actingAs($author)->delete("/videos/{$video->id}")->assertRedirect();
        $this->assertSame(0, Video::count());
    }
}
