<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_id',
        'user_id',
        'chapter_label',
        'page_number',
        'note',
    ];

    protected $casts = [
        'book_id' => 'integer',
        'user_id' => 'integer',
        'page_number' => 'integer',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
