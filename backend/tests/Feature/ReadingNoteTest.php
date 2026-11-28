<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReadingNoteTest extends TestCase
{
    use RefreshDatabase;

    private function createBook(string $status = 'reading'): Book
    {
        return Book::create([
            'title' => 'Laskar Pelangi',
            'author' => 'Andrea Hirata',
            'type' => 'novel',
            'published_year' => 2005,
            'status' => $status,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_reading_notes(): void
    {
        $book = $this->createBook('reading');

        $this->getJson("/api/books/{$book->id}/notes")->assertStatus(401);
        $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 1',
            'page_number' => 10,
        ])->assertStatus(401);
        $this->deleteJson("/api/books/{$book->id}/notes/1")->assertStatus(401);
    }

    public function test_cannot_add_reading_note_to_unread_book(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook('unread');
        Sanctum::actingAs($user);

        $response = $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 1',
            'page_number' => 12,
            'note' => 'Mulai membaca halaman awal',
        ]);

        $response->assertStatus(422)
                 ->assertJsonPath('status', 'error')
                 ->assertJsonPath('message', 'Catatan baca hanya dapat ditambahkan untuk buku berstatus reading atau completed.');

        $this->assertDatabaseCount('reading_notes', 0);
    }

    public function test_fourth_reading_note_for_same_book_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook('reading');
        Sanctum::actingAs($user);

        $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 1',
            'page_number' => 10,
            'note' => 'Pengenalan tokoh',
        ])->assertStatus(201);

        $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 2',
            'page_number' => 25,
            'note' => 'Konflik awal',
        ])->assertStatus(201);

        $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 3',
            'page_number' => 40,
            'note' => null,
        ])->assertStatus(201);

        $fourthResponse = $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 4',
            'page_number' => 55,
            'note' => 'Harus ditolak karena melebihi batas 3 catatan',
        ]);

        $fourthResponse->assertStatus(422)
                       ->assertJsonPath('status', 'error')
                       ->assertJsonPath('message', 'Maksimal 3 catatan baca per buku telah tercapai.');

        $this->assertDatabaseCount('reading_notes', 3);
    }

    public function test_duplicate_page_number_for_same_user_and_book_is_rejected_with_422(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $book = $this->createBook('completed');

        Sanctum::actingAs($userA);
        $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 1',
            'page_number' => 15,
            'note' => 'Catatan pengguna A',
        ])->assertStatus(201);

        $duplicateResponse = $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 1 (ulang)',
            'page_number' => 15,
            'note' => 'Halaman sama oleh pengguna yang sama',
        ]);

        $duplicateResponse->assertStatus(422)
                          ->assertJsonValidationErrors(['page_number']);

        // Pengguna lain tetap boleh mencatat halaman yang sama pada buku katalog bersama
        Sanctum::actingAs($userB);
        $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 1',
            'page_number' => 15,
            'note' => 'Catatan pengguna B pada halaman yang sama',
        ])->assertStatus(201);

        $this->assertDatabaseCount('reading_notes', 2);
    }

    public function test_user_can_list_sorted_notes_and_delete_to_free_quota(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook('reading');
        Sanctum::actingAs($user);

        $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 3',
            'page_number' => 30,
        ])->assertStatus(201);

        $firstCreated = $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 1',
            'page_number' => 10,
        ])->assertStatus(201);

        $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 2',
            'page_number' => 20,
        ])->assertStatus(201);

        $listResponse = $this->getJson("/api/books/{$book->id}/notes");
        $listResponse->assertStatus(200)
                     ->assertJsonCount(3, 'data')
                     ->assertJsonPath('data.0.page_number', 10)
                     ->assertJsonPath('data.1.page_number', 20)
                     ->assertJsonPath('data.2.page_number', 30)
                     ->assertJsonPath('meta.count', 3)
                     ->assertJsonPath('meta.max_notes', 3);

        $noteId = $firstCreated->json('data.id');
        $this->deleteJson("/api/books/{$book->id}/notes/{$noteId}")
             ->assertStatus(200);

        $this->assertDatabaseMissing('reading_notes', ['id' => $noteId]);

        $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 5',
            'page_number' => 45,
        ])->assertStatus(201);
    }

    public function test_user_cannot_delete_another_users_reading_note(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $book = $this->createBook('reading');

        Sanctum::actingAs($owner);
        $created = $this->postJson("/api/books/{$book->id}/notes", [
            'chapter_label' => 'Bab 1',
            'page_number' => 12,
        ])->assertStatus(201);

        $noteId = $created->json('data.id');

        Sanctum::actingAs($intruder);
        $this->deleteJson("/api/books/{$book->id}/notes/{$noteId}")
             ->assertStatus(403);

        $this->assertDatabaseHas('reading_notes', ['id' => $noteId]);
    }
}
