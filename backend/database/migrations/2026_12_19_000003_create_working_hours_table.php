<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('working_hours', function (Blueprint $t) {
            $t->id();
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday'); // 0 = الأحد ... 6 = السبت (Carbon dayOfWeek)
            $t->time('start_time');
            $t->time('end_time');
            $t->unsignedSmallInteger('slot_minutes')->default(30);
            $t->timestamps();
            $t->unique(['doctor_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('working_hours');
    }
};
