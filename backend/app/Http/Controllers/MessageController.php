<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Ad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // Fetch user's conversation threads. Group by partner user and ad.
        // We find all messages where current user is sender or receiver.
        $messages = Message::with(['sender', 'receiver', 'ad'])
            ->where(function($query) use ($userId) {
                $query->where('sender_id', $userId)
                      ->orWhere('receiver_id', $userId);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        // Group conversations by unique (ad_id + partner_id) to return clean threads
        $threads = [];
        foreach ($messages as $msg) {
            $partner = $msg->sender_id === $userId ? $msg->receiver : $msg->sender;
            
            if (!$partner || !$msg->ad) continue;

            $key = $msg->ad_id . '_' . $partner->id;

            if (!isset($threads[$key])) {
                // Calculate unread count in this thread
                $unreadCount = Message::where('ad_id', $msg->ad_id)
                    ->where('sender_id', $partner->id)
                    ->where('receiver_id', $userId)
                    ->where('is_read', false)
                    ->count();

                $threads[$key] = [
                    'ad' => $msg->ad,
                    'partner' => $partner,
                    'last_message' => $msg->message,
                    'last_message_time' => $msg->created_at,
                    'unread_count' => $unreadCount,
                ];
            }
        }

        return response()->json(array_values($threads));
    }

    public function showConversation(Request $request, $adId, $partnerId)
    {
        $userId = $request->user()->id;

        // Mark messages as read
        Message::where('ad_id', $adId)
            ->where('sender_id', $partnerId)
            ->where('receiver_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        // Get full chat history between current user and partner about this ad
        $history = Message::with(['sender', 'receiver'])
            ->where('ad_id', $adId)
            ->where(function($q) use ($userId, $partnerId) {
                $q->where(function($sub) use ($userId, $partnerId) {
                    $sub->where('sender_id', $userId)->where('receiver_id', $partnerId);
                })->orWhere(function($sub) use ($userId, $partnerId) {
                    $sub->where('sender_id', $partnerId)->where('receiver_id', $userId);
                });
            })
            ->orderBy('created_at', 'asc')
            ->get();

        $ad = Ad::findOrFail($adId);

        return response()->json([
            'ad' => $ad,
            'messages' => $history
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'ad_id' => 'required|exists:ads,id',
            'receiver_id' => 'required|exists:users,id',
            'message' => 'required|string|max:1000',
        ]);

        $senderId = $request->user()->id;

        if ($senderId == $request->receiver_id) {
            return response()->json(['message' => 'You cannot message yourself.'], 422);
        }

        $message = Message::create([
            'sender_id' => $senderId,
            'receiver_id' => $request->receiver_id,
            'ad_id' => $request->ad_id,
            'message' => $request->message,
            'is_read' => false,
        ]);

        return response()->json([
            'message' => 'Message sent successfully',
            'chat_message' => $message->load(['sender', 'receiver'])
        ], 201);
    }
}
