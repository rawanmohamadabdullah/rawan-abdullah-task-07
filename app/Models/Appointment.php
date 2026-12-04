<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;


class Appointment extends Model
{
    protected $fillable = [
        'patient_id',
        'doctor_profile_id',
        'specialty_id',
        'start_at',
        'end_at',
        'status',
        'created_by',
        'cancelled_at',
        'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => AppointmentStatus::class,
        ];
    }

    /** Only appointments that still reserve the doctor's time. */
    public function scopeOccupyingSlot(Builder $query): Builder
    {
        return $query->whereIn('status', array_column(AppointmentStatus::slotOccupying(), 'value'));
    }

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctorProfile()
    {
        return $this->belongsTo(DoctorProfile::class);
    }

    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function medicalRecord()
    {
        return $this->hasOne(MedicalRecord::class);
    }
}
