<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'description', 'video_path', 'thumbnail_path', 'duration'])]
class Video extends Model
{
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
    public static function recommended(int $limit = 24, ?int $exceptId = null): Collection
    {
        return static::withStats()
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->latest()->take(200)->get()
            ->sortByDesc(function (Video $v) {
                $engagement = 1 + $v->views + 10 * $v->likes_count - 5 * $v->dislikes_count + 5 * $v->comments_count;
                $hours = $v->created_at->diffInHours(now(), true);

                return $engagement / (($hours + 2) ** 1.5);
            })
            ->take($limit)->values();
    }

    public function videoUrl(): string
    {
        return Storage::disk('public')->url($this->video_path);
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
