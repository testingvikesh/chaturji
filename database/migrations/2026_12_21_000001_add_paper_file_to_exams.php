<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exams')) {
            return;
        }

        if (! Schema::hasColumn('exams', 'paper_path')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->string('paper_path')->nullable()->after('total_marks');
            });
        }

        if (! Schema::hasColumn('exams', 'paper_name')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->string('paper_name')->nullable()->after('paper_path');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('exams')) {
            return;
        }

        if (Schema::hasColumn('exams', 'paper_name')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->dropColumn('paper_name');
            });
        }

        if (Schema::hasColumn('exams', 'paper_path')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->dropColumn('paper_path');
            });
        }
    }
};
