<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'author',
        'type',
        'published_year',
        'status',
    ];

    protected $casts = [
        'published_year' => 'integer',
    ];

    public function readingNotes(): HasMany
    {
        return $this->hasMany(ReadingNote::class);
    }
}
