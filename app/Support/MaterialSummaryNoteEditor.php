<?php

namespace App\Support;

use App\Models\Material;
use App\Models\MaterialTopic;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MaterialSummaryNoteEditor
{
    public static function pageKey(array $page, int $index): string
    {
        $pageNo = trim((string) ($page['page'] ?? ''));

        return $pageNo !== '' ? $pageNo : (string) ($index + 1);
    }

    /**
     * @param  array<string, mixed>  $note
     * @return array<string, mixed>
     */
    public static function apply(array $note, ?Material $material): array
    {
        if (! $material || ! Material::hasSummaryNoteEditsColumn()) {
            return $note;
        }

        $edits = $material->summary_note_edits;
        if (! is_array($edits) || $edits === []) {
            return $note;
        }

        $pages = [];
        foreach ($note['pages'] ?? [] as $index => $page) {
            if (! is_array($page)) {
                continue;
            }
            $key = self::pageKey($page, (int) $index);
            $edit = $edits[$key] ?? null;
            $pages[] = is_array($edit) ? self::mergePage($page, $edit) : $page;
        }
        $note['pages'] = $pages;
        $note['wh_topics'] = self::rebuildWhTopics($pages, is_array($note['wh_topics'] ?? null) ? $note['wh_topics'] : []);

        return $note;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function page(array $note, string $pageKey): ?array
    {
        foreach ($note['pages'] ?? [] as $index => $page) {
            if (! is_array($page)) {
                continue;
            }
            if (self::pageKey($page, (int) $index) === $pageKey) {
                return $page;
            }
        }

        return null;
    }

    /**
     * @param  array{
     *     topics?: list<array{emoji?:string,name?:string,points_text?:string,remember?:string}>,
     *     exam_words_text?: string,
     *     glance_text?: string,
     *     memory_trick?: string,
     *     trick_note?: string
     * }  $payload
     */
    public static function update(
        User $teacher,
        Material $material,
        MaterialTopic $materialTopic,
        string $pageKey,
        array $payload
    ): void {
        abort_unless(Material::hasSummaryNoteEditsColumn(), 503, 'Summary note edits are not ready yet.');

        $note = MaterialSummaryNote::forMaterial($material);
        $page = self::page($note, $pageKey);
        abort_unless($page, 404, 'Summary note page not found.');

        $topics = [];
        foreach ($payload['topics'] ?? [] as $index => $topic) {
            if (! is_array($topic)) {
                continue;
            }
            $name = self::clean((string) ($topic['name'] ?? ''));
            $points = self::linesFromText((string) ($topic['points_text'] ?? ''));
            if ($name === '' || $points === []) {
                continue;
            }
            $original = is_array($page['topics'][$index] ?? null) ? $page['topics'][$index] : [];
            $topics[] = [
                'emoji' => self::clean((string) ($topic['emoji'] ?? '')) ?: (string) ($original['emoji'] ?? '📚'),
                'name' => $name,
                'points' => $points,
                'remember' => self::clean((string) ($topic['remember'] ?? '')),
                'wh_table' => is_array($original['wh_table'] ?? null) ? $original['wh_table'] : [],
            ];
        }

        if ($topics === []) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'topics' => 'Add at least one topic with main points.',
            ]);
        }

        $saved = [
            'topics' => $topics,
            'exam_words' => self::linesFromText((string) ($payload['exam_words_text'] ?? '')),
            'glance' => self::linesFromText((string) ($payload['glance_text'] ?? '')),
            'memory_trick' => self::clean((string) ($payload['memory_trick'] ?? '')),
            'trick_note' => self::clean((string) ($payload['trick_note'] ?? '')),
            'unclear' => (string) ($page['unclear'] ?? ''),
            'updated_at' => now()->toIso8601String(),
            'updated_by' => $teacher->id,
        ];

        DB::transaction(function () use ($material, $pageKey, $saved) {
            $locked = Material::query()->lockForUpdate()->findOrFail($material->id);
            $edits = is_array($locked->summary_note_edits) ? $locked->summary_note_edits : [];
            $edits[$pageKey] = $saved;
            $locked->forceFill([
                'summary_note_edits' => $edits,
            ])->save();
        });

        ActivityLogger::log(
            'teacher.summary_note.update',
            'Edited summary note page '.$pageKey.' on '.$material->displayChapterName(),
            $material,
            [
                'page' => $pageKey,
                'topic_title' => $materialTopic->displayName(),
            ],
            $teacher
        );
    }

    /**
     * @param  array<string, mixed>  $page
     * @param  array<string, mixed>  $edit
     * @return array<string, mixed>
     */
    private static function mergePage(array $page, array $edit): array
    {
        $topics = [];
        foreach ($edit['topics'] ?? [] as $index => $topic) {
            if (! is_array($topic)) {
                continue;
            }
            $name = trim((string) ($topic['name'] ?? ''));
            $points = is_array($topic['points'] ?? null) ? $topic['points'] : [];
            $points = array_values(array_filter(array_map(fn ($point) => trim((string) $point), $points)));
            if ($name === '' || $points === []) {
                continue;
            }
            $original = is_array($page['topics'][$index] ?? null) ? $page['topics'][$index] : [];
            $topics[] = [
                'emoji' => trim((string) ($topic['emoji'] ?? '')) ?: (string) ($original['emoji'] ?? '📚'),
                'name' => $name,
                'points' => $points,
                'remember' => trim((string) ($topic['remember'] ?? '')),
                'wh_table' => is_array($topic['wh_table'] ?? null)
                    ? $topic['wh_table']
                    : (is_array($original['wh_table'] ?? null) ? $original['wh_table'] : []),
            ];
        }

        if ($topics === []) {
            return $page;
        }

        $page['topics'] = $topics;
        $page['exam_words'] = is_array($edit['exam_words'] ?? null) ? $edit['exam_words'] : ($page['exam_words'] ?? []);
        $page['glance'] = is_array($edit['glance'] ?? null) ? $edit['glance'] : ($page['glance'] ?? []);
        $page['memory_trick'] = array_key_exists('memory_trick', $edit) ? (string) $edit['memory_trick'] : (string) ($page['memory_trick'] ?? '');
        $page['trick_note'] = array_key_exists('trick_note', $edit) ? (string) $edit['trick_note'] : (string) ($page['trick_note'] ?? '');
        if (array_key_exists('unclear', $edit)) {
            $page['unclear'] = (string) $edit['unclear'];
        }

        return $page;
    }

    /**
     * @param  list<array<string, mixed>>  $pages
     * @param  list<array<string, mixed>>  $existing
     * @return list<array<string, mixed>>
     */
    private static function rebuildWhTopics(array $pages, array $existing): array
    {
        $whTopics = [];
        $seen = [];
        foreach ($pages as $page) {
            foreach ($page['topics'] ?? [] as $topic) {
                if (! is_array($topic)) {
                    continue;
                }
                $rows = is_array($topic['wh_table'] ?? null) ? $topic['wh_table'] : [];
                $name = trim((string) ($topic['name'] ?? ''));
                if ($name === '' || $rows === []) {
                    continue;
                }
                $pageNo = trim((string) ($page['page'] ?? ''));
                $whTopics[] = [
                    'page' => $pageNo,
                    'emoji' => trim((string) ($topic['emoji'] ?? '📌')) ?: '📌',
                    'name' => $name,
                    'rows' => $rows,
                ];
                $seen[$pageNo.'|'.$name] = true;
            }
        }

        foreach ($existing as $topic) {
            if (! is_array($topic)) {
                continue;
            }
            $name = trim((string) ($topic['name'] ?? ''));
            $pageNo = trim((string) ($topic['page'] ?? ''));
            if ($name === '' || isset($seen[$pageNo.'|'.$name])) {
                continue;
            }
            $whTopics[] = $topic;
        }

        return $whTopics;
    }

    /**
     * @return list<string>
     */
    public static function linesFromText(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $line = self::clean((string) $line);
            $line = preg_replace('/^[•\-\*]\s+/u', '', $line) ?? $line;
            if ($line !== '') {
                $out[] = $line;
            }
        }

        return $out;
    }

    public static function pointsToText(array $points): string
    {
        return implode("\n", array_values(array_filter(array_map(
            fn ($point) => trim((string) $point),
            $points
        ))));
    }

    private static function clean(string $value): string
    {
        return trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
