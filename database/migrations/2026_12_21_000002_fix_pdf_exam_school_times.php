<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exams') || ! Schema::hasColumn('exams', 'paper_path')) {
            return;
        }

        DB::table('exams')
            ->whereNotNull('paper_path')
            ->orderBy('id')
            ->each(function (object $row): void {
                $config = json_decode((string) $row->generation_config, true);
                $config = is_array($config) ? $config : [];

                if (($config['generated_from'] ?? '') !== 'teacher_exam_pdf' || ! empty($config['school_time_utc'])) {
                    return;
                }

                $update = [];
                if (filled($row->starts_at)) {
                    $update['starts_at'] = Carbon::parse($row->starts_at, 'UTC')->subMinutes(330)->toDateTimeString();
                }
                if (filled($row->ends_at)) {
                    $update['ends_at'] = Carbon::parse($row->ends_at, 'UTC')->subMinutes(330)->toDateTimeString();
                }

                $config['school_time_utc'] = true;
                $update['generation_config'] = json_encode($config);

                DB::table('exams')->where('id', $row->id)->update($update);
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('exams') || ! Schema::hasColumn('exams', 'paper_path')) {
            return;
        }

        DB::table('exams')
            ->whereNotNull('paper_path')
            ->orderBy('id')
            ->each(function (object $row): void {
                $config = json_decode((string) $row->generation_config, true);
                $config = is_array($config) ? $config : [];

                if (($config['generated_from'] ?? '') !== 'teacher_exam_pdf' || empty($config['school_time_utc'])) {
                    return;
                }

                $update = [];
                if (filled($row->starts_at)) {
                    $update['starts_at'] = Carbon::parse($row->starts_at, 'UTC')->addMinutes(330)->toDateTimeString();
                }
                if (filled($row->ends_at)) {
                    $update['ends_at'] = Carbon::parse($row->ends_at, 'UTC')->addMinutes(330)->toDateTimeString();
                }

                unset($config['school_time_utc']);
                $update['generation_config'] = json_encode($config);

                DB::table('exams')->where('id', $row->id)->update($update);
            });
    }
};
