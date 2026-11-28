<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('chapter_label', 50);
            $table->unsignedInteger('page_number');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'book_id', 'page_number'], 'reading_notes_user_book_page_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_notes');
    }
};
