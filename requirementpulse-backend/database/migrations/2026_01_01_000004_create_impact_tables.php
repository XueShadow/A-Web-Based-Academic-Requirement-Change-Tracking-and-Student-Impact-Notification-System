<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affected_targets', function (Blueprint $t) {
            $t->id('target_id');
            $t->foreignId('version_id')->constrained('requirement_versions', 'version_id')->restrictOnDelete();
            $t->foreignId('section_id')->constrained('sections', 'section_id')->restrictOnDelete();
            // NULL group_id means "the whole section".
            $t->foreignId('group_id')->nullable()->constrained('groups', 'group_id')->restrictOnDelete();
        });

        Schema::create('affected_users', function (Blueprint $t) {
            $t->id('affected_id');
            $t->foreignId('version_id')->constrained('requirement_versions', 'version_id')->restrictOnDelete();
            $t->foreignId('student_id')->constrained('users', 'user_id')->restrictOnDelete();
            $t->timestamp('identified_at')->useCurrent();
            // A student is counted once per version.
            $t->unique(['version_id', 'student_id']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id('notification_id');
            $t->foreignId('affected_id')->unique()->constrained('affected_users', 'affected_id')->restrictOnDelete();
            $t->string('message');
            $t->timestamp('created_at')->useCurrent();
            $t->timestamp('read_at')->nullable();
        });

        Schema::create('acknowledgments', function (Blueprint $t) {
            $t->id('ack_id');
            $t->foreignId('affected_id')->unique()->constrained('affected_users', 'affected_id')->restrictOnDelete();
            $t->timestamp('acknowledged_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acknowledgments');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('affected_users');
        Schema::dropIfExists('affected_targets');
    }
};
