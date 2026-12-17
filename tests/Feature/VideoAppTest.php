<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VideoAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function upload(User $user, int $kb, array $override = [])
    {
        return $this->actingAs($user)->post('/videos', $override + [
            'title' => 'My clip',
            'topic' => 'animation',
            'media' => UploadedFile::fake()->create('clip.mp4', $kb, 'video/mp4'),
            'thumbnail' => UploadedFile::fake()->image('thumb.jpg', 640, 360),
            'duration' => 42,
        ]);
    }

    private function makeVideo(User $author, string $title = 'Hello world', ?string $topic = null): Video
    {
        return $author->videos()->create(['title' => $title, 'topic' => $topic, 'media_path' => 'videos/a.mp4', 'thumbnail_path' => 'thumbnails/a.jpg']);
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
        Storage::disk('public')->assertExists([$video->media_path, $video->thumbnail_path]);
        $this->assertSame(42, $video->duration);
        $this->assertSame('video', $video->media_type);
        $this->assertSame('animation', $video->topic);

        $this->upload($user, 10241)->assertSessionHasErrors('media');
        $this->assertSame(1, Video::count());
    }

    public function test_image_needs_no_thumbnail_but_audio_does(): void
    {
        $user = User::factory()->create();

        $this->upload($user, 500, ['media' => UploadedFile::fake()->image('art.png', 800, 600), 'thumbnail' => null])->assertRedirect();
        $image = Video::latest('id')->first();
        $this->assertSame('image', $image->media_type);
        $this->assertSame($image->media_path, $image->thumbnail_path);
        $this->assertNull($image->duration);

        $song = UploadedFile::fake()->create('song.mp3', 3000, 'audio/mpeg');
        $this->upload($user, 0, ['media' => $song, 'thumbnail' => null])->assertSessionHasErrors('thumbnail');
        $this->upload($user, 0, ['media' => $song])->assertRedirect();
        $this->assertSame('audio', Video::latest('id')->first()->media_type);

        $this->upload($user, 0, ['media' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])->assertSessionHasErrors('media');
        $this->upload($user, 10, ['topic' => 'not-a-topic'])->assertSessionHasErrors('topic');
        $this->assertSame(2, Video::count());
    }

    public function test_topics_are_alphabetical_and_filter_the_home_page(): void
    {
        $labels = array_column(Video::TOPICS, 'label');
        $sorted = $labels;
        sort($sorted, SORT_NATURAL | SORT_FLAG_CASE);
        $this->assertSame($sorted, $labels);
        $this->assertGreaterThanOrEqual(15, count($labels));

        $author = User::factory()->create();
        $this->makeVideo($author, 'Walk cycle', 'animation');
        $this->makeVideo($author, 'Night shot', 'photography');

        $this->get('/?topic=animation')->assertOk()->assertSee('Walk cycle')->assertDontSee('Night shot');
        $this->get('/?tab=latest&topic=photography')->assertOk()->assertSee('Night shot')->assertDontSee('Walk cycle');
        $this->get('/?topic=bogus')->assertOk()->assertSee('Walk cycle')->assertSee('Night shot');

        $this->actingAs($author)->get('/upload')->assertOk()->assertSee('Choose a topic')->assertSeeInOrder($labels);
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

    public function test_coordinate_comments_pin_images_and_timestamp_media(): void
    {
        $author = User::factory()->create();
        $viewer = User::factory()->create();
        $image = $author->videos()->create(['title' => 'Poster', 'media_type' => 'image', 'media_path' => 'media/p.png', 'thumbnail_path' => 'media/p.png']);
        $clip = $author->videos()->create(['title' => 'Clip', 'media_type' => 'video', 'media_path' => 'media/c.mp4', 'thumbnail_path' => 't.jpg', 'duration' => 60]);
        $comment = fn (Video $v, array $data) => $this->actingAs($viewer)->post("/videos/{$v->id}/comments", ['body' => 'Look here'] + $data);

        // Image: a pin stores x/y as a percentage; timestamps and out-of-range or half coordinates are refused.
        $comment($image, ['x' => 25.5, 'y' => 80])->assertSessionHasNoErrors();
        $pin = $image->comments()->first();
        $this->assertSame([25.5, 80.0, null], [$pin->x, $pin->y, $pin->at_second]);
        $comment($image, ['x' => 120, 'y' => 10])->assertSessionHasErrors('x');
        $comment($image, ['x' => 10])->assertSessionHasErrors('y');
        $comment($image, ['at_second' => 5])->assertSessionHasErrors('at_second');

        // Video: a timestamp within the length; pins are refused.
        $comment($clip, ['at_second' => 42])->assertSessionHasNoErrors();
        $this->assertSame(42, $clip->comments()->first()->at_second);
        $comment($clip, ['at_second' => 61])->assertSessionHasErrors('at_second');
        $comment($clip, ['x' => 10, 'y' => 10])->assertSessionHasErrors(['x', 'y']);

        // A plain comment still works on both.
        $comment($image, [])->assertSessionHasNoErrors();
        $this->assertSame(2, $image->comments()->count());
        $this->assertSame(1, $clip->comments()->count());

        $this->get("/videos/{$image->id}")->assertOk()->assertSee('left: 25.5%; top: 80%', false);
        $this->get("/videos/{$clip->id}")->assertOk()->assertSee('data-time="42"', false)->assertSee('0:42');
    }

    public function test_reports_page_and_pdf_download_for_the_signed_in_creator(): void
    {
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/reports/download')->assertRedirect('/login');

        $author = User::factory()->create(['name' => 'Nadia Films']);
        $this->makeVideo($author, 'Walk cycle', 'animation')->reactions()->create(['user_id' => User::factory()->create()->id, 'value' => 1]);
        $this->makeVideo($author, 'Night shot', 'photography');
        $this->makeVideo(User::factory()->create(), 'Someone else', 'music');

        $this->actingAs($author)->get('/reports')->assertOk()
            ->assertSee('Walk cycle')->assertSee('Photography')->assertDontSee('Someone else')
            ->assertSee(route('reports.download'));

        $response = $this->actingAs($author)->get('/reports/download')->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('vipster-report-nadia-films-', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        // A creator with no posts still gets both.
        $newbie = User::factory()->create();
        $this->actingAs($newbie)->get('/reports')->assertOk()->assertSee('No posts yet');
        $this->actingAs($newbie)->get('/reports/download')->assertOk();
    }

    public function test_reports_filter_by_time_period(): void
    {
        $author = User::factory()->create();
        $fan = User::factory()->create();
        $old = $this->makeVideo($author, 'Old piece', 'animation');
        $old->forceFill(['views' => 50, 'created_at' => now()->subYears(2)])->save(); // 50 views from before views were dated

        $this->actingAs($fan)->get(route('videos.show', $old)); // a real view today is logged with its date
        $this->assertSame(1, $old->viewLogs()->count());
        $old->viewLogs()->make()->forceFill(['created_at' => now()->subYear()->startOfYear()->addMonths(5)])->save(); // mid last year
        $old->comments()->create(['user_id' => $fan->id, 'body' => 'Still great']);
        $fan->subscriptions()->attach($author);
        $this->makeVideo($author, 'Fresh piece', 'music');

        $totals = fn (string $period) => $this->actingAs($author)->get('/reports?period='.$period)->assertOk()->viewData('totals');

        $week = $totals('last-7-days');
        $this->assertSame([1, 1, 1, 1], [$week['views'], $week['posts'], $week['comments'], $week['subscribers']]);

        $lastYear = $totals('last-year');
        $this->assertSame([1, 0, 0, 0], [$lastYear['views'], $lastYear['posts'], $lastYear['comments'], $lastYear['subscribers']]);

        $this->assertSame(51, $totals('all')['views']); // all time uses the running total
        $this->assertSame(51, $totals('not-a-period')['views']); // unknown periods fall back to all time

        $this->actingAs($author)->get('/reports/download?period=this-month')->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=vipster-report-'.Str::slug($author->name).'-this-month-'.now('Asia/Jakarta')->format('Y-m-d').'.pdf');
    }

    public function test_only_owner_can_edit_title_description_and_topic(): void
    {
        $author = User::factory()->create();
        $video = $this->makeVideo($author, 'Old title', 'music');
        $changes = ['title' => 'New title', 'description' => 'New words', 'topic' => 'drawing'];

        $this->actingAs(User::factory()->create())->get("/videos/{$video->id}/edit")->assertForbidden();
        $this->put("/videos/{$video->id}", $changes)->assertForbidden();

        $this->actingAs($author)->get("/videos/{$video->id}/edit")->assertOk()->assertSee('Old title');
        $this->put("/videos/{$video->id}", ['title' => 'x', 'topic' => 'not-a-topic'])->assertSessionHasErrors('topic');
        $this->put("/videos/{$video->id}", $changes)->assertRedirect("/videos/{$video->id}");
        $this->assertSame($changes, $video->fresh()->only('title', 'description', 'topic'));
    }

    public function test_admin_can_delete_any_post_and_comment(): void
    {
        $video = $this->makeVideo(User::factory()->create());
        $comment = $video->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'spam']);
        $admin = User::factory()->create();

        $this->actingAs($admin)->delete("/comments/{$comment->id}")->assertForbidden();

        $this->artisan('user:admin', ['email' => $admin->email])->assertSuccessful();
        $this->actingAs($admin->fresh())->delete("/comments/{$comment->id}")->assertRedirect();
        $this->delete("/videos/{$video->id}")->assertRedirect();
        $this->assertSame([0, 0], [Comment::count(), Video::count()]);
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
