<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->makeUser(env('SEED_ADMIN_EMAIL', 'admin@clinic.test'), 'مدير العيادة', 'admin', 'SEED_ADMIN_PASSWORD');
        $this->makeUser(env('SEED_RECEPTION_EMAIL', 'reception@clinic.test'), 'موظف الاستقبال', 'reception', 'SEED_RECEPTION_PASSWORD');

        $doctor = Doctor::firstOrCreate(['name' => 'د. أحمد سمير'], [
            'specialty' => 'باطنة', 'phone' => '01000000000',
        ]);

        // السبت → الخميس (الجمعة إجازة)، 10 ص - 6 م، جلسة 30 دقيقة
        foreach ([6, 0, 1, 2, 3, 4] as $weekday) {
            $doctor->workingHours()->firstOrCreate(['weekday' => $weekday], [
                'start_time' => '10:00:00', 'end_time' => '18:00:00', 'slot_minutes' => 30,
            ]);
        }
    }

    private function makeUser(string $email, string $name, string $role, string $envKey): void
    {
        if (User::where('email', $email)->exists()) {
            $this->command?->warn("$email موجود بالفعل — اتسابت زي ما هي.");

            return;
        }

        $password = env($envKey);
        if (! $password && app()->isProduction()) {
            throw new \RuntimeException("في production لازم تحدد $envKey في .env قبل الـseed.");
        }
        $password ??= Str::random(16);

        User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => $role]);
        $this->command?->info("[$role] $email / $password   ← احفظ الباسورد دلوقتي، مش هيظهر تاني.");
    }
}
