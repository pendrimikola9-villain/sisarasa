<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Halaman publik & kirim ulasan (/ulasan).
     */
    public function index(Request $request): View
    {
        $query = Review::with(['user', 'store'])
            ->orderByDesc('created_at');

        if ($storeId = $request->input('store_id')) {
            $query->where('store_id', $storeId);
        }

        $reviews = $query->paginate(10)->withQueryString();
        $stores = Store::orderBy('name')->get(['id', 'name']);

        $avgRating = Review::avg('rating');
        $totalReviews = Review::count();

        return view('reviews.index', [
            'reviews' => $reviews,
            'stores' => $stores,
            'avgRating' => $avgRating ? round($avgRating, 1) : 0,
            'totalReviews' => $totalReviews,
            'selectedStore' => $storeId,
        ]);
    }

    /**
     * Simpan ulasan & saran baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_id' => ['required', 'exists:stores,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'store_id.required' => 'Pilih toko UMKM yang ingin diulas.',
            'rating.required' => 'Berikan penilaian bintang 1 sampai 5.',
            'comment.required' => 'Tuliskan ulasan atau saran Anda.',
            'comment.min' => 'Ulasan minimal 5 karakter.',
        ]);

        Review::create([
            'user_id' => auth()->id(),
            'store_id' => $validated['store_id'],
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
        ]);

        return redirect()
            ->route('reviews.index')
            ->with('success', 'Terima kasih! Ulasan & saran Anda berhasil dikirim.');
    }
}