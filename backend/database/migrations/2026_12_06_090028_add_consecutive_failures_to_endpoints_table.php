<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('endpoints', function (Blueprint $table) {
            $table->integer('consecutive_failures')->default(0);
        });

        DB::statement('
            ALTER TABLE endpoints
            ADD CONSTRAINT endpoints_consecutive_failures_check
            CHECK (consecutive_failures >= 0)
        ');
    }

    public function down(): void
    {
        DB::statement('
            ALTER TABLE endpoints
            DROP CONSTRAINT endpoints_consecutive_failures_check
        ');

        Schema::table('endpoints', function (Blueprint $table) {
            $table->dropColumn('consecutive_failures');
        });
    }
};