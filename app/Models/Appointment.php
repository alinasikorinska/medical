<?php

// app/Models/Appointment.php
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
    ];

    public function doctor() {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function patient() {
        return $this->belongsTo(User::class, 'user_id');
    }
}
