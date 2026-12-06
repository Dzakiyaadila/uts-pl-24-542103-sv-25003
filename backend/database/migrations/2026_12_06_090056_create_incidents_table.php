<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('endpoint_id')
                ->constrained('endpoints')
                ->cascadeOnDelete();

            $table->timestamp('opened_at');
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index(['endpoint_id', 'opened_at']);
        });

        DB::statement('
            CREATE UNIQUE INDEX incidents_one_open_per_endpoint
            ON incidents (endpoint_id)
            WHERE resolved_at IS NULL
        ');

        DB::statement('
            ALTER TABLE incidents
            ADD CONSTRAINT incidents_resolution_time_check
            CHECK (
                resolved_at IS NULL
                OR resolved_at >= opened_at
            )
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};