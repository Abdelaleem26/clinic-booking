<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = ['name', 'phone', 'notes'];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    // نوحّد صيغة الرقم عشان البحث والحجز يلاقوا نفس المريض
    public static function normalizePhone(?string $phone): string
    {
        $phone = strtr((string) $phone, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $phone = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($phone, '20') && strlen($phone) === 12) {
            $phone = '0' . substr($phone, 2);
        }

        return $phone;
    }
}
