<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, $doctorId)
{
    // The {id} in the URL must belong to a doctor. Anything else is a 404,
    // so reviews can't be attached to patients or admins.
    $doctor = User::where('role', 'doctor')->findOrFail($doctorId);

    $user = $request->user();
    if ($user->role !== 'patient') {
        return back()->with('warning', 'Only patients can leave reviews.');
    }

    // Reviews come only from people who have actually seen this doctor.
    if (!$user->hasVisited($doctor)) {
        return back()->with('warning', 'You can review this doctor after your appointment.');
    }

    $request->validate([
        'rating' => 'required|integer|min:1|max:5',
        'comment' => 'required|string|max:500',
    ]);

    // Checked here for a friendly message. The unique index on (doctor_id, user_id)
    // still stops a duplicate if two requests arrive at the same moment.
    $alreadyReviewed = Review::where('doctor_id', $doctor->id)
        ->where('user_id', $user->id)
        ->exists();
    if ($alreadyReviewed) {
        return back()->with('warning', 'You have already reviewed this specialist.');
    }

    try {
        Review::create([
            'user_id' => $user->id,
            'doctor_id' => $doctor->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'status' => 'visible',
        ]);
    } catch (UniqueConstraintViolationException $e) {
        return back()->with('warning', 'You have already reviewed this specialist.');
    }

    return back()->with('success', 'Review posted successfully!');
}

public function updateStatus(Request $request, Review $review)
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

public function destroy(Review $review)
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
