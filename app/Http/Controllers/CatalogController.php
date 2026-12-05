<?php

namespace App\Http\Controllers;

use App\Enums\BookCopyStatus;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

/**
 * Public-facing catalog browsing (spec §41 "Semua User > Katalog"). Read
 * only, available to every authenticated user regardless of permission —
 * not gated by BookPolicy (that guards the Master Data admin screen).
 */
class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category');

        $categories = Category::query()
            ->withCount(['books as active_books_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        // Halaman depan katalog = pilihan Jenis Hak. Daftar berkas baru tampil
        // setelah memilih jenis hak, mencari, atau menekan "Semua Berkas".
        if ($search === '' && ! $categoryId && ! $request->boolean('all')) {
            return view('catalog.index', ['books' => null, 'categories' => $categories]);
        }

        $books = Book::query()
            ->where('is_active', true)
            ->with('category')
            ->withCount(['copies as available_count' => fn ($q) => $q->where('status', BookCopyStatus::AVAILABLE)])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$search}%")
                ->orWhere('no_hak', 'like', "%{$search}%")
                ->orWhere('no_su', 'like', "%{$search}%")
                ->orWhere('nama_pemilik', 'like', "%{$search}%")))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'books' => $books,
            'categories' => $categories,
        ]);
    }

    public function show(Book $book)
    {
        abort_unless($book->is_active, 404);

        $book->load('category');

        return view('catalog.show', [
            'book' => $book,
            'availableCopies' => $book->copies()->where('status', BookCopyStatus::AVAILABLE)->count(),
        ]);
    }
}
