<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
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
    'surname',
    'email',
    'phone',
    'profile_picture',
    'role',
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

protected static function booted(): void
{
    // The database deletes the user's own tickets with them, but not the messages inside.
    static::deleting(function (User $user) {
        Message::whereIn('ticket_id', Ticket::where('user_id', $user->id)->select('id'))->delete();
    });
}

/** In a transaction, so a failed delete also brings back the messages removed above. */
public function delete(): ?bool
{
    return DB::transaction(fn () => parent::delete());
}

public function isPatient(): bool
{
    return $this->role === 'patient';
}

public function isDoctor(): bool
{
    return $this->role === 'doctor';
}

public function isAdmin(): bool
{
    return $this->role === 'admin';
}

public function isSuperAdmin(): bool
{
    return $this->role === 'super-admin';
}

/** Admins and super-admins: the people who run the clinic's side of the app. */
public function isStaff(): bool
{
    return $this->isAdmin() || $this->isSuperAdmin();
}

public function doctorProfile()
{
    return $this->hasOne(DoctorProfile::class);
}

public function reviews()
{
    return $this->hasMany(Review::class, 'doctor_id');
}
public function sentMessages()
{
    return $this->hasMany(Message::class, 'sender_id');
}

public function receivedMessages()
{
    return $this->hasMany(Message::class, 'receiver_id');
}
public function averageRating()
{
    // avg() is null when the doctor has no visible reviews, and round() must not get null.
    return round((float) $this->reviews()->where('status', 'visible')->avg('rating'), 1);
}
public function appointments()
{
    return $this->hasMany(Appointment::class);
}

/**
 * Whether this user has had an appointment with the doctor that has already happened
 * and wasn't cancelled. Bookings made as a guest count when the email matches
 * and this user has verified it.
 */
public function hasVisited(User $doctor): bool
{
    return Appointment::where('doctor_id', $doctor->id)
        ->where('status', '!=', 'cancelled')
        ->where('appointment_date', '<=', now())
        ->where(function ($query) {
            $query->where('user_id', $this->id);

            if ($this->hasVerifiedEmail()) {
                $query->orWhere(function ($guest) {
                    $guest->whereNull('user_id')
                        ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $this->email)]);
                });
            }
        })
        ->exists();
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

    try {
        return Storage::disk((string) config('filesystems.avatar_disk', 'public'))->url($normalized);
    } catch (\Throwable $e) {
        return null;
    }
}
}
