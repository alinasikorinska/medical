<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
    'name',
    'surname',        // Add this
    'email',
    'phone',          // Add this
    'profile_picture', // Add this
    'role',           // Add this
    'password',
];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

public function doctorProfile()
{
    return $this->hasOne(DoctorProfile::class);
}

public function reviews()
{
    // A doctor has many reviews
    return $this->hasMany(Review::class, 'doctor_id');
}
// Messages I sent
public function sentMessages()
{
    return $this->hasMany(Message::class, 'sender_id');
}

// Messages I received
public function receivedMessages()
{
    return $this->hasMany(Message::class, 'receiver_id');
}
// app/Models/User.php
public function averageRating()
{
    return round($this->reviews()->where('status', 'visible')->avg('rating'), 1) ?: 0;
}
public function appointments()
{
    return $this->hasMany(Appointment::class);
}
}
