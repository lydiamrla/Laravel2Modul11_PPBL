<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Book::with(['category', 'user:id,name'])->latest()->get());
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $data = $request->safe()->only([
            'category_id', 'judul', 'penulis', 'penerbit', 'harga', 'stok',
        ]);

        if ($request->hasFile('cover')) {
            $data = [...$data, ...$this->storeCover($request->file('cover'))];
        }

        $book = $request->user()->books()->create($data);

        return response()->json($book->load('category'), 201);
    }

    public function show(string $id): JsonResponse
    {
        $book = Book::with(['category', 'user:id,name'])->find($id);

        if (!$book) {
            abort(404, 'Buku tidak ditemukan');
        }

        return response()->json($book);
    }

    public function update(UpdateBookRequest $request, string $id): JsonResponse
    {
        $book = $this->findOwnedBook($request, $id);
        $data = $request->safe()->only([
            'category_id', 'judul', 'penulis', 'penerbit', 'harga', 'stok',
        ]);

        if ($request->hasFile('cover')) {
            $this->deleteCover($book);
            $data = [...$data, ...$this->storeCover($request->file('cover'))];
        } elseif ($request->boolean('remove_cover')) {
            $this->deleteCover($book);
            $data = [...$data, 'cover_path' => null, 'cover_name' => null];
        }

        $book->update($data);

        return response()->json($book->load('category'));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $book = $this->findOwnedBook($request, $id);
        $this->deleteCover($book);
        $book->delete();

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }

    public function cover(string $id): StreamedResponse
    {
        $book = Book::find($id);

        if (!$book) {
            abort(404, 'Buku tidak ditemukan');
        }

        if (!$book->cover_path || !Storage::disk('local')->exists($book->cover_path)) {
            abort(404, 'Sampul buku tidak ditemukan');
        }

        return Storage::disk('local')->response($book->cover_path, $book->cover_name, [], 'inline');
    }

    private function findOwnedBook(Request $request, string $id): Book
    {
        $book = Book::find($id);

        if (!$book) {
            abort(404, 'Buku tidak ditemukan');
        }

        if ($book->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah buku ini');
        }

        return $book;
    }

    private function storeCover(UploadedFile $file): array
    {
        return [
            'cover_path' => $file->store('covers', 'local'),
            'cover_name' => $file->getClientOriginalName(),
        ];
    }

    private function deleteCover(Book $book): void
    {
        if ($book->cover_path) {
            Storage::disk('local')->delete($book->cover_path);
        }
    }
}