<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Identity only; the wording lives in requirement_versions.
        Schema::create('requirements', function (Blueprint $t) {
            $t->id('requirement_id');
            $t->foreignId('section_id')->constrained('sections', 'section_id')->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users', 'user_id')->restrictOnDelete();
            $t->string('title');
            $t->enum('status', ['draft', 'published', 'archived'])->default('published');
            $t->timestamp('created_at')->useCurrent();
        });

        // Restricted deletes everywhere: history must not disappear.
        Schema::create('requirement_versions', function (Blueprint $t) {
            $t->id('version_id');
            $t->foreignId('requirement_id')->constrained('requirements', 'requirement_id')->restrictOnDelete();
            $t->foreignId('edited_by')->constrained('users', 'user_id')->restrictOnDelete();
            $t->unsignedInteger('version_no');
            $t->text('description')->nullable();
            $t->text('instructions');
            $t->dateTime('deadline');
            $t->string('submission_format', 100);
            // Added: the paper's scope lists "submission method" as a change type,
            // but Table 6 has no column for it.
            $t->string('submission_method')->nullable();
            $t->string('change_reason')->nullable();
            $t->timestamp('created_at')->useCurrent();
            // Guarantees two concurrent edits can't create the same version number.
            $t->unique(['requirement_id', 'version_no']);
        });

        Schema::create('requirement_changes', function (Blueprint $t) {
            $t->id('change_id');
            $t->foreignId('version_id')->constrained('requirement_versions', 'version_id')->restrictOnDelete();
            $t->foreignId('prev_version_id')->constrained('requirement_versions', 'version_id')->restrictOnDelete();
            $t->string('field_name', 50);
            $t->text('old_value')->nullable();
            $t->text('new_value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requirement_changes');
        Schema::dropIfExists('requirement_versions');
        Schema::dropIfExists('requirements');
    }
};
