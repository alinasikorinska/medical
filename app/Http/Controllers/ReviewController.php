<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewStatusRequest;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request)
{
    $doctor = $request->doctor();
    $user = $request->user();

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

public function updateStatus(UpdateReviewStatusRequest $request, Review $review)
{
    $validated = $request->validated();

    $review->update([
        'status' => $validated['status'],
        'moderated_by' => auth()->id(),
        'moderation_reason' => $validated['status'] === 'hidden'
            ? ($validated['moderation_reason'] ?? null)
            : null,
    ]);

    return back()->with('success', "Review #{$review->id} status updated to {$validated['status']}.");
}

public function destroy(Review $review)
{
    Gate::authorize('delete', $review);

    $reviewId = $review->id;
    $review->delete();

    return back()->with('success', "Review #{$reviewId} deleted permanently.");
}
}
