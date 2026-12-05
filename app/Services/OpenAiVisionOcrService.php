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

        $hintText = $this->buildHintText($answerHints);

        $content = [
            [
                'type' => 'text',
                'text' => trim(
                    'Read the photo of the handwritten sheet. Copy only the ink you can see. '
                    .'Each answer starts at Q10 Ans -, Q11 Ans -, or Q12 Ans -. '
                    .'Put each answer in its own block. Never place Q11 or Q12 inside the Q10 answer. '
                    .'Do not invent words, do not complete a poem, and do not use a textbook answer. '
                    .'transcription example: "Q10 Ans - words\nQ11 Ans - words\nQ12 Ans - words". '
                    .\App\Support\AiPrompt::get('ocr_sheet').' '.$hintText
                ),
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
                    'detail' => 'high',
                ],
            ];
        }

        $response = $this->chatCompletion($key, [
            'model' => config('services.openai.vision_model', 'gpt-5.6-luna'),
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'user', 'content' => $content],
            ],
        ], 110);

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
            $question = $this->stringValue($row['question'] ?? '');
            $answer = $this->cutAtNextQuestion($this->stringValue($row['answer'] ?? ''));
            $pageIndex = max(0, (int) ($row['page_index'] ?? $row['page'] ?? 0));
            $yPercent = (float) ($row['y_percent'] ?? $row['y'] ?? 50);
            $yPercent = max(5.0, min(95.0, $yPercent));

            if ($number > 0 && $answer !== '') {
                $answers[$number] = $answer;
                $items[$number] = [
                    'number' => $number,
                    'question' => $question,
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
                'question' => (string) ($items[$number]['question'] ?? ''),
                'answer' => $answer,
                'page_index' => (int) ($items[$number]['page_index'] ?? 0),
                'y_percent' => (float) ($items[$number]['y_percent'] ?? 50),
            ];
        }

        ksort($answers);
        ksort($items);

        return [
            'transcription' => $transcription,
            'answers' => $answers,
            'items' => array_values($items),
        ];
    }

    /**
     * @param  array<int, array{number: int, expected: string}>  $answerHints
     */
    private function buildHintText(array $answerHints): string
    {
        if ($answerHints === []) {
            return '';
        }

        $lines = [];

        foreach (array_slice($answerHints, 0, 16) as $hint) {
            $number = (int) ($hint['number'] ?? 0);
            if ($number < 1) {
                continue;
            }
            $lines[] = 'Q'.$number;
        }

        if ($lines === []) {
            return '';
        }

        return 'Question numbers on this paper: '.implode(', ', $lines).'. Copy only the handwriting after each Ans. Do not write the official answer. ';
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
                'text' => \App\Support\AiPrompt::get('ocr_text'),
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
        if ($response->status() === 400) {
            unset($body['temperature'], $body['response_format']);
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
