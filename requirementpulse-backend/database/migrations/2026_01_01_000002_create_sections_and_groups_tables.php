<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $t) {
            $t->id('section_id');
            $t->foreignId('instructor_id')->constrained('users', 'user_id')->restrictOnDelete();
            $t->string('section_code', 50);
            $t->string('subject_title');
            $t->string('term', 50);
            $t->unique(['section_code', 'term']);
        });

        Schema::create('section_members', function (Blueprint $t) {
            $t->id('member_id');
            $t->foreignId('section_id')->constrained('sections', 'section_id')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $t->unique(['section_id', 'student_id']);
        });

        // NOTE: `groups` is a reserved word in MySQL 8; Laravel quotes it automatically.
        Schema::create('groups', function (Blueprint $t) {
            $t->id('group_id');
            $t->foreignId('section_id')->constrained('sections', 'section_id')->cascadeOnDelete();
            $t->string('group_name', 100);
            $t->unique(['section_id', 'group_name']);
        });

        Schema::create('group_members', function (Blueprint $t) {
            $t->id('gmember_id');
            $t->foreignId('group_id')->constrained('groups', 'group_id')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $t->unique(['group_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('groups');
        Schema::dropIfExists('section_members');
        Schema::dropIfExists('sections');
    }
};
