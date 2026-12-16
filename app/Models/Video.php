<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'description', 'topic', 'media_type', 'media_path', 'thumbnail_path', 'duration'])]
class Video extends Model
{
    /** Upload types accepted for a post: video, image or MP3. */
    public const MIME_TYPES = [
        'video/mp4', 'video/webm', 'video/ogg',
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'audio/mpeg',
    ];

    /** Topics, kept in alphabetical order for the dropdown. color = text, bg = dark shade of the same hue. */
    public const TOPICS = [
        '3d-art' => ['label' => '3D Art', 'color' => '#7DD3FC', 'bg' => '#082F49'],
        'animation' => ['label' => 'Animation', 'color' => '#FDBA74', 'bg' => '#431407'],
        'architecture' => ['label' => 'Architecture', 'color' => '#CBD5E1', 'bg' => '#1E293B'],
        'calligraphy' => ['label' => 'Calligraphy', 'color' => '#D6D3D1', 'bg' => '#292524'],
        'comics' => ['label' => 'Comics', 'color' => '#FDE047', 'bg' => '#422006'],
        'concept-art' => ['label' => 'Concept Art', 'color' => '#C4B5FD', 'bg' => '#2E1065'],
        'dance' => ['label' => 'Dance', 'color' => '#F9A8D4', 'bg' => '#500724'],
        'digital-painting' => ['label' => 'Digital Painting', 'color' => '#6EE7B7', 'bg' => '#022C22'],
        'drawing' => ['label' => 'Drawing', 'color' => '#E4E4E7', 'bg' => '#27272A'],
        'fashion' => ['label' => 'Fashion', 'color' => '#FDA4AF', 'bg' => '#4C0519'],
        'film' => ['label' => 'Film', 'color' => '#FCD34D', 'bg' => '#451A03'],
        'graphic-design' => ['label' => 'Graphic Design', 'color' => '#93C5FD', 'bg' => '#172554'],
        'illustration' => ['label' => 'Illustration', 'color' => '#F0ABFC', 'bg' => '#4A044E'],
        'motion-graphics' => ['label' => 'Motion Graphics', 'color' => '#67E8F9', 'bg' => '#083344'],
        'music' => ['label' => 'Music', 'color' => '#FCA5A5', 'bg' => '#450A0A'],
        'painting' => ['label' => 'Painting', 'color' => '#E7C9A9', 'bg' => '#2A1E14'],
        'photography' => ['label' => 'Photography', 'color' => '#5EEAD4', 'bg' => '#042F2E'],
        'pixel-art' => ['label' => 'Pixel Art', 'color' => '#BEF264', 'bg' => '#1A2E05'],
        'sculpture' => ['label' => 'Sculpture', 'color' => '#86EFAC', 'bg' => '#052E16'],
        'songwriting' => ['label' => 'Songwriting', 'color' => '#D9E4A6', 'bg' => '#262B0E'],
        'typography' => ['label' => 'Typography', 'color' => '#A5B4FC', 'bg' => '#1E1B4B'],
        'ui-ux-design' => ['label' => 'UI/UX Design', 'color' => '#D8B4FE', 'bg' => '#3B0764'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function viewLogs(): HasMany
    {
        return $this->hasMany(VideoView::class);
    }

    /** Eager-loads the author plus like, dislike and comment counts. */
    public function scopeWithStats(Builder $query): void
    {
        $query->with('user')->withCount([
            'comments',
            'reactions as likes_count' => fn ($q) => $q->where('value', 1),
            'reactions as dislikes_count' => fn ($q) => $q->where('value', -1),
        ]);
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q
            ->where('title', 'like', "%{$term}%")
            ->orWhere('description', 'like', "%{$term}%")
            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")));
    }

    /**
     * Engagement score decayed by age, so new videos with some traction rise to the top.
     * shortcut: scores the 200 newest videos in PHP; move to SQL or a cached column past a few thousand videos.
     */
    public static function recommended(int $limit = 24, ?int $exceptId = null, ?string $topic = null): Collection
    {
        return static::withStats()
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->when($topic, fn ($q) => $q->where('topic', $topic))
            ->latest()->take(200)->get()
            ->sortByDesc(function (Video $v) {
                $engagement = 1 + $v->views + 10 * $v->likes_count - 5 * $v->dislikes_count + 5 * $v->comments_count;
                $hours = $v->created_at->diffInHours(now(), true);

                return $engagement / (($hours + 2) ** 1.5);
            })
            ->take($limit)->values();
    }

    /** Reddit-style score: upvotes minus downvotes. Needs likes_count and dislikes_count loaded. */
    public function score(): int
    {
        return $this->likes_count - $this->dislikes_count;
    }

    public function mediaUrl(): string
    {
        return Storage::disk('public')->url($this->media_path);
    }

    /** Label and colors of this post's topic, or null for posts made before topics existed. */
    public function topicInfo(): ?array
    {
        return self::TOPICS[$this->topic] ?? null;
    }

    public function thumbnailUrl(): string
    {
        return Storage::disk('public')->url($this->thumbnail_path);
    }

    public function durationLabel(): ?string
    {
        return $this->duration === null ? null : sprintf('%d:%02d', intdiv($this->duration, 60), $this->duration % 60);
    }
}
