<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'body', 'x', 'y', 'at_second'])]
class Comment extends Model
{
    protected function casts(): array
    {
        return ['x' => 'float', 'y' => 'float', 'at_second' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /** True when the comment is pinned to a point on an image. */
    public function isPinned(): bool
    {
        return $this->x !== null && $this->y !== null;
    }

    public function timeLabel(): ?string
    {
        return $this->at_second === null ? null : sprintf('%d:%02d', intdiv($this->at_second, 60), $this->at_second % 60);
    }
}
