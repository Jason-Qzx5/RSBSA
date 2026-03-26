<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->string('rsbsa_no')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('ext_name')->nullable();
            $table->string('barangay')->nullable();
            $table->string('municipality');
            $table->string('province');
            $table->date('birthday')->nullable();
            $table->enum('gender', ['Male', 'Female']);
            $table->boolean('is_farmer')->default(false);
            $table->boolean('is_farmworker')->default(false);
            $table->boolean('is_fisherfolk')->default(false);
            $table->boolean('is_ip')->default(false);
            $table->boolean('is_pwd')->default(false);
            $table->boolean('is_4ps')->default(false);
            $table->boolean('is_agriyouth')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficiaries');
    }
};
