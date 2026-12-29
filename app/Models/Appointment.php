<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'user_id', 'full_name', 'email', 'phone', 
        'doctor_id', 'appointment_date', 'status', 'notes', 'doctor_comments'
    ];

    protected $casts = [
        'appointment_date' => 'datetime',
        'active_slot' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Keep active_slot in step with the date and status on every save.
        // The unique index on (doctor_id, active_slot) then stops double bookings,
        // and setting it to NULL on cancel frees the slot again.
        static::saving(function (Appointment $appointment) {
            $appointment->active_slot = $appointment->status === 'cancelled'
                ? null
                : $appointment->appointment_date;
        });
    }

    public function doctor() {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function patient() {
        return $this->belongsTo(User::class, 'user_id');
    }
}
