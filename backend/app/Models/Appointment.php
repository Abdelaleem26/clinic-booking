<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const CANCELLED = 'cancelled';
    public const STATUSES = [self::PENDING, self::CONFIRMED, self::CANCELLED];

    protected $fillable = [
        'code', 'doctor_id', 'patient_id', 'patient_name', 'patient_phone',
        'date', 'start_time', 'end_time', 'status', 'notes',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
