<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('email', 255)->index();
            $table->string('phone', 20)->index();
            $table->enum('participation_format', ['individual', 'team']);
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained('activity_directions')->restrictOnDelete()->cascadeOnUpdate();
            $table->enum('preferred_time', [
                'weekdays_morning',
                'weekdays_evening',
                'weekends_morning',
                'weekends_afternoon',
            ])->nullable();
            $table->boolean('personal_data_agreed')->default(true);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason', 500)->nullable();
            $table->foreignId('created_user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
