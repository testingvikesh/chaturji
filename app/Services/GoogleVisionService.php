<?php

namespace App\Services;

use App\Support\TextSanitizer;
use RuntimeException;

class GoogleVisionService
{
    public function __construct(
        private readonly PdfPageRasterizer $pageRasterizer,
    ) {}

    public function isConfigured(): bool
    {
        return filled(config('services.google_vision.key'));
    }

    public function extractTextFromImage(string $imagePath): string
    {
        return $this->readImage($imagePath)['text'];
    }

    /**
     * Copy the glyphs on the image. This does not write a new sentence.
     *
     * @return array{text: string, confidence: float}
     */
    public function readImage(string $imagePath): array
    {
        $key = config('services.google_vision.key');

        if (! filled($key)) {
            throw new RuntimeException('Google Vision API key is not configured.');
        }

        $bytes = file_get_contents($imagePath);

        if ($bytes === false || $bytes === '') {
            throw new RuntimeException('Text not readable. લખાણ વાંચી શકાયું નથી.');
        }

        $response = \Illuminate\Support\Facades\Http::timeout(90)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post(
                'https://vision.googleapis.com/v1/images:annotate?key='.$key,
                [
                    'requests' => [[
                        'image' => ['content' => base64_encode($bytes)],
                        'features' => [['type' => 'DOCUMENT_TEXT_DETECTION']],
                        'imageContext' => ['languageHints' => ['gu', 'en']],
                    ]],
                ]
            );

        if (! $response->successful()) {
            throw new RuntimeException('Text not readable. લખાણ વાંચી શકાયું નથી.');
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new RuntimeException('Text not readable. લખાણ વાંચી શકાયું નથી.');
        }

        if (filled(data_get($json, 'responses.0.error.message'))) {
            throw new RuntimeException('Text not readable. લખાણ વાંચી શકાયું નથી.');
        }

        $text = trim((string) data_get($json, 'responses.0.fullTextAnnotation.text', ''));

        if ($text === '') {
            $text = trim((string) data_get($json, 'responses.0.textAnnotations.0.description', ''));
        }

        return [
            'text' => $text,
            'confidence' => $this->averageWordConfidence($json),
        ];
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function averageWordConfidence(array $json): float
    {
        $blocks = data_get($json, 'responses.0.fullTextAnnotation.pages.0.blocks', []);
        $total = 0.0;
        $count = 0;

        if (! is_array($blocks)) {
            return 0.0;
        }

        foreach ($blocks as $block) {
            foreach ($block['paragraphs'] ?? [] as $paragraph) {
                if (! is_array($paragraph)) {
                    continue;
                }

                foreach ($paragraph['words'] ?? [] as $word) {
                    if (! is_array($word) || ! isset($word['confidence'])) {
                        continue;
                    }

                    $total += (float) $word['confidence'];
                    $count++;
                }
            }
        }

        if ($count === 0) {
            $pageConfidence = data_get($json, 'responses.0.fullTextAnnotation.pages.0.confidence');

            return is_numeric($pageConfidence) ? (float) $pageConfidence : 0.0;
        }

        return $total / $count;
    }

    public function extractTextFromPdf(string $pdfPath): string
    {
        $images = $this->pageRasterizer->rasterize($pdfPath);
        $textParts = [];

        try {
            foreach ($images as $imagePath) {
                $pageText = $this->extractTextFromImage($imagePath);

                if ($pageText !== '') {
                    $textParts[] = $pageText;
                }
            }
        } finally {
            foreach ($images as $imagePath) {
                @unlink($imagePath);
            }
        }

        $text = trim(implode("\n\n", $textParts));

        if ($text === '' || ! TextSanitizer::isReadableText($text)) {
            throw new RuntimeException('Google Vision could not read text from this PDF.');
        }

        return $text;
    }
}
