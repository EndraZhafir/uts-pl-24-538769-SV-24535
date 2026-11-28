<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\ReadingNote;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ReadingNoteController extends Controller
{
    private const MAX_NOTES_PER_BOOK = 3;

    public function index(Request $request, $bookId)
    {
        $book = Book::find($bookId);

        if (! $book) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data buku tidak ditemukan.',
            ], 404);
        }

        $notes = ReadingNote::where('book_id', $book->id)
            ->where('user_id', $request->user()->id)
            ->orderBy('page_number', 'asc')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar catatan baca berhasil diambil.',
            'data' => $notes,
            'meta' => [
                'count' => $notes->count(),
                'max_notes' => self::MAX_NOTES_PER_BOOK,
            ],
        ], 200);
    }

    public function store(Request $request, $bookId)
    {
        $book = Book::find($bookId);

        if (! $book) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data buku tidak ditemukan.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'chapter_label' => 'required|string|max:50',
            'page_number' => 'required|integer|min:1',
            'note' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi catatan baca gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($book->status === 'unread') {
            return response()->json([
                'status' => 'error',
                'message' => 'Catatan baca hanya dapat ditambahkan untuk buku berstatus reading atau completed.',
                'errors' => [
                    'book_status' => [
                        'Catatan baca hanya dapat ditambahkan untuk buku berstatus reading atau completed.',
                    ],
                ],
            ], 422);
        }

        $user = $request->user();

        $existingCount = ReadingNote::where('book_id', $book->id)
            ->where('user_id', $user->id)
            ->count();

        if ($existingCount >= self::MAX_NOTES_PER_BOOK) {
            return response()->json([
                'status' => 'error',
                'message' => 'Maksimal 3 catatan baca per buku telah tercapai.',
                'errors' => [
                    'limit' => [
                        'Maksimal 3 catatan baca per buku telah tercapai.',
                    ],
                ],
            ], 422);
        }

        $duplicateValidator = Validator::make($request->all(), [
            'page_number' => [
                Rule::unique('reading_notes', 'page_number')->where(function ($query) use ($book, $user) {
                    return $query->where('book_id', $book->id)
                                 ->where('user_id', $user->id);
                }),
            ],
        ], [
            'page_number.unique' => 'Halaman ini sudah memiliki catatan baca pada buku tersebut.',
        ]);

        if ($duplicateValidator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Halaman ini sudah memiliki catatan baca pada buku tersebut.',
                'errors' => $duplicateValidator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $noteText = isset($validated['note']) && trim((string) $validated['note']) !== ''
            ? trim((string) $validated['note'])
            : null;

        try {
            $readingNote = ReadingNote::create([
                'book_id' => $book->id,
                'user_id' => $user->id,
                'chapter_label' => trim($validated['chapter_label']),
                'page_number' => (int) $validated['page_number'],
                'note' => $noteText,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Halaman ini sudah memiliki catatan baca pada buku tersebut.',
                'errors' => [
                    'page_number' => ['Halaman ini sudah memiliki catatan baca pada buku tersebut.'],
                ],
            ], 422);
        }

        Log::info('Reading note created', [
            'actor_id' => $user->id,
            'actor_name' => $user->name,
            'book_id' => $book->id,
            'reading_note_id' => $readingNote->id,
            'page_number' => $readingNote->page_number,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Catatan baca berhasil ditambahkan.',
            'data' => $readingNote,
        ], 201);
    }

    public function destroy(Request $request, $bookId, $noteId)
    {
        $book = Book::find($bookId);

        if (! $book) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data buku tidak ditemukan.',
            ], 404);
        }

        $readingNote = ReadingNote::where('book_id', $book->id)->find($noteId);

        if (! $readingNote) {
            return response()->json([
                'status' => 'error',
                'message' => 'Catatan baca tidak ditemukan.',
            ], 404);
        }

        if ($readingNote->user_id !== $request->user()->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki izin untuk menghapus catatan ini.',
            ], 403);
        }

        $readingNote->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Catatan baca berhasil dihapus.',
        ], 200);
    }
}
