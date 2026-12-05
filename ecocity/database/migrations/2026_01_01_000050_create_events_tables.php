<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('direction_id')->constrained('activity_directions')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('title', 150);
            $table->text('description');
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->index();
            $table->string('location', 255);
            $table->unsignedInteger('max_participants');
            $table->timestamp('registration_starts_at');
            $table->timestamp('registration_ends_at')->index();
            $table->enum('status', ['draft', 'registration_open', 'registration_closed', 'completed', 'cancelled'])
                ->default('draft')
                ->index();
            $table->string('image_path', 255)->nullable();
            $table->string('cancel_reason', 1000)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index(['direction_id', 'status', 'starts_at']);
        });

        DB::statement('
            ALTER TABLE events
            ADD CONSTRAINT events_max_participants_check CHECK (max_participants > 0),
            ADD CONSTRAINT events_dates_order_check CHECK (ends_at > starts_at),
            ADD CONSTRAINT events_reg_dates_order_check CHECK (registration_ends_at >= registration_starts_at),
            ADD CONSTRAINT events_reg_before_start_check CHECK (registration_ends_at <= starts_at)
        ');

        Schema::create('event_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('reason', 1000)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['event_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_status_histories');
        Schema::dropIfExists('events');
    }
};
