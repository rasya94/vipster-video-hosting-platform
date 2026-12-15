<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'video_id', 'value'])]
class Reaction extends Model
{
    public const LIKE = 1;
    public const DISLIKE = -1;
}
