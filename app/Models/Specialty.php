<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Specialty extends Model
{
    protected $fillable = ['name', 'slug'];
    public $timestamps = false;

    public function doctorProfiles(): BelongsToMany
    {
        // Many specialties belong to many doctor profiles
        return $this->belongsToMany(DoctorProfile::class, 'doctor_specialty');
    }
}
