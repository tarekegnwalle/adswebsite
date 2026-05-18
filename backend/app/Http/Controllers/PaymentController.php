<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Ad;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'ad_id' => 'required|exists:ads,id',
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string|in:telebirr,cbe_birr,bank_transfer,cash',
            'transaction_id' => 'required|string|unique:payments',
            'premium_type' => 'required|string|in:featured,highlighted',
        ]);

        $ad = Ad::findOrFail($request->ad_id);

        // Security check: User must own the ad
        if ($ad->user_id !== $request->user()->id && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'ad_id' => $request->ad_id,
            'amount' => $request->amount,
            'payment_method' => $request->payment_method,
            'transaction_id' => $request->transaction_id,
            'status' => 'pending', // Requires admin verification
            'premium_type' => $request->premium_type,
        ]);

        return response()->json([
            'message' => 'Payment reference submitted successfully. Your promotion will be activated once verified by an admin.',
            'payment' => $payment
        ], 201);
    }

    public function myPayments(Request $request)
    {
        $payments = Payment::with('ad')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($payments);
    }
}
