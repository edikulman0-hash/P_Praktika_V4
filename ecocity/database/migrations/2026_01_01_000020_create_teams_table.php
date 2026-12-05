<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('normalized_name', 50);
            $table->text('description')->nullable();
            $table->foreignId('captain_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('disbanded_at')->nullable()->index();
            $table->timestamps();
        });

        DB::statement('
            ALTER TABLE teams
            ADD COLUMN active_normalized_name VARCHAR(50)
                GENERATED ALWAYS AS (IF(disbanded_at IS NULL, LOWER(normalized_name), NULL)) STORED,
            ADD UNIQUE INDEX teams_active_normalized_name_unique (active_normalized_name)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
