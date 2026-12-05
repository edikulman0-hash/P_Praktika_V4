<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events');
            $table->foreignId('team_id')->constrained('teams');
            $table->foreignId('registered_by')->constrained('users');
            $table->enum('status', [
                'confirmed',
                'waitlisted',
                'cancelled_by_team',
                'excluded_by_admin',
                'cancelled_by_event',
                'waitlist_expired',
            ])->index();
            $table->unsignedInteger('participants_count');
            $table->unsignedInteger('waitlist_position')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('cancel_reason', 1000)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status', 'waitlist_position']);
            $table->index(['team_id', 'status']);
        });

        DB::statement("
            ALTER TABLE event_registrations
            ADD COLUMN active_event_team_key VARCHAR(64)
                GENERATED ALWAYS AS (
                    IF(status IN ('confirmed', 'waitlisted'), CONCAT(event_id, ':', team_id), NULL)
                ) STORED,
            ADD UNIQUE INDEX event_registrations_active_event_team_unique (active_event_team_key),
            ADD CONSTRAINT event_registrations_participants_count_check CHECK (participants_count > 0)
        ");

        Schema::create('event_registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_id')
                ->constrained('event_registrations')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users');
            $table->boolean('attended')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('marked_at')->nullable();
            $table->timestamps();

            $table->unique(['event_registration_id', 'user_id'], 'reg_members_reg_user_unique');
            $table->index(['user_id', 'attended']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registration_members');
        Schema::dropIfExists('event_registrations');
    }
};
