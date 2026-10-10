<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lesson extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'teacher_id',
        'title',
        'subject',
        'content',
    ];

    /**
     * Get the teacher who owns the lesson.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
