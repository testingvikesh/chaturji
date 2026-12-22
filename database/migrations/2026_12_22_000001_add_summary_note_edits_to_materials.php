<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('materials') || Schema::hasColumn('materials', 'summary_note_edits')) {
            return;
        }

        Schema::table('materials', function (Blueprint $table) {
            $table->json('summary_note_edits')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('materials') || ! Schema::hasColumn('materials', 'summary_note_edits')) {
            return;
        }

        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn('summary_note_edits');
        });
    }
};
