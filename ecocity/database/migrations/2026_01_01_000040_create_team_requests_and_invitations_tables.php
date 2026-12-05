<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('message', 500)->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'withdrawn', 'cancelled'])
                ->default('pending')
                ->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('team_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->unsignedInteger('max_uses');
            $table->unsignedInteger('uses_count')->default(0);
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamps();

            $table->index(['team_id', 'revoked_at', 'expires_at']);
        });

        DB::statement('
            ALTER TABLE team_invitations
            ADD CONSTRAINT team_invitations_max_uses_check CHECK (max_uses > 0),
            ADD CONSTRAINT team_invitations_uses_count_check CHECK (uses_count <= max_uses)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invitations');
        Schema::dropIfExists('team_join_requests');
    }
};
