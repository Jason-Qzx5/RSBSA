<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->index('province');
            $table->index(['province', 'municipality']);
            $table->index(['province', 'municipality', 'barangay']);
            $table->index('gender');
            $table->index('is_farmer');
            $table->index('is_fisherfolk');
            $table->index('is_farmworker');
            $table->index('is_ip');
            $table->index('is_pwd');
            $table->index('is_4ps');
            $table->index('is_agriyouth');
            $table->index(['last_name', 'first_name']);
        });
    }

    public function down(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropIndex(['province']);
            $table->dropIndex(['province', 'municipality']);
            $table->dropIndex(['province', 'municipality', 'barangay']);
            $table->dropIndex(['gender']);
            $table->dropIndex(['is_farmer']);
            $table->dropIndex(['is_fisherfolk']);
            $table->dropIndex(['is_farmworker']);
            $table->dropIndex(['is_ip']);
            $table->dropIndex(['is_pwd']);
            $table->dropIndex(['is_4ps']);
            $table->dropIndex(['is_agriyouth']);
            $table->dropIndex(['last_name', 'first_name']);
        });
    }
};
