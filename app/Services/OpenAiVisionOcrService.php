<?php

namespace App\Services;

use App\Support\AnswerSheetParser;
use App\Support\GujaratiTextNormalizer;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiVisionOcrService
{
    public function isConfigured(): bool
    {
        return filled(config('services.openai.key'));
    }

    /**
     * @param  array<int, string>  $imagePaths
     * @param  array<int, array{number: int, expected: string}>  $answerHints
     * @return array{transcription: string, answers: array<int, string>}
     */
    public function extractSheetData(array $imagePaths, array $answerHints = []): array
    {
        $key = config('services.openai.key');

        if (! filled($key)) {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        if ($imagePaths === []) {
            throw new RuntimeException('No images available for OCR.');
        }

        // Question text is not sent. Sending it made the reader invent a sentence
        // instead of copying the handwriting after Ans.
        unset($answerHints);

        $prepared = $this->prepareCopyImages($imagePaths);
        $content = [
            [
                'type' => 'text',
                'text' => $this->copyPrompt(count($prepared['images'])),
            ],
        ];

        foreach ($prepared['images'] as $path) {
            $bytes = file_get_contents($path);

            if ($bytes === false) {
                continue;
            }

            $content[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => 'data:'.$this->mimeForPath($path).';base64,'.base64_encode($bytes),
                    'detail' => 'high',
                ],
            ];
        }

        try {
            $response = $this->chatCompletion($key, [
                'model' => config('services.openai.vision_model', 'gpt-5.6-luna'),
                'temperature' => 0,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You copy handwriting. You never answer the question. You never replace the written words with a different sentence.',
                    ],
                    ['role' => 'user', 'content' => $content],
                ],
            ], 110);
        } finally {
            $this->cleanupPrepared($prepared['temporary']);
        }

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI vision OCR failed: '.$response->body());
        }

        $rawContent = data_get($response->json(), 'choices.0.message.content', '{}');
        $payload = is_array($rawContent)
            ? $rawContent
            : json_decode((string) $rawContent, true);

        if (! is_array($payload)) {
            throw new RuntimeException('OpenAI vision returned invalid JSON.');
        }

        $transcription = GujaratiTextNormalizer::cleanOcr($this->stringValue($payload['transcription'] ?? ''));
        $answers = [];
        $items = [];

        foreach ($payload['items'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $number = (int) ($row['number'] ?? 0);
            $answer = $this->cutAtNextQuestion($this->stringValue($row['answer'] ?? ''));
            $pageIndex = max(0, (int) ($row['page_index'] ?? $row['page'] ?? 0));
            $yPercent = (float) ($row['y_percent'] ?? $row['y'] ?? 50);
            $yPercent = max(5.0, min(95.0, $yPercent));

            if ($number > 0 && $answer !== '') {
                $answers[$number] = $answer;
                $items[$number] = [
                    'number' => $number,
                    'question' => '',
                    'answer' => $answer,
                    'page_index' => $pageIndex,
                    'y_percent' => $yPercent,
                ];
            }
        }

        foreach ($payload['answers'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $number = (int) ($row['number'] ?? 0);
            $answer = $this->cutAtNextQuestion($this->stringValue($row['answer'] ?? ''));

            if ($number > 0 && $answer !== '') {
                $answers[$number] = $answers[$number] ?? $answer;
                if (! isset($items[$number])) {
                    $items[$number] = [
                        'number' => $number,
                        'question' => '',
                        'answer' => $answer,
                        'page_index' => 0,
                        'y_percent' => 50.0,
                    ];
                }
            }
        }

        if ($transcription === '' && $answers === []) {
            throw new RuntimeException('OpenAI vision could not extract answers from the sheet.');
        }

        if ($transcription === '' && $answers !== []) {
            $transcription = $this->buildTextFromAnswers($answers);
        }

        // Q10 Ans - on the page wins over a rewritten JSON answer.
        foreach (AnswerSheetParser::parseRaw($transcription) as $number => $answer) {
            $number = (int) $number;
            $answer = trim((string) $answer);
            if ($number < 1 || $answer === '') {
                continue;
            }
            $answers[$number] = $answer;
            $items[$number] = [
                'number' => $number,
                'question' => '',
                'answer' => $answer,
                'page_index' => (int) ($items[$number]['page_index'] ?? 0),
                'y_percent' => (float) ($items[$number]['y_percent'] ?? 50),
            ];
        }

        $this->applyBandPositions($items, $prepared['bands']);
        ksort($answers);
        ksort($items);

        return [
            'transcription' => $transcription,
            'answers' => $answers,
            'items' => array_values($items),
        ];
    }

    private function copyPrompt(int $imageCount): string
    {
        $scope = $imageCount > 1
            ? 'The images are separate handwriting blocks from one page, first image at the top. Copy each image on its own line. '
            : 'Copy this page from top to bottom. ';

        return $scope
            .'Copy only the ink. Each block is written as Q10 Ans - and then the words. Keep the number written on that block. '
            .'The answer is only the words after Ans. Set question to an empty string. '
            .'Do not add words that are not in the ink. Do not replace the handwriting with another sentence. '
            .'If there are no words after Ans, leave the answer empty. '
            .'Return JSON only: {"transcription":"Q10 Ans - words\nQ11 Ans - words","items":[{"number":10,"question":"","answer":"words","page_index":0,"y_percent":20}],"answers":[{"number":10,"answer":"words"}]}. '
            .'page_index is the image number, starting at 0. One item per numbered block.';
    }

    /**
     * @param  array<int, string>  $imagePaths
     * @return array{images: list<string>, temporary: list<string>, bands: list<array{page_index: int, y_percent: float}>}
     */
    private function prepareCopyImages(array $imagePaths): array
    {
        $enhancer = new AnswerSheetImageEnhancer();
        $images = [];
        $temporary = [];
        $bands = [];

        foreach (array_values($imagePaths) as $pageIndex => $path) {
            $splits = $enhancer->inkBands($path);
            $split = count($splits) >= 2 && ($splits[0]['temporary'] ?? false) === true;

            if (! $split) {
                $images[] = $path;
                $bands[] = ['page_index' => $pageIndex, 'y_percent' => 50.0];

                continue;
            }

            foreach ($splits as $band) {
                $images[] = $band['path'];
                if ($band['temporary']) {
                    $temporary[] = $band['path'];
                }
                $bands[] = [
                    'page_index' => $pageIndex,
                    'y_percent' => (float) $band['y_percent'],
                ];
            }
        }

        if ($images === []) {
            $images = array_values($imagePaths);
            $bands = [];
            foreach ($images as $pageIndex => $unusedPath) {
                $bands[] = ['page_index' => $pageIndex, 'y_percent' => 50.0];
            }
        }

        return [
            'images' => $images,
            'temporary' => $temporary,
            'bands' => $bands,
        ];
    }

    /**
     * @param  list<string>  $paths
     */
    private function cleanupPrepared(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && is_file($path) && str_starts_with($path, sys_get_temp_dir())) {
                @unlink($path);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  list<array{page_index: int, y_percent: float}>  $bands
     */
    private function applyBandPositions(array &$items, array $bands): void
    {
        if (count($bands) < 2 || $items === []) {
            return;
        }

        $numbers = array_map('intval', array_keys($items));
        sort($numbers);
        $pageIndexes = [];

        foreach ($numbers as $number) {
            $pageIndexes[] = (int) ($items[$number]['page_index'] ?? 0);
        }

        $useOrder = count($numbers) === count($bands) || count(array_unique($pageIndexes)) < 2;

        foreach ($numbers as $index => $number) {
            $imageIndex = $useOrder ? $index : (int) ($items[$number]['page_index'] ?? $index);

            if (! isset($bands[$imageIndex])) {
                $imageIndex = min($index, count($bands) - 1);
            }

            $items[$number]['page_index'] = (int) $bands[$imageIndex]['page_index'];
            $items[$number]['y_percent'] = (float) $bands[$imageIndex]['y_percent'];
            $items[$number]['question'] = '';
        }
    }

    /**
     * @param  array<int, string>  $imagePaths
     * @return array<int, string>
     */
    public function extractStructuredAnswers(array $imagePaths, array $answerHints = []): array
    {
        $sheet = $this->extractSheetData($imagePaths, $answerHints);

        return AnswerSheetParser::pickBest(
            AnswerSheetParser::sanitize($sheet['answers'], $sheet['transcription']),
            AnswerSheetParser::sanitizeLenient($sheet['answers'], $sheet['transcription']),
            $sheet['transcription']
        );
    }

    /**
     * @param  array<int, string>  $imagePaths
     */
    public function extractTextFromImages(array $imagePaths): string
    {
        $key = config('services.openai.key');

        if (! filled($key)) {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $content = [
            [
                'type' => 'text',
                'text' => 'Copy only the handwriting on this page. Keep each line as Q10 Ans - and then the words that are written. Do not replace those words with another sentence. Plain text only.',
            ],
        ];

        foreach ($imagePaths as $path) {
            $bytes = file_get_contents($path);

            if ($bytes === false) {
                continue;
            }

            $content[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => 'data:'.$this->mimeForPath($path).';base64,'.base64_encode($bytes),
                    'detail' => 'auto',
                ],
            ];
        }

        $response = $this->chatCompletion($key, [
            'model' => config('services.openai.vision_model', 'gpt-5.6-luna'),
            'messages' => [
                ['role' => 'user', 'content' => $content],
            ],
        ], 55);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI vision OCR failed: '.$response->body());
        }

        $text = trim((string) data_get($response->json(), 'choices.0.message.content', ''));

        if ($text === '') {
            throw new RuntimeException('OpenAI vision could not read text from the uploaded sheet.');
        }

        return $text;
    }

    /**
     * Copy one handwriting strip. The strip is already a single Q Ans block.
     */
    public function copyHandwriting(string $imagePath): string
    {
        $key = config('services.openai.key');

        if (! filled($key)) {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $bytes = file_get_contents($imagePath);

        if ($bytes === false || $bytes === '') {
            throw new RuntimeException('Text not readable. લખાણ વાંચી શકાયું નથી.');
        }

        $response = $this->chatCompletion($key, [
            'model' => config('services.openai.vision_model', 'gpt-5.6-luna'),
            'temperature' => 0,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You copy handwriting. You never answer the question. You never replace the written words with a different sentence.',
                ],
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Copy the handwriting in this one picture. It is a single answer, often written as Q10 Ans - and then one or more lines of words. Join those lines into one line and keep the number that is written. Output only: Q10 Ans - words. Copy the letters you can see. Do not write a meaning and do not add words. Plain text only.',
                        ],
                        [
                            'type' => 'image_url',
                            'image_url' => [
                                'url' => 'data:'.$this->mimeForPath($imagePath).';base64,'.base64_encode($bytes),
                                'detail' => 'high',
                            ],
                        ],
                    ],
                ],
            ],
        ], 45);

        if (! $response->successful()) {
            throw new RuntimeException('Text not readable. લખાણ વાંચી શકાયું નથી.');
        }

        $text = trim((string) data_get($response->json(), 'choices.0.message.content', ''));
        $text = preg_replace('/^```[a-z]*\s*|\s*```$/iu', '', $text) ?? $text;

        return trim($text);
    }

    /**
     * @param  array<int, string>  $answers
     */
    private function buildTextFromAnswers(array $answers): string
    {
        ksort($answers);
        $lines = [];

        foreach ($answers as $number => $answer) {
            $lines[] = "Q{$number} - {$answer}";
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function chatCompletion(string $key, array $body, int $timeout): \Illuminate\Http\Client\Response
    {
        $send = function (array $payload) use ($key, $timeout) {
            return Http::withToken($key)
                ->timeout($timeout)
                ->post('https://api.openai.com/v1/chat/completions', $payload);
        };

        $response = $send($body);
        if ($response->status() === 400 && isset($body['temperature'])) {
            unset($body['temperature']);
            $response = $send($body);
        }
        if ($response->status() === 400 && isset($body['response_format'])) {
            unset($body['response_format']);
            $response = $send($body);
        }

        return $response;
    }

    private function mimeForPath(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/png',
        };
    }

    private function cutAtNextQuestion(string $answer): string
    {
        $cut = preg_replace('/Q\s*\d{1,2}\s*Ans(?:wer)?.*/isu', '', $answer) ?? $answer;

        return trim($cut);
    }

    private function stringValue(mixed $value): string
    {
        if (is_array($value)) {
            $lines = array_map(
                fn (mixed $line) => is_scalar($line) ? trim((string) $line) : '',
                $value
            );

            return trim(implode("\n", array_filter($lines)));
        }

        return trim((string) $value);
    }
}
