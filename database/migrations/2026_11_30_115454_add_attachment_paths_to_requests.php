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
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('attachment_path')->nullable();
        });
        Schema::table('pool_funding_requests', function (Blueprint $table) {
            $table->string('attachment_path')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('transactions')->whereNotNull('attachment_path')->exists()
            || DB::table('pool_funding_requests')->whereNotNull('attachment_path')->exists()) {
            throw new RuntimeException('Cannot roll back while requests reference attachments.');
        }

        Schema::table('pool_funding_requests', function (Blueprint $table) {
            $table->dropColumn('attachment_path');
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('attachment_path');
        });
    }
};
