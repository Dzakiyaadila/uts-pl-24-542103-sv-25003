<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('endpoint_checks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('endpoint_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('status_code')
                ->nullable();

            $table->unsignedInteger('response_time_ms')
                ->nullable();

            $table->boolean('is_success');

            $table->string('failure_type', 50)
                ->nullable();

            $table->string('failure_message', 255)
                ->nullable();

            $table->timestampTz('checked_at')->useCurrent();

            $table->index(['endpoint_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('endpoint_checks');
    }
};
