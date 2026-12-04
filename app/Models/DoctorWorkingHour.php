<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorWorkingHour extends Model
{
    protected $fillable = ['doctor_profile_id', 'day_of_week', 'start_time', 'end_time'];

    public function doctorProfile()
    {
        return $this->belongsTo(DoctorProfile::class);
    }
}
