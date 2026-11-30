<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('requirement_versions', 'description')) {
            Schema::table('requirement_versions', function (Blueprint $table) {
                $table->text('description')->nullable()->after('version_no');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('requirement_versions', 'description')) {
            Schema::table('requirement_versions', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
    }
};
