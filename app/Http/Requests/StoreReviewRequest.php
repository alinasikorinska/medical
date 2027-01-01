<?php

namespace App\Http\Requests;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;

class StoreReviewRequest extends FormRequest
{
    private ?User $doctor = null;

    /**
     * The {id} in the URL must belong to a doctor. Anything else is a 404,
     * so reviews can't be attached to patients or admins.
     */
    public function doctor(): User
    {
        return $this->doctor ??= User::where('role', 'doctor')->findOrFail($this->route('id'));
    }

    /** People who may not review go back to the page with the reason, not to a 403 page. */
    public function authorize(): bool
    {
        $response = Gate::inspect('create', [Review::class, $this->doctor()]);

        if ($response->denied()) {
            throw new HttpResponseException(back()->with('warning', $response->message()));
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:500',
        ];
    }
}
