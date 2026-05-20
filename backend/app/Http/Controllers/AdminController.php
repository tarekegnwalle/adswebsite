<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\User;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AdminController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                if ($request->user() && $request->user()->role === 'admin') {
                    return $next($request);
                }
                return response()->json(['message' => 'Access denied. Administrator privileges required.'], 403);
            }),
        ];
    }

    public function stats()
    {
        $totalUsers = User::count();
        $totalAds = Ad::count();
        $pendingAds = Ad::where('status', 'pending')->count();
        
        // Sum verified payments
        $totalIncome = Payment::where('status', 'completed')->sum('amount');
        
        // Count pending payments
        $pendingPayments = Payment::where('status', 'pending')->count();

        // Recent listings
        $recentAds = Ad::with(['category', 'user'])->orderBy('created_at', 'desc')->limit(5)->get();

        // Recent users
        $recentUsers = User::orderBy('created_at', 'desc')->limit(5)->get();

        return response()->json([
            'metrics' => [
                'total_users' => $totalUsers,
                'total_ads' => $totalAds,
                'pending_ads' => $pendingAds,
                'total_income' => $totalIncome,
                'pending_payments' => $pendingPayments,
            ],
            'recent_ads' => $recentAds,
            'recent_users' => $recentUsers,
        ]);
    }

    public function ads(Request $request)
    {
        $query = Ad::with(['category', 'user']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('title', 'like', "%{$search}%");
        }

        $ads = $query->orderBy('created_at', 'desc')->paginate(20);
        return response()->json($ads);
    }

    public function approveAd(Ad $ad)
    {
        $ad->update(['status' => 'active']);
        return response()->json([
            'message' => 'Ad approved successfully.',
            'ad' => $ad
        ]);
    }

    public function rejectAd(Ad $ad)
    {
        $ad->update(['status' => 'rejected']);
        return response()->json([
            'message' => 'Ad rejected/blocked.',
            'ad' => $ad
        ]);
    }

    public function users()
    {
        $users = User::withCount('ads')->orderBy('created_at', 'desc')->get();
        return response()->json($users);
    }

    public function banUser(User $user)
    {
        if ($user->role === 'admin') {
            return response()->json(['message' => 'Cannot ban an administrator.'], 400);
        }

        $newStatus = $user->status === 'active' ? 'banned' : 'active';
        $user->update(['status' => $newStatus]);

        // If banned, block all their ads too
        if ($newStatus === 'banned') {
            Ad::where('user_id', $user->id)->update(['status' => 'rejected']);
        } else {
            Ad::where('user_id', $user->id)->where('status', 'rejected')->update(['status' => 'active']);
        }

        return response()->json([
            'message' => "User status updated to {$newStatus}.",
            'user' => $user
        ]);
    }

    public function payments()
    {
        $payments = Payment::with(['user', 'ad'])->orderBy('created_at', 'desc')->get();
        return response()->json($payments);
    }

    public function verifyPayment(Request $request, Payment $payment)
    {
        $request->validate([
            'status' => 'required|string|in:completed,failed',
        ]);

        $status = $request->status;

        DB: // Wait, we can use DB transactions to be absolutely bulletproof
        \Illuminate\Support\Facades\DB::transaction(function () use ($payment, $status) {
            $payment->update(['status' => $status]);

            if ($status === 'completed') {
                // Activate the premium boost on the associated ad and publish it!
                $ad = $payment->ad;
                $ad->update([
                    'premium_type' => $payment->premium_type,
                    'status' => 'active'
                ]);
            }
        });

        return response()->json([
            'message' => "Payment reference status updated to {$status}.",
            'payment' => $payment->load(['user', 'ad'])
        ]);
    }

    public function deleteAd(Ad $ad)
    {
        // Delete images from disk if present
        if ($ad->images) {
            foreach ($ad->images as $url) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete(str_replace('/storage/', '', $url));
            }
        }

        $ad->delete();

        return response()->json([
            'message' => 'Ad deleted successfully by administrator.'
        ]);
    }

    public function deleteUser(User $user)
    {
        if ($user->role === 'admin') {
            return response()->json(['message' => 'Cannot delete an administrator.'], 400);
        }

        // Delete all ad images for this user first so we don't leave orphaned files on disk
        $ads = Ad::where('user_id', $user->id)->get();
        foreach ($ads as $ad) {
            if ($ad->images) {
                foreach ($ad->images as $url) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete(str_replace('/storage/', '', $url));
                }
            }
        }

        // Delete user. DB cascades will handle ads, payments, messages, etc.
        $user->delete();

        return response()->json([
            'message' => 'User and all associated ads were successfully deleted.'
        ]);
    }
}
