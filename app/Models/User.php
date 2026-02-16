<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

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

    protected $appends = [
        'profile_picture_url',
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

public function getProfilePictureUrlAttribute(): ?string
{
    $value = (string) ($this->profile_picture ?? '');
    if ($value === '') {
        return null;
    }

    if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
        return $value;
    }

    $normalized = ltrim(str_replace('\\', '/', $value), '/');
    if (str_starts_with($normalized, 'storage/')) {
        $normalized = substr($normalized, strlen('storage/'));
    }
    if (str_starts_with($normalized, 'app/public/')) {
        $normalized = substr($normalized, strlen('app/public/'));
    }
    if (str_starts_with($normalized, 'storage/app/public/')) {
        $normalized = substr($normalized, strlen('storage/app/public/'));
    }

    return Storage::disk('public')->url($normalized);
}
}
