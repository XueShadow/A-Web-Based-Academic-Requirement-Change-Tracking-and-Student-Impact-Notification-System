<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One table for all five roles (paper: Entities).
        Schema::create('users', function (Blueprint $t) {
            $t->id('user_id');
            $t->string('id_number', 30)->unique();
            $t->string('full_name');
            $t->string('email')->unique();
            $t->string('password_hash');
            $t->enum('role', ['student', 'instructor', 'class_representative', 'coordinator', 'administrator']);
            $t->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
