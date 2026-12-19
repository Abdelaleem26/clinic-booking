<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.timezone' => 'Africa/Cairo']);
        putenv('DEMO_MODE=false');
        $_ENV['DEMO_MODE'] = 'false';
        $_SERVER['DEMO_MODE'] = 'false';
        Carbon::setTestNow(Carbon::parse('2026-12-19 09:00', 'Africa/Cairo'));

        $this->doctor = Doctor::create(['name' => 'د. تجربة', 'specialty' => 'باطنة']);
        foreach (range(0, 6) as $day) {
            $this->doctor->workingHours()->create([
                'weekday' => $day, 'start_time' => '09:00:00', 'end_time' => '17:00:00', 'slot_minutes' => 30,
            ]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function data(array $change = []): array
    {
        return array_merge([
            'doctor_id' => $this->doctor->id,
            'date' => '2026-12-20',
            'start_time' => '10:00',
            'patient_name' => 'محمد علي',
            'patient_phone' => '01012345678',
        ], $change);
    }

    public function test_booking_works(): void
    {
        $this->postJson('/api/appointments', $this->data())
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        $this->assertDatabaseHas('appointments', ['date' => '2026-12-20', 'start_time' => '10:00:00']);
        $this->assertDatabaseHas('patients', ['phone' => '01012345678']);

        $times = collect($this->getJson("/api/slots?date=2026-12-20&doctor_id={$this->doctor->id}")
            ->assertOk()->json('slots'))->pluck('start');
        $this->assertFalse($times->contains('10:00'));
        $this->assertTrue($times->contains('10:30'));
    }

    public function test_same_time_twice_fails(): void
    {
        $this->postJson('/api/appointments', $this->data())->assertCreated();
        $this->postJson('/api/appointments', $this->data(['patient_phone' => '01112345678']))
            ->assertStatus(422);

        $this->assertSame(1, Appointment::count());
    }

    public function test_bad_times_fail(): void
    {
        $this->postJson('/api/appointments', $this->data(['start_time' => '08:00']))->assertStatus(422);
        $this->postJson('/api/appointments', $this->data(['start_time' => '10:15']))->assertStatus(422);
        $this->postJson('/api/appointments', $this->data(['date' => '2026-12-18']))->assertStatus(422);
        $this->postJson('/api/appointments', $this->data(['patient_phone' => '12345']))->assertStatus(422);

        $this->assertSame(0, Appointment::count());
    }

    public function test_cancel_rule(): void
    {
        $code = $this->postJson('/api/appointments', $this->data())->json('code');
        $this->postJson("/api/my-appointments/$code/cancel", ['phone' => '01012345678'])
            ->assertOk()->assertJsonPath('status', 'cancelled');

        // الخانة اللي اتلغت ينفع تتحجز تاني
        $this->postJson('/api/appointments', $this->data(['patient_phone' => '01112345678']))->assertCreated();

        $near = $this->postJson('/api/appointments', $this->data([
            'date' => '2026-12-19', 'start_time' => '10:30', 'patient_phone' => '01212345678',
        ]))->json('code');
        $this->postJson("/api/my-appointments/$near/cancel", ['phone' => '01212345678'])->assertStatus(422);
    }

    public function test_patient_sees_own_booking(): void
    {
        $code = $this->postJson('/api/appointments', $this->data())->json('code');

        $this->getJson("/api/my-appointments/$code?phone=01012345678")->assertOk();
        $this->getJson("/api/my-appointments/$code?phone=01199999999")->assertNotFound();
    }

    public function test_reception_changes_status(): void
    {
        $id = $this->postJson('/api/appointments', $this->data())->json('id');
        Sanctum::actingAs(User::create([
            'name' => 'استقبال', 'email' => 'r@test.com', 'password' => Str::random(16), 'role' => 'reception',
        ]));

        $this->patchJson("/api/appointments/$id/status", ['status' => 'confirmed'])
            ->assertOk()->assertJsonPath('status', 'confirmed');
    }

    public function test_permissions(): void
    {
        $this->getJson('/api/appointments')->assertUnauthorized();

        $body = ['doctor_id' => $this->doctor->id, 'weekday' => 1, 'start_time' => '10:00', 'end_time' => '14:00', 'slot_minutes' => 20];

        Sanctum::actingAs(User::create([
            'name' => 'استقبال', 'email' => 'r@test.com', 'password' => Str::random(16), 'role' => 'reception',
        ]));
        $this->postJson('/api/working-hours', $body)->assertForbidden();

        Sanctum::actingAs(User::create([
            'name' => 'أدمن', 'email' => 'a@test.com', 'password' => Str::random(16), 'role' => 'admin',
        ]));
        $this->postJson('/api/working-hours', $body)->assertSuccessful();
    }

    public function test_login(): void
    {
        $password = Str::random(16);
        User::create(['name' => 'أدمن', 'email' => 'a@test.com', 'password' => $password, 'role' => 'admin']);

        $this->postJson('/api/auth/login', ['email' => 'a@test.com', 'password' => $password])
            ->assertOk()->assertJsonStructure(['token']);
        $this->postJson('/api/auth/login', ['email' => 'a@test.com', 'password' => 'wrong'])->assertStatus(422);
    }

    public function test_demo_login(): void
    {
        User::create(['name' => 'أدمن', 'email' => 'a@test.com', 'password' => Str::random(16), 'role' => 'admin']);

        putenv('DEMO_MODE=true');
        $_ENV['DEMO_MODE'] = 'true';
        $_SERVER['DEMO_MODE'] = 'true';

        try {
            $this->postJson('/api/auth/login', ['email' => 'a@test.com', 'password' => 'anything'])
                ->assertOk()->assertJsonStructure(['token']);
        } finally {
            putenv('DEMO_MODE');
            unset($_ENV['DEMO_MODE'], $_SERVER['DEMO_MODE']);
        }
    }
}
