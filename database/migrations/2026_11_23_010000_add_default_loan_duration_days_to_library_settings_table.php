<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('library_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('default_loan_duration_days')->default(7);
        });
    }

    public function down(): void
    {
        Schema::table('library_settings', function (Blueprint $table) {
            $table->dropColumn('default_loan_duration_days');
        });
    }
};
