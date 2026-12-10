<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_trips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->uuid('client_id');
            $t->unsignedBigInteger('active_user_id')->nullable()->unique();
            $t->string('status', 20)->default('active');
            $t->string('purpose', 255)->nullable();
            $t->timestamp('started_at');
            $t->timestamp('ended_at')->nullable();
            $t->decimal('start_odometer_km', 12, 2)->nullable();
            $t->decimal('end_odometer_km', 12, 2)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'client_id']);
            $t->index(['user_id', 'started_at']);
        });
        Schema::create('employee_trip_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('trip_id')->constrained('employee_trips')->cascadeOnDelete();
            $t->uuid('client_id');
            $t->timestamp('recorded_at');
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->float('accuracy_m')->nullable();
            $t->float('speed_mps')->nullable();
            $t->float('heading')->nullable();
            $t->float('altitude_m')->nullable();
            $t->unsignedTinyInteger('battery_percent')->nullable();
            $t->boolean('is_charging')->nullable();
            $t->boolean('is_online')->nullable();
            $t->boolean('gps_enabled')->nullable();
            $t->boolean('is_mock_location')->nullable();
            $t->string('network_type', 30)->nullable();
            $t->string('event', 30)->default('location');
            $t->string('device_id', 100)->nullable();
            $t->json('metadata')->nullable();
            $t->timestamp('received_at');
            $t->unique(['trip_id', 'client_id']);
            $t->index(['trip_id', 'recorded_at', 'id']);
        });
        Schema::create('employee_trip_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('trip_id')->constrained('employee_trips')->cascadeOnDelete();
            $t->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $t->string('kind', 20);
            $t->string('path');
            $t->decimal('odometer_km', 12, 2)->nullable();
            $t->timestamp('captured_at')->nullable();
            $t->string('caption', 255)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_trip_photos');
        Schema::dropIfExists('employee_trip_logs');
        Schema::dropIfExists('employee_trips');
    }
};
