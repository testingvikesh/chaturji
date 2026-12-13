<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_paper_uploads') || Schema::hasColumn('exam_paper_uploads', 'medium')) {
            return;
        }

        Schema::table('exam_paper_uploads', function (Blueprint $table) {
            $table->string('medium', 20)->nullable()->after('standard_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('exam_paper_uploads') || ! Schema::hasColumn('exam_paper_uploads', 'medium')) {
            return;
        }

        Schema::table('exam_paper_uploads', function (Blueprint $table) {
            $table->dropColumn('medium');
        });
    }
};
