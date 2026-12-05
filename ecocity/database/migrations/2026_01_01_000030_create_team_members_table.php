<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams');
            $table->foreignId('user_id')->constrained('users');
            $table->boolean('is_captain')->default(false);
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable()->index();
            $table->string('leave_reason', 60)->nullable();
            $table->unsignedBigInteger('active_user_id')
                ->nullable()
                ->storedAs('IF(`left_at` IS NULL, `user_id`, NULL)');
            $table->unsignedBigInteger('active_captain_team_id')
                ->nullable()
                ->storedAs('IF(`left_at` IS NULL AND `is_captain` = 1, `team_id`, NULL)');
            $table->timestamps();

            $table->unique('active_user_id', 'team_members_active_user_unique');
            $table->unique('active_captain_team_id', 'team_members_active_captain_team_unique');
            $table->index(['team_id', 'left_at']);
            $table->index(['user_id', 'left_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};
