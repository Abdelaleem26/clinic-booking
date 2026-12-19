<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->unique(); // رقم الحجز اللي المريض بيشوف بيه موعده
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->string('patient_name');
            $t->string('patient_phone');
            $t->date('date');
            $t->time('start_time');
            $t->time('end_time');
            $t->string('status', 20)->default('pending'); // pending | confirmed | cancelled
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['doctor_id', 'date', 'start_time']);
            $t->index(['date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
