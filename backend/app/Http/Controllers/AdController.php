<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class AdController extends Controller
{
    public function index(Request $request)
    {
        $query = Ad::with(['category', 'user'])->where('status', 'active');

        // Filter by keyword
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by category slug
        if ($request->has('category') && $request->category !== null && $request->category !== '') {
            $categorySlug = $request->category;
            $query->whereHas('category', function($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        // Filter by location
        if ($request->has('location') && $request->location !== null && $request->location !== '') {
            $query->where('location', $request->location);
        }

        // Filter by price range
        if ($request->has('price_min') && $request->price_min !== null && $request->price_min !== '') {
            $query->where('price', '>=', (float) $request->price_min);
        }
        if ($request->has('price_max') && $request->price_max !== null && $request->price_max !== '') {
            $query->where('price', '<=', (float) $request->price_max);
        }

        // Sorting
        $sort = $request->get('sort', 'newest');
        if ($sort === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } elseif ($sort === 'popular') {
            $query->orderBy('views', 'desc');
        } else {
            $query->orderBy('created_at', 'desc'); // newest
        }

        // Paginate for fast rendering on slow mobile networks
        $perPage = $request->get('per_page', 12);
        $ads = $query->paginate($perPage);

        return response()->json($ads);
    }

    public function show($id)
    {
        $ad = Ad::with(['category', 'user'])->findOrFail($id);

        // Increment view count securely
        $ad->increment('views');

        // Find 4 related ads in same category (excluding current)
        $relatedAds = Ad::where('category_id', $ad->category_id)
            ->where('id', '!=', $ad->id)
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->limit(4)
            ->get();

        return response()->json([
            'ad' => $ad,
            'related' => $relatedAds
        ]);
    }

    public function store(Request $request)
    {
        $rules = [
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'price' => 'nullable|numeric|min:0',
            'is_negotiable' => 'boolean',
            'location' => 'required|string',
            'phone' => 'required|string',
            'email' => 'nullable|email',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048', // max 2MB per image
        ];

        // Standard users no longer require payment validation to register & post
        $isAdmin = $request->user()->role === 'admin';

        $request->validate($rules);

        $imageUrls = [];
        if ($request->hasFile('images')) {
            $files = $request->file('images');
            // limit to 10 images
            $files = array_slice($files, 0, 10);
            foreach ($files as $file) {
                $path = $file->store('ads', 'public');
                $imageUrls[] = Storage::url($path);
            }
        }

        // Listings require admin approval by default, unless posted by an admin
        $status = $isAdmin ? 'active' : 'pending'; 

        $specs = null;
        if ($request->filled('specifications')) {
            $specs = is_array($request->specifications) 
                ? $request->specifications 
                : json_decode($request->specifications, true);
        }

        $ad = Ad::create([
            'user_id' => $request->user()->id,
            'category_id' => $request->category_id,
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . uniqid(),
            'description' => $request->description,
            'price' => $request->price,
            'is_negotiable' => $request->is_negotiable ?? false,
            'location' => $request->location,
            'phone' => $request->phone,
            'email' => $request->email,
            'images' => $imageUrls,
            'status' => $status,
            'premium_type' => 'free',
            'views' => 0,
            'specifications' => $specs,
        ]);

        $message = $status === 'active' 
            ? 'Listing published successfully.' 
            : 'Listing submitted successfully and is pending administrator approval.';

        return response()->json([
            'message' => $message,
            'ad' => $ad
        ], 201);
    }

    public function update(Request $request, Ad $ad)
    {
        // Check permissions
        if ($request->user()->id !== $ad->user_id && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'price' => 'nullable|numeric|min:0',
            'is_negotiable' => 'boolean',
            'location' => 'required|string',
            'phone' => 'required|string',
            'email' => 'nullable|email',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $imageUrls = $ad->images ?? [];

        // If user uploaded new images
        if ($request->hasFile('images')) {
            $files = $request->file('images');
            $files = array_slice($files, 0, 10);
            
            // Optional: delete old images from storage
            foreach ($imageUrls as $oldUrl) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $oldUrl));
            }
            
            $imageUrls = [];
            foreach ($files as $file) {
                $path = $file->store('ads', 'public');
                $imageUrls[] = Storage::url($path);
            }
        }

        $specs = $ad->specifications;
        if ($request->has('specifications')) {
            $specs = is_array($request->specifications) 
                ? $request->specifications 
                : json_decode($request->specifications, true);
        }

        $ad->update([
            'category_id' => $request->category_id,
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . uniqid(),
            'description' => $request->description,
            'price' => $request->price,
            'is_negotiable' => $request->is_negotiable ?? false,
            'location' => $request->location,
            'phone' => $request->phone,
            'email' => $request->email,
            'images' => $imageUrls,
            'specifications' => $specs,
        ]);

        return response()->json([
            'message' => 'Ad updated successfully.',
            'ad' => $ad
        ]);
    }

    public function destroy(Request $request, Ad $ad)
    {
        if ($request->user()->id !== $ad->user_id && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        // Delete images from disk
        if ($ad->images) {
            foreach ($ad->images as $url) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $url));
            }
        }

        $ad->delete();

        return response()->json([
            'message' => 'Ad deleted successfully.'
        ]);
    }

    public function myAds(Request $request)
    {
        $ads = Ad::with('category')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($ads);
    }

    public function toggleFavorite(Request $request, Ad $ad)
    {
        $user = $request->user();
        $exists = $user->favoriteAds()->where('ad_id', $ad->id)->exists();

        if ($exists) {
            $user->favoriteAds()->detach($ad->id);
            $favorited = false;
        } else {
            $user->favoriteAds()->attach($ad->id);
            $favorited = true;
        }

        return response()->json([
            'favorited' => $favorited,
            'message' => $favorited ? 'Ad added to favorites.' : 'Ad removed from favorites.'
        ]);
    }

    public function myFavorites(Request $request)
    {
        $favorites = $request->user()
            ->favoriteAds()
            ->with(['category', 'user'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($favorites);
    }

    public function getFeatured()
    {
        // Get featured and highlighted ads to display on homepage sliders
        $featured = Ad::with(['category', 'user'])
            ->where('status', 'active')
            ->whereIn('premium_type', ['featured', 'highlighted'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json($featured);
    }

    public function getLatest()
    {
        // Get newest ads
        $latest = Ad::with(['category', 'user'])
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json($latest);
    }

    public function markAsSold(Request $request, Ad $ad)
    {
        if ($request->user()->id !== $ad->user_id && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $ad->update(['status' => 'sold']);

        return response()->json([
            'message' => 'Ad marked as sold.',
            'ad' => $ad
        ]);
    }
}
