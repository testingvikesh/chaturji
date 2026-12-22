<?php

namespace App\Support;

use App\Models\ChapterQuestion;
use App\Models\Material;
use App\Models\MaterialQuestionEditLog;
use App\Models\MaterialTopic;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MaterialQuestionEditor
{
    public const ADDED_KEY = '__added';

    /** @var list<string> */
    public const ADDABLE_TYPES = ['mcq', 'fill_blank', 'true_false', 'match', 'one_word'];

    public static function questionKey(string $type, string $text): string
    {
        return hash('sha256', strtolower(trim($type)).'|'.ChapterMaterialHelper::normalizeQuestionKey($text));
    }

    public static function isAddedKey(string $key): bool
    {
        return str_starts_with($key, 'added_');
    }

    /**
     * @return array<string, string>
     */
    public static function addableTypes(): array
    {
        return [
            'mcq' => 'MCQ',
            'fill_blank' => 'Fill in the blanks',
            'true_false' => 'True false',
            'match' => 'Match the following',
            'one_word' => 'One word/line questions Ans',
        ];
    }

    /**
     * @param  array<string, mixed>|null  $edits
     * @return list<array<string, mixed>>
     */
    public static function addedRows(?array $edits): array
    {
        $rows = is_array($edits[self::ADDED_KEY] ?? null) ? $edits[self::ADDED_KEY] : [];

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * @param  Collection<int, ChapterQuestion>  $questions
     * @param  array<string, mixed>|null  $edits
     * @return Collection<int, ChapterQuestion>
     */
    public static function appendAdded(Collection $questions, ?array $edits): Collection
    {
        foreach (self::addedRows($edits) as $row) {
            $id = trim((string) ($row['id'] ?? ''));
            $type = trim((string) ($row['question_type'] ?? ''));
            $text = trim((string) ($row['question_text'] ?? ''));
            if ($id === '' || $type === '' || $text === '') {
                continue;
            }

            $question = new ChapterQuestion([
                'question_type' => $type,
                'question_text' => $text,
                'options' => $row['options'] ?? null,
                'answer' => is_array($row['answer'] ?? null)
                    ? json_encode($row['answer'], JSON_UNESCAPED_UNICODE)
                    : ($row['answer'] ?? null),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ]);
            $question->setAttribute('edit_key', $id);
            $question->setAttribute('is_important', ! empty($row['important']));
            $question->setAttribute('is_added', true);
            $questions->push($question);
        }

        return $questions;
    }

    /**
     * @param  array<string, mixed>|null  $edits
     * @return array<string, mixed>|null
     */
    public static function findAdded(?array $edits, string $questionKey): ?array
    {
        foreach (self::addedRows($edits) as $row) {
            if ((string) ($row['id'] ?? '') === $questionKey) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, object>  $questions  Raw questions (before edits)
     * @return Collection<int, object>
     */
    public static function applyEdits(Collection $questions, ?array $edits): Collection
    {
        if (! is_array($edits) || $edits === []) {
            return $questions->map(function ($question) {
                $type = (string) ($question->question_type ?? '');
                $text = (string) ($question->question_text ?? '');
                $question->setAttribute('edit_key', self::questionKey($type, $text));
                $question->setAttribute('is_important', false);

                return $question;
            });
        }

        return $questions->map(function ($question) use ($edits) {
            $type = (string) ($question->question_type ?? '');
            $text = (string) ($question->question_text ?? '');
            $key = self::questionKey($type, $text);
            $question->setAttribute('edit_key', $key);

            $edit = $edits[$key] ?? null;
            $question->setAttribute('is_important', is_array($edit) && ! empty($edit['important']));
            if (! is_array($edit)) {
                return $question;
            }

            if (array_key_exists('question_text', $edit)) {
                $question->question_text = (string) $edit['question_text'];
            }
            if (array_key_exists('answer', $edit)) {
                $question->answer = $edit['answer'];
            }
            if (array_key_exists('options', $edit)) {
                $question->options = $edit['options'];
            }

            return $question;
        });
    }

    /**
     * @param  array{question_text:string,answer:?string,options:?array}  $payload
     */
    public static function update(
        User $teacher,
        MaterialTopic $materialTopic,
        string $questionKey,
        array $payload
    ): void {
        $material = $materialTopic->relationLoaded('material')
            ? $materialTopic->material
            : $materialTopic->material()->first();

        if (self::isAddedKey($questionKey)) {
            self::updateAdded($teacher, $materialTopic, $material, $questionKey, $payload);

            return;
        }

        $rawQuestions = MaterialTopicReader::rawUniqueQuestions($materialTopic);
        $match = $rawQuestions->first(function ($question) use ($questionKey) {
            return self::questionKey((string) $question->question_type, (string) $question->question_text) === $questionKey;
        });

        abort_unless($match, 404, 'Question not found in this material.');

        $type = (string) ($match->question_type ?? 'short_answer');
        $oldText = (string) ($match->question_text ?? '');
        $oldAnswer = is_array($match->answer ?? null)
            ? json_encode($match->answer, JSON_UNESCAPED_UNICODE)
            : (string) ($match->answer ?? '');
        $oldOptions = is_array($match->options ?? null) ? $match->options : null;

        $newText = MathMarkup::sanitize($payload['question_text']);
        $newAnswer = MathMarkup::sanitize($payload['answer'] ?? null);
        $newOptions = $payload['options'] ?? null;
        if (is_array($newOptions) && array_is_list($newOptions)) {
            $newOptions = array_values(array_filter(array_map(
                fn ($line) => MathMarkup::sanitize(is_string($line) ? $line : ''),
                $newOptions
            ), fn ($line) => $line !== ''));
        }

        DB::transaction(function () use (
            $teacher,
            $materialTopic,
            $material,
            $questionKey,
            $type,
            $oldText,
            $oldAnswer,
            $oldOptions,
            $newText,
            $newAnswer,
            $newOptions
        ) {
            $edits = is_array($materialTopic->question_edits) ? $materialTopic->question_edits : [];
            $previous = is_array($edits[$questionKey] ?? null) ? $edits[$questionKey] : null;

            $saved = [
                'question_text' => $newText,
                'answer' => $newAnswer,
                'options' => $newOptions,
                'question_type' => $type,
                'updated_at' => now()->toIso8601String(),
                'updated_by' => $teacher->id,
            ];
            if (is_array($previous) && ! empty($previous['important'])) {
                $saved['important'] = true;
                $saved['important_by'] = $previous['important_by'] ?? null;
                $saved['important_at'] = $previous['important_at'] ?? null;
            }
            $edits[$questionKey] = $saved;

            $materialTopic->forceFill([
                'question_edits' => $edits,
                'updated_at' => now(),
            ])->save();

            MaterialQuestionEditLog::query()->create([
                'teacher_id' => $teacher->id,
                'material_topic_id' => $materialTopic->id,
                'material_id' => $material?->id,
                'question_key' => $questionKey,
                'question_type' => $type,
                'old_question_text' => $previous['question_text'] ?? $oldText,
                'new_question_text' => $newText,
                'old_answer' => $previous['answer'] ?? $oldAnswer,
                'new_answer' => $newAnswer,
                'old_options' => $previous['options'] ?? $oldOptions,
                'new_options' => $newOptions,
                'subject_name' => $material?->subject,
                'chapter_name' => method_exists($material, 'displayChapterName') ? $material->displayChapterName() : ($material?->chapter_name ?? null),
                'topic_title' => $materialTopic->displayName(),
                'medium' => Material::normalizeMedium($material?->medium) ?: $material?->medium,
            ]);
        });

        ActivityLogger::log(
            'teacher.question.update',
            'Edited '.$type.' question on '.$materialTopic->displayName(),
            $materialTopic,
            [
                'question_key' => $questionKey,
                'question_type' => $type,
                'topic_title' => $materialTopic->displayName(),
            ],
            $teacher
        );

        self::forgetReaderCache($materialTopic);
    }

    public static function setImportant(
        User $teacher,
        MaterialTopic $materialTopic,
        string $questionKey,
        bool $important
    ): bool {
        if (self::isAddedKey($questionKey)) {
            return self::setAddedImportant($teacher, $materialTopic, $questionKey, $important);
        }

        $rawQuestions = MaterialTopicReader::rawUniqueQuestions($materialTopic);
        $match = $rawQuestions->first(function ($question) use ($questionKey) {
            return self::questionKey((string) $question->question_type, (string) $question->question_text) === $questionKey;
        });

        abort_unless($match, 404, 'Question not found in this material.');

        $type = (string) ($match->question_type ?? 'short_answer');

        DB::transaction(function () use ($teacher, $materialTopic, $questionKey, $important, $type) {
            $topic = MaterialTopic::query()->lockForUpdate()->findOrFail($materialTopic->id);
            $edits = is_array($topic->question_edits) ? $topic->question_edits : [];
            $previous = is_array($edits[$questionKey] ?? null) ? $edits[$questionKey] : [];

            if ($important) {
                $previous['important'] = true;
                $previous['important_by'] = $teacher->id;
                $previous['important_at'] = now()->toIso8601String();
                $previous['question_type'] = $previous['question_type'] ?? $type;
                $edits[$questionKey] = $previous;
            } else {
                unset($previous['important'], $previous['important_by'], $previous['important_at']);
                $hasEdit = array_key_exists('question_text', $previous)
                    || array_key_exists('answer', $previous)
                    || array_key_exists('options', $previous);
                if ($hasEdit) {
                    $edits[$questionKey] = $previous;
                } else {
                    unset($edits[$questionKey]);
                }
            }

            $topic->forceFill([
                'question_edits' => $edits === [] ? null : $edits,
                'updated_at' => now(),
            ])->save();
        });

        ActivityLogger::log(
            'teacher.question.important',
            ($important ? 'Marked important: ' : 'Cleared important: ').$type.' on '.$materialTopic->displayName(),
            $materialTopic,
            [
                'question_key' => $questionKey,
                'question_type' => $type,
                'important' => $important,
            ],
            $teacher
        );

        return $important;
    }

    /**
     * @param  array{question_text:string,answer:?string,options:?array}  $payload
     */
    public static function storeAdded(
        User $teacher,
        MaterialTopic $materialTopic,
        string $type,
        array $payload
    ): string {
        abort_unless(in_array($type, self::ADDABLE_TYPES, true), 422);

        $material = $materialTopic->relationLoaded('material')
            ? $materialTopic->material
            : $materialTopic->material()->first();

        $text = MathMarkup::sanitize($payload['question_text']);
        $answer = MathMarkup::sanitize($payload['answer'] ?? null);
        $options = self::sanitizeOptions($payload['options'] ?? null);
        abort_unless($text !== '', 422, 'Question is required.');

        $id = 'added_'.Str::lower(Str::random(32));

        DB::transaction(function () use ($teacher, $materialTopic, $material, $type, $text, $answer, $options, $id) {
            $topic = MaterialTopic::query()->lockForUpdate()->findOrFail($materialTopic->id);
            $edits = is_array($topic->question_edits) ? $topic->question_edits : [];
            $added = self::addedRows($edits);
            $added[] = [
                'id' => $id,
                'question_type' => $type,
                'question_text' => $text,
                'answer' => $answer,
                'options' => $options,
                'created_at' => now()->toIso8601String(),
                'created_by' => $teacher->id,
            ];
            $edits[self::ADDED_KEY] = $added;

            $topic->forceFill([
                'question_edits' => $edits,
                'updated_at' => now(),
            ])->save();

            MaterialQuestionEditLog::query()->create([
                'teacher_id' => $teacher->id,
                'material_topic_id' => $topic->id,
                'material_id' => $material?->id,
                'question_key' => $id,
                'question_type' => $type,
                'old_question_text' => null,
                'new_question_text' => $text,
                'old_answer' => null,
                'new_answer' => $answer,
                'old_options' => null,
                'new_options' => $options,
                'subject_name' => $material?->subject,
                'chapter_name' => method_exists($material, 'displayChapterName') ? $material->displayChapterName() : ($material?->chapter_name ?? null),
                'topic_title' => $topic->displayName(),
                'medium' => Material::normalizeMedium($material?->medium) ?: $material?->medium,
            ]);
        });

        ActivityLogger::log(
            'teacher.question.add',
            'Added '.$type.' question on '.$materialTopic->displayName(),
            $materialTopic,
            [
                'question_key' => $id,
                'question_type' => $type,
                'topic_title' => $materialTopic->displayName(),
            ],
            $teacher
        );

        self::forgetReaderCache($materialTopic);

        return $id;
    }

    public static function deleteAdded(User $teacher, MaterialTopic $materialTopic, string $questionKey): void
    {
        abort_unless(self::isAddedKey($questionKey), 404);

        $material = $materialTopic->relationLoaded('material')
            ? $materialTopic->material
            : $materialTopic->material()->first();

        $removed = null;
        DB::transaction(function () use ($teacher, $materialTopic, $material, $questionKey, &$removed) {
            $topic = MaterialTopic::query()->lockForUpdate()->findOrFail($materialTopic->id);
            $edits = is_array($topic->question_edits) ? $topic->question_edits : [];
            $kept = [];
            foreach (self::addedRows($edits) as $row) {
                if ((string) ($row['id'] ?? '') === $questionKey) {
                    $removed = $row;
                    continue;
                }
                $kept[] = $row;
            }
            abort_unless(is_array($removed), 404, 'Question not found in this material.');
            $edits[self::ADDED_KEY] = $kept;
            if ($kept === []) {
                unset($edits[self::ADDED_KEY]);
            }

            $topic->forceFill([
                'question_edits' => $edits === [] ? null : $edits,
                'updated_at' => now(),
            ])->save();

            MaterialQuestionEditLog::query()->create([
                'teacher_id' => $teacher->id,
                'material_topic_id' => $topic->id,
                'material_id' => $material?->id,
                'question_key' => $questionKey,
                'question_type' => (string) ($removed['question_type'] ?? ''),
                'old_question_text' => (string) ($removed['question_text'] ?? ''),
                'new_question_text' => null,
                'old_answer' => is_array($removed['answer'] ?? null) ? json_encode($removed['answer'], JSON_UNESCAPED_UNICODE) : (string) ($removed['answer'] ?? ''),
                'new_answer' => null,
                'old_options' => is_array($removed['options'] ?? null) ? $removed['options'] : null,
                'new_options' => null,
                'subject_name' => $material?->subject,
                'chapter_name' => method_exists($material, 'displayChapterName') ? $material->displayChapterName() : ($material?->chapter_name ?? null),
                'topic_title' => $topic->displayName(),
                'medium' => Material::normalizeMedium($material?->medium) ?: $material?->medium,
            ]);
        });

        ActivityLogger::log(
            'teacher.question.delete',
            'Deleted added question on '.$materialTopic->displayName(),
            $materialTopic,
            [
                'question_key' => $questionKey,
                'topic_title' => $materialTopic->displayName(),
            ],
            $teacher
        );

        self::forgetReaderCache($materialTopic);
    }

    /**
     * @param  array{question_text:string,answer:?string,options:?array}  $payload
     */
    private static function updateAdded(
        User $teacher,
        MaterialTopic $materialTopic,
        ?Material $material,
        string $questionKey,
        array $payload
    ): void {
        $text = MathMarkup::sanitize($payload['question_text']);
        $answer = MathMarkup::sanitize($payload['answer'] ?? null);
        $options = self::sanitizeOptions($payload['options'] ?? null);
        abort_unless($text !== '', 422, 'Question is required.');

        DB::transaction(function () use ($teacher, $materialTopic, $material, $questionKey, $text, $answer, $options) {
            $topic = MaterialTopic::query()->lockForUpdate()->findOrFail($materialTopic->id);
            $edits = is_array($topic->question_edits) ? $topic->question_edits : [];
            $added = self::addedRows($edits);
            $found = false;
            $previous = null;
            foreach ($added as $index => $row) {
                if ((string) ($row['id'] ?? '') !== $questionKey) {
                    continue;
                }
                $previous = $row;
                $added[$index]['question_text'] = $text;
                $added[$index]['answer'] = $answer;
                $added[$index]['options'] = $options;
                $added[$index]['updated_at'] = now()->toIso8601String();
                $added[$index]['updated_by'] = $teacher->id;
                $found = true;
                break;
            }
            abort_unless($found && is_array($previous), 404, 'Question not found in this material.');
            $edits[self::ADDED_KEY] = $added;

            $topic->forceFill([
                'question_edits' => $edits,
                'updated_at' => now(),
            ])->save();

            MaterialQuestionEditLog::query()->create([
                'teacher_id' => $teacher->id,
                'material_topic_id' => $topic->id,
                'material_id' => $material?->id,
                'question_key' => $questionKey,
                'question_type' => (string) ($previous['question_type'] ?? ''),
                'old_question_text' => (string) ($previous['question_text'] ?? ''),
                'new_question_text' => $text,
                'old_answer' => is_array($previous['answer'] ?? null) ? json_encode($previous['answer'], JSON_UNESCAPED_UNICODE) : (string) ($previous['answer'] ?? ''),
                'new_answer' => $answer,
                'old_options' => is_array($previous['options'] ?? null) ? $previous['options'] : null,
                'new_options' => $options,
                'subject_name' => $material?->subject,
                'chapter_name' => method_exists($material, 'displayChapterName') ? $material->displayChapterName() : ($material?->chapter_name ?? null),
                'topic_title' => $topic->displayName(),
                'medium' => Material::normalizeMedium($material?->medium) ?: $material?->medium,
            ]);
        });

        ActivityLogger::log(
            'teacher.question.update',
            'Edited added question on '.$materialTopic->displayName(),
            $materialTopic,
            [
                'question_key' => $questionKey,
                'topic_title' => $materialTopic->displayName(),
            ],
            $teacher
        );

        self::forgetReaderCache($materialTopic);
    }

    private static function setAddedImportant(User $teacher, MaterialTopic $materialTopic, string $questionKey, bool $important): bool
    {
        $type = '';
        DB::transaction(function () use ($teacher, $materialTopic, $questionKey, $important, &$type) {
            $topic = MaterialTopic::query()->lockForUpdate()->findOrFail($materialTopic->id);
            $edits = is_array($topic->question_edits) ? $topic->question_edits : [];
            $added = self::addedRows($edits);
            $found = false;
            foreach ($added as $index => $row) {
                if ((string) ($row['id'] ?? '') !== $questionKey) {
                    continue;
                }
                $type = (string) ($row['question_type'] ?? '');
                if ($important) {
                    $added[$index]['important'] = true;
                    $added[$index]['important_by'] = $teacher->id;
                    $added[$index]['important_at'] = now()->toIso8601String();
                } else {
                    unset($added[$index]['important'], $added[$index]['important_by'], $added[$index]['important_at']);
                }
                $found = true;
                break;
            }
            abort_unless($found, 404, 'Question not found in this material.');
            $edits[self::ADDED_KEY] = $added;
            $topic->forceFill([
                'question_edits' => $edits,
                'updated_at' => now(),
            ])->save();
        });

        ActivityLogger::log(
            'teacher.question.important',
            ($important ? 'Marked important: ' : 'Cleared important: ').$type.' on '.$materialTopic->displayName(),
            $materialTopic,
            [
                'question_key' => $questionKey,
                'question_type' => $type,
                'important' => $important,
            ],
            $teacher
        );

        return $important;
    }

    /**
     * @param  mixed  $options
     * @return array<int|string, mixed>|null
     */
    public static function sanitizeOptions(mixed $options): ?array
    {
        if (! is_array($options) || $options === []) {
            return null;
        }

        if (isset($options['column_a']) || isset($options['column_b'])) {
            $columnA = array_values(array_filter(array_map(
                fn ($line) => MathMarkup::sanitize(is_string($line) ? $line : ''),
                is_array($options['column_a'] ?? null) ? $options['column_a'] : []
            ), fn ($line) => $line !== ''));
            $columnB = array_values(array_filter(array_map(
                fn ($line) => MathMarkup::sanitize(is_string($line) ? $line : ''),
                is_array($options['column_b'] ?? null) ? $options['column_b'] : []
            ), fn ($line) => $line !== ''));

            return ($columnA === [] && $columnB === []) ? null : ['column_a' => $columnA, 'column_b' => $columnB];
        }

        if (array_is_list($options)) {
            $list = array_values(array_filter(array_map(
                fn ($line) => MathMarkup::sanitize(is_string($line) ? $line : ''),
                $options
            ), fn ($line) => $line !== ''));

            return $list === [] ? null : $list;
        }

        $assoc = [];
        foreach ($options as $key => $value) {
            $text = MathMarkup::sanitize(is_string($value) ? $value : '');
            if ($text === '') {
                continue;
            }
            $assoc[(string) $key] = $text;
        }

        return $assoc === [] ? null : $assoc;
    }

    public static function forgetReaderCache(MaterialTopic $materialTopic): void
    {
        $version = optional($materialTopic->updated_at)?->getTimestamp() ?? 0;
        foreach (range(max(0, $version - 5), $version + 2) as $stamp) {
            try {
                Cache::forget('material-topic-reader:v2:'.$materialTopic->id.':'.$stamp);
                Cache::forget('material-topic-reader:v3:'.$materialTopic->id.':'.$stamp);
            } catch (\Throwable $e) {
                // ignore cache backend issues
            }
        }
    }
}
