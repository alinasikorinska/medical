<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, $doctorId)
{
    $request->validate([
        'rating' => 'required|integer|min:1|max:5',
        'comment' => 'required|string|max:500',
    ]);

    // Create the review
    \App\Models\Review::create([
        'user_id' => auth()->id(),
        'doctor_id' => $doctorId,
        'rating' => $request->rating,
        'comment' => $request->comment,
        'status' => 'visible',
    ]);

    return back()->with('success', 'Review posted successfully!');
}

public function updateStatus(Request $request, \App\Models\Review $review)
{
    $user = auth()->user();
    if (!$user || !in_array($user->role, ['admin', 'super-admin'], true)) {
        abort(403);
    }

    $validated = $request->validate([
        'status' => 'required|in:visible,hidden',
        'moderation_reason' => 'nullable|string|max:500',
    ]);

    $review->update([
        'status' => $validated['status'],
        'moderated_by' => $user->id,
        'moderation_reason' => $validated['status'] === 'hidden'
            ? ($validated['moderation_reason'] ?? null)
            : null,
    ]);

    return back()->with('success', "Review #{$review->id} status updated to {$validated['status']}.");
}

public function destroy(\App\Models\Review $review)
{
    $user = auth()->user();
    if (!$user || $user->role !== 'super-admin') {
        abort(403);
    }

    $reviewId = $review->id;
    $review->delete();

    return back()->with('success', "Review #{$reviewId} deleted permanently.");
}
}
