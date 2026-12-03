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
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_status')->default('active')->after('is_active');
            $table->unsignedBigInteger('pending_application_id')->nullable()->unique()->after('account_status');
        });

        DB::table('users')
            ->where('is_active', true)
            ->update(['account_status' => 'active']);
        DB::table('users')
            ->where('is_active', false)
            ->update(['account_status' => 'deactivated']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['pending_application_id']);
            $table->dropColumn(['pending_application_id', 'account_status']);
        });
    }
};
