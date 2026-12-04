<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Specialty extends Model
{
    protected $fillable = ['name', 'description'];

    public function doctors()
    {
        return $this->belongsToMany(DoctorProfile::class, 'doctor_specialty', 'specialty_id', 'doctor_profile_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
