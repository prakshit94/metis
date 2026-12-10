<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing customers permit three 100-character name components.
        Schema::table('employee_trip_visits', fn (Blueprint $t) => $t->string('customer_name', 512)->change());
    }

    public function down(): void
    {
        Schema::table('employee_trip_visits', fn (Blueprint $t) => $t->string('customer_name', 255)->change());
    }
};
