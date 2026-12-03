<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::table('students')->whereNull('birth_date')->exists()) {
            throw new RuntimeException(
                'Populate missing student birth dates before applying this migration; no dates can be inferred safely.'
            );
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('guardian_phone')->nullable();
            $table->date('birth_date')->nullable(false)->change();
            $table->dropColumn('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->change();
            $table->string('status')->default('active');
            $table->dropColumn('guardian_phone');
        });
    }
};
