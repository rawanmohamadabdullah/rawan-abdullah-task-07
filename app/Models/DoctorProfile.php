<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class DoctorProfile extends Model
{
    protected $fillable = ['user_id', 'appointment_duration_minutes'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function specialties()
    {
        return $this->belongsToMany(Specialty::class, 'doctor_specialty', 'doctor_profile_id', 'specialty_id');
    }

    public function workingHours()
    {
        return $this->hasMany(DoctorWorkingHour::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
