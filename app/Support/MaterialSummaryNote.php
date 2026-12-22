<?php

namespace App\Support;

use App\Models\Material;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class MaterialSummaryNote
{
    /**
     * Chapter summary note generated on the material host.
     *
     * @return array{
     *     meta: array<string, string>,
     *     labels: array<string, string>,
     *     pages: list<array<string, mixed>>,
     *     fills: list<array<string, mixed>>,
     *     wh_topics: list<array<string, mixed>>,
     *     close: array<string, mixed>
     * }
     */
    public static function forMaterial(?Material $material): array
    {
        $empty = self::empty();
        if (! $material) {
            return $empty;
        }

        $filename = self::filename($material);
        if ($filename === null) {
            return $empty;
        }

        $cacheKey = 'material-summary-note:v6:'.$material->id.':'.$filename;

        $note = null;
        try {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['pages'], $cached['fills'], $cached['wh_topics'], $cached['close']['revision_chain'], $cached['close']['quick_revision'])) {
                $note = $cached;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        if ($note === null) {
            $note = self::load($filename) ?? $empty;

            try {
                Cache::put($cacheKey, $note, ($note['pages'] !== [] || $note['fills'] !== [] || $note['wh_topics'] !== []) ? 600 : 60);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return MaterialSummaryNoteEditor::apply($note, $material);
    }

    public static function filename(Material $material): ?string
    {
        $name = trim((string) $material->material_json_name);
        if ($name !== '') {
            $slug = preg_replace('/-material-ai\.json$/i', '', $name) ?? $name;
            $slug = preg_replace('/\.json$/i', '', $slug) ?? $slug;
            $slug = trim($slug);

            return $slug !== '' ? $slug.'-summary-note.json' : null;
        }

        $medium = Material::normalizeMedium($material->medium);
        $standard = preg_replace('/\D+/', '', (string) $material->standard) ?: '';
        $subject = strtolower(trim((string) $material->subject));
        $subject = preg_replace('/[^a-z0-9]+/', '', $subject) ?? '';
        $chapter = preg_replace('/\D+/', '', (string) $material->chapter_no) ?: '';

        if ($medium === null || $standard === '' || $subject === '' || $chapter === '') {
            return null;
        }

        return "{$medium}-std{$standard}-{$subject}-ch{$chapter}-summary-note.json";
    }

    public static function rich(string $value): string
    {
        $safe = e($value);

        return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $safe) ?? $safe;
    }

    /**
     * Plain text of one summary page, for the page copy button.
     *
     * @param  array<string, string>  $meta
     * @param  array<string, string>  $labels
     * @param  array<string, mixed>  $page
     */
    public static function pageText(array $meta, array $labels, array $page): string
    {
        $lines = [];
        $standard = trim((string) ($meta['standard'] ?? ''));
        $subject = trim((string) ($meta['subject'] ?? ''));
        if ($standard !== '' || $subject !== '') {
            $lines[] = trim('STD–'.$standard.' '.$subject);
        }
        $chapterNo = trim((string) ($meta['chapter_no'] ?? ''));
        $chapterName = trim((string) ($meta['chapter_name'] ?? ''));
        if ($chapterNo !== '' || $chapterName !== '') {
            $lines[] = trim('Chapter '.$chapterNo.': '.$chapterName);
        }
        $pageNo = trim((string) ($page['page'] ?? ''));
        if ($pageNo !== '') {
            $lines[] = 'PAGE NO. '.$pageNo;
        }

        $unclear = self::plain((string) ($page['unclear'] ?? ''));
        $topics = is_array($page['topics'] ?? null) ? $page['topics'] : [];
        if ($unclear !== '' && $topics === []) {
            $lines[] = '';
            $lines[] = $unclear;
        }

        foreach ($topics as $index => $topic) {
            if (! is_array($topic)) {
                continue;
            }
            $lines[] = '';
            $emoji = trim((string) ($topic['emoji'] ?? ''));
            $name = self::plain((string) ($topic['name'] ?? ''));
            $lines[] = trim($emoji.' Topic '.($index + 1).' – '.$name);
            $lines[] = (string) ($labels['main'] ?? 'Main points');
            foreach ($topic['points'] ?? [] as $point) {
                $text = self::plain((string) $point);
                if ($text !== '') {
                    $lines[] = '• '.$text;
                }
            }
            $remember = self::plain((string) ($topic['remember'] ?? ''));
            if ($remember !== '') {
                $lines[] = (string) ($labels['remember'] ?? 'Remember').': '.$remember;
            }
        }

        $exam = self::plainLines($page['exam_words'] ?? []);
        if ($exam !== []) {
            $lines[] = '';
            $lines[] = (string) ($labels['exam'] ?? 'Exam words');
            foreach ($exam as $word) {
                $lines[] = '• '.$word;
            }
        }

        $glance = self::plainLines($page['glance'] ?? []);
        if ($glance !== []) {
            $lines[] = '';
            $lines[] = (string) ($labels['glance'] ?? 'Glance');
            foreach ($glance as $step) {
                $lines[] = $step;
            }
        }

        $trick = self::plain((string) ($page['memory_trick'] ?? ''));
        if ($trick !== '') {
            $lines[] = '';
            $lines[] = (string) ($labels['trick'] ?? 'Memory trick');
            $lines[] = $trick;
            $note = self::plain((string) ($page['trick_note'] ?? ''));
            if ($note !== '') {
                $lines[] = $note;
            }
        }

        return trim(implode("\n", $lines));
    }

    private static function plain(string $value): string
    {
        $value = preg_replace('/\*\*(.+?)\*\*/u', '$1', $value) ?? $value;

        return trim($value);
    }

    /**
     * @param  mixed  $lines
     * @return list<string>
     */
    private static function plainLines(mixed $lines): array
    {
        if (! is_array($lines)) {
            return [];
        }

        $out = [];
        foreach ($lines as $line) {
            $text = self::plain((string) $line);
            if ($text !== '') {
                $out[] = $text;
            }
        }

        return $out;
    }

    /**
     * @return array{meta: array<string, string>, labels: array<string, string>, pages: list<array<string, mixed>>, fills: list<array<string, mixed>>, wh_topics: list<array<string, mixed>>, close: array<string, mixed>}
     */
    private static function empty(): array
    {
        return [
            'meta' => [],
            'labels' => self::labels('gu'),
            'pages' => [],
            'fills' => [],
            'wh_topics' => [],
            'close' => [
                'revision_chain' => [],
                'quick_revision' => [],
                'memory_trick' => '',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function labels(string $language): array
    {
        $language = strtolower($language);
        if (str_starts_with($language, 'en')) {
            return [
                'main' => 'Main points',
                'remember' => 'Remember',
                'exam' => 'Exam-important words',
                'glance' => 'Whole page in one look',
                'trick' => 'Child Memory Trick',
                'fill' => 'FILL IN THE BLANKS REVISION',
                'seeAnswer' => 'See answer',
                'chain' => 'SUPER REVISION CHAIN',
            ];
        }
        if (str_starts_with($language, 'hi')) {
            return [
                'main' => 'मुख्य बात',
                'remember' => 'याद रखो',
                'exam' => 'EXAM के लिए बहुत महत्वपूर्ण शब्द',
                'glance' => 'एक नजर में पूरा पेज',
                'trick' => 'Child Memory Trick',
                'fill' => 'FILL IN THE BLANKS REVISION',
                'seeAnswer' => 'उत्तर देखें',
                'chain' => 'SUPER REVISION CHAIN',
            ];
        }

        return [
            'main' => 'મુખ્ય વાત',
            'remember' => 'યાદ રાખો',
            'exam' => 'EXAM માટે ખૂબ જ મહત્વના શબ્દો',
            'glance' => 'એક નજરમાં આખું પાનું',
            'trick' => 'Child Memory Trick',
            'fill' => 'FILL IN THE BLANKS REVISION',
            'seeAnswer' => 'જવાબ જુઓ',
            'chain' => 'SUPER REVISION CHAIN',
        ];
    }

    /**
     * @return array{meta: array<string, string>, labels: array<string, string>, pages: list<array<string, mixed>>, fills: list<array<string, mixed>>, close: array<string, mixed>}|null
     */
    private static function load(string $filename): ?array
    {
        $base = rtrim((string) config('materials.public_url', ''), '/');
        if ($base === '') {
            return null;
        }

        try {
            $response = Http::timeout(15)->acceptJson()->get($base.'/output/'.$filename);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $json = $response->json();

        return is_array($json) ? self::parse($json) : null;
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array{meta: array<string, string>, labels: array<string, string>, pages: list<array<string, mixed>>, fills: list<array<string, mixed>>, wh_topics: list<array<string, mixed>>, close: array<string, mixed>}
     */
    public static function parse(array $json): array
    {
        $meta = is_array($json['meta'] ?? null) ? $json['meta'] : [];
        $language = (string) ($meta['language'] ?? 'gu');
        $labels = self::labels($language);
        $pages = [];
        $fills = [];
        $whTopics = [];

        foreach ($json['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $topics = [];
            foreach ($page['topics'] ?? [] as $topic) {
                if (! is_array($topic)) {
                    continue;
                }
                $points = self::lines($topic['points'] ?? []);
                $name = trim((string) ($topic['name'] ?? ''));
                if ($name === '' || $points === []) {
                    continue;
                }
                $whRows = self::whRows($topic['wh_table'] ?? []);
                $topics[] = [
                    'emoji' => trim((string) ($topic['emoji'] ?? '📚')) ?: '📚',
                    'name' => $name,
                    'points' => $points,
                    'remember' => trim((string) ($topic['remember'] ?? '')),
                    'wh_table' => $whRows,
                ];
                if ($whRows !== []) {
                    $whTopics[] = [
                        'page' => trim((string) ($page['page'] ?? '')),
                        'emoji' => trim((string) ($topic['emoji'] ?? '📌')) ?: '📌',
                        'name' => $name,
                        'rows' => $whRows,
                    ];
                }
            }

            $fillTopics = [];
            $fill = is_array($page['fill_blanks'] ?? null) ? $page['fill_blanks'] : [];
            foreach ($fill['topics'] ?? [] as $topic) {
                if (! is_array($topic)) {
                    continue;
                }
                $questions = [];
                foreach ($topic['questions'] ?? [] as $question) {
                    if (! is_array($question)) {
                        continue;
                    }
                    $blank = trim((string) ($question['blank'] ?? $question['question'] ?? ''));
                    $answer = trim((string) ($question['answer'] ?? ''));
                    if ($blank === '') {
                        continue;
                    }
                    $questions[] = [
                        'n' => (int) ($question['n'] ?? (count($questions) + 1)),
                        'blank' => $blank,
                        'answer' => $answer,
                    ];
                }
                if ($questions === []) {
                    continue;
                }
                $fillTopics[] = [
                    'emoji' => trim((string) ($topic['emoji'] ?? '📌')) ?: '📌',
                    'name' => trim((string) ($topic['name'] ?? '')),
                    'questions' => $questions,
                ];
            }

            $pageNo = trim((string) ($page['page'] ?? ''));
            if ($topics !== [] || trim((string) ($page['unclear'] ?? '')) !== '') {
                $pages[] = [
                    'page' => $pageNo,
                    'topics' => $topics,
                    'exam_words' => self::lines($page['exam_words'] ?? []),
                    'glance' => self::lines($page['glance'] ?? []),
                    'memory_trick' => trim((string) ($page['memory_trick'] ?? '')),
                    'trick_note' => trim((string) ($page['trick_note'] ?? '')),
                    'unclear' => trim((string) ($page['unclear'] ?? '')),
                ];
            }
            if ($fillTopics !== []) {
                $fills[] = [
                    'page' => $pageNo,
                    'topics' => $fillTopics,
                    'revision_chain' => self::lines($fill['revision_chain'] ?? []),
                ];
            }
        }

        // Prefer root wh_topics when present (same shape).
        foreach ($json['wh_topics'] ?? [] as $topic) {
            if (! is_array($topic)) {
                continue;
            }
            $rows = self::whRows($topic['wh_table'] ?? $topic['rows'] ?? []);
            $name = trim((string) ($topic['name'] ?? ''));
            if ($name === '' || $rows === []) {
                continue;
            }
            $exists = false;
            foreach ($whTopics as $existing) {
                if (($existing['name'] ?? '') === $name && ($existing['page'] ?? '') === trim((string) ($topic['page'] ?? ''))) {
                    $exists = true;
                    break;
                }
            }
            if ($exists) {
                continue;
            }
            $whTopics[] = [
                'page' => trim((string) ($topic['page'] ?? '')),
                'emoji' => trim((string) ($topic['emoji'] ?? '📌')) ?: '📌',
                'name' => $name,
                'rows' => $rows,
            ];
        }

        $closeRaw = is_array($json['fill_close'] ?? null) ? $json['fill_close'] : [];

        return [
            'meta' => [
                'standard' => trim((string) ($meta['standard'] ?? '')),
                'subject' => trim((string) ($meta['subject'] ?? '')),
                'chapter_no' => trim((string) ($meta['chapter_no'] ?? '')),
                'chapter_name' => trim((string) ($meta['chapter_name'] ?? $meta['title'] ?? '')),
                'language' => $language,
            ],
            'labels' => $labels,
            'pages' => $pages,
            'fills' => $fills,
            'wh_topics' => $whTopics,
            'close' => [
                'revision_chain' => self::lines($closeRaw['revision_chain'] ?? []),
                'quick_revision' => self::lines($closeRaw['quick_revision'] ?? []),
                'memory_trick' => trim((string) ($closeRaw['memory_trick'] ?? '')),
            ],
        ];
    }

    /**
     * @param  mixed  $rows
     * @return list<array{wh: string, question: string, answer: string}>
     */
    private static function whRows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $wh = trim((string) ($row['wh_label'] ?? $row['wh'] ?? ''));
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));
            if ($wh === '' && $question === '' && $answer === '') {
                continue;
            }
            $out[] = [
                'wh' => $wh !== '' ? $wh : 'WH',
                'question' => $question,
                'answer' => $answer,
            ];
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private static function lines(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $lines = [];
        foreach ($items as $item) {
            $item = trim((string) $item);
            if ($item !== '') {
                $lines[] = $item;
            }
        }

        return $lines;
    }
}
