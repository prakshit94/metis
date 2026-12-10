<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_trip_options', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('name', 100);
            $t->string('description', 255)->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['kind', 'name']);
        });
        $now = now();
        foreach (['purpose' => ['Customer visit', 'Business meeting', 'Delivery', 'Collection', 'Office work', 'Other'], 'vehicle' => ['Car', 'Bike', 'Public transport', 'Other']] as $kind => $names) {
            foreach ($names as $index => $name) {
                DB::table('employee_trip_options')->insert(['kind' => $kind, 'name' => $name, 'is_active' => true, 'sort_order' => $index, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        Schema::table('employee_trips', function (Blueprint $t) {
            $t->foreignId('purpose_id')->nullable()->constrained('employee_trip_options')->nullOnDelete();
            $t->foreignId('vehicle_type_id')->nullable()->constrained('employee_trip_options')->nullOnDelete();
            $t->string('vehicle_type_name', 100)->nullable();
            $t->string('vehicle_registration', 30)->nullable();
            $t->unsignedInteger('approval_version')->default(0);
            $t->string('approval_status', 20)->default('draft')->index();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('review_note')->nullable();
        });
        Schema::create('employee_trip_visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('trip_id')->constrained('employee_trips')->cascadeOnDelete();
            $t->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
            $t->string('customer_name', 255);
            $t->string('business_name', 255)->nullable();
            $t->string('status', 20)->default('planned');
            $t->timestamp('visited_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['trip_id', 'party_id']);
        });
        Schema::create('employee_trip_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('trip_id')->constrained('employee_trips')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 20);
            $t->text('note')->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_trip_reviews');
        Schema::dropIfExists('employee_trip_visits');
        Schema::table('employee_trips', function (Blueprint $t) {
            $t->dropConstrainedForeignId('purpose_id');
            $t->dropConstrainedForeignId('vehicle_type_id');
            $t->dropConstrainedForeignId('reviewed_by');
            $t->dropColumn(['vehicle_type_name', 'vehicle_registration', 'approval_version', 'approval_status', 'submitted_at', 'reviewed_at', 'review_note']);
        });
        Schema::dropIfExists('employee_trip_options');
    }
};
