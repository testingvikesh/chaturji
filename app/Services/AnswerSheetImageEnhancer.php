<?php

namespace App\Services;

class AnswerSheetImageEnhancer
{
    /**
     * Fast Hostinger-safe enhance: mild contrast, cap width, smaller JPEG.
     *
     * @return array<int, string>
     */
    public function enhanceAll(array $imagePaths): array
    {
        $enhanced = [];

        foreach ($imagePaths as $path) {
            $enhanced[] = $this->enhance($path);
        }

        return $enhanced;
    }

    public function enhance(string $imagePath): string
    {
        if (! extension_loaded('gd') || ! is_file($imagePath)) {
            return $imagePath;
        }

        $image = $this->loadImage($imagePath);

        if ($image === null) {
            return $imagePath;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $targetWidth = 2200;

        // Keep handwriting large enough to read. Do not grayscale the photo.
        if ($width > $targetWidth) {
            $scale = $targetWidth / $width;
            $newW = $targetWidth;
            $newH = max(1, (int) round($height * $scale));
            $resized = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $width, $height);
            imagedestroy($image);
            $image = $resized;
        } elseif ($width > 0 && $width < 1100) {
            $scale = min(2.0, 1600 / $width);
            $newW = (int) round($width * $scale);
            $newH = (int) round($height * $scale);
            $resized = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        imagefilter($image, IMG_FILTER_CONTRAST, -12);
        imagefilter($image, IMG_FILTER_BRIGHTNESS, 6);

        $output = tempnam(sys_get_temp_dir(), 'sheet_enhanced_');

        if ($output === false) {
            imagedestroy($image);

            return $imagePath;
        }

        $output .= '.jpg';
        imagejpeg($image, $output, 92);
        imagedestroy($image);

        return $output;
    }

    /**
     * Cut a page into the handwriting blocks separated by blank space.
     * One photo of Q10 / Q11 / Q12 becomes three strips so each answer is copied alone.
     *
     * @return list<array{path: string, y_percent: float, temporary: bool}>
     */
    public function inkBands(string $imagePath): array
    {
        $single = [['path' => $imagePath, 'y_percent' => 50.0, 'temporary' => false]];

        if (! extension_loaded('gd') || ! is_file($imagePath)) {
            return $single;
        }

        $image = $this->loadImage($imagePath);

        if ($image === null) {
            return $single;
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width < 80 || $height < 80) {
            imagedestroy($image);

            return $single;
        }

        $left = (int) round($width * 0.03);
        $right = (int) round($width * 0.88);
        $stepX = max(1, (int) floor(($right - $left) / 360));
        $ink = array_fill(0, $height, false);

        for ($y = 0; $y < $height; $y++) {
            $dark = 0;
            $seen = 0;

            for ($x = $left; $x < $right; $x += $stepX) {
                $rgb = imagecolorat($image, $x, $y);
                $seen++;
                if ((($rgb >> 16) & 255) < 150 && (($rgb >> 8) & 255) < 150 && ($rgb & 255) < 150) {
                    $dark++;
                }
            }

            $ink[$y] = $seen > 0 && ($dark / $seen) >= 0.02;
        }

        $dilate = max(3, (int) round($height * 0.006));
        $closed = $ink;

        for ($y = 0; $y < $height; $y++) {
            if (! $ink[$y]) {
                continue;
            }

            $from = max(0, $y - $dilate);
            $to = min($height - 1, $y + $dilate);

            for ($yy = $from; $yy <= $to; $yy++) {
                $closed[$yy] = true;
            }
        }

        $runs = [];
        $start = null;

        for ($y = 0; $y < $height; $y++) {
            if ($closed[$y] && $start === null) {
                $start = $y;
            }

            if ($start !== null && (! $closed[$y] || $y === $height - 1)) {
                $end = $closed[$y] ? $y : $y - 1;
                if (($end - $start) >= max(10, (int) round($height * 0.012))) {
                    $runs[] = [$start, $end];
                }
                $start = null;
            }
        }

        $mergeGap = (int) round($height * 0.04);
        $merged = [];

        foreach ($runs as $run) {
            if ($merged === []) {
                $merged[] = $run;

                continue;
            }

            $last = count($merged) - 1;

            if ($run[0] - $merged[$last][1] <= $mergeGap) {
                $merged[$last][1] = $run[1];
            } else {
                $merged[] = $run;
            }
        }

        if (count($merged) < 2 || count($merged) > 12) {
            imagedestroy($image);

            return $single;
        }

        $pad = (int) round($height * 0.015);
        $bands = [];

        foreach ($merged as $run) {
            $y1 = max(0, $run[0] - $pad);
            $y2 = min($height - 1, $run[1] + $pad);
            $cropH = $y2 - $y1 + 1;

            if ($cropH < 16 || $this->isPhotoEdge($image, $run[0], $run[1], $left, $right, $stepX)) {
                continue;
            }

            $crop = imagecreatetruecolor($width, $cropH);
            $white = imagecolorallocate($crop, 255, 255, 255);
            imagefilledrectangle($crop, 0, 0, $width, $cropH, $white);
            imagecopy($crop, $image, 0, 0, 0, $y1, $width, $cropH);

            $output = tempnam(sys_get_temp_dir(), 'sheet_band_');

            if ($output === false) {
                imagedestroy($crop);

                continue;
            }

            $output .= '.jpg';
            imagejpeg($crop, $output, 92);
            imagedestroy($crop);

            $bands[] = [
                'path' => $output,
                'y_percent' => round((($y1 + $y2) / 2) / $height * 100, 1),
                'temporary' => true,
            ];
        }

        imagedestroy($image);

        if (count($bands) < 2) {
            foreach ($bands as $band) {
                if (is_file($band['path'])) {
                    @unlink($band['path']);
                }
            }

            return $single;
        }

        return $bands;
    }

    /**
     * @param  array<int, string>  $paths
     * @param  array<int, string>  $originalPaths
     */
    public function cleanup(array $paths, array $originalPaths): void
    {
        foreach ($paths as $path) {
            if (! in_array($path, $originalPaths, true) && str_starts_with($path, sys_get_temp_dir())) {
                @unlink($path);
            }
        }
    }

    private function isPhotoEdge(\GdImage $image, int $y1, int $y2, int $left, int $right, int $stepX): bool
    {
        $dark = 0;
        $seen = 0;
        $yStep = max(1, (int) floor(($y2 - $y1) / 24));

        for ($y = $y1; $y <= $y2; $y += $yStep) {
            for ($x = $left; $x < $right; $x += $stepX) {
                $rgb = imagecolorat($image, $x, $y);
                $seen++;
                if ((($rgb >> 16) & 255) < 150 && (($rgb >> 8) & 255) < 150 && ($rgb & 255) < 150) {
                    $dark++;
                }
            }
        }

        return $seen > 0 && ($dark / $seen) >= 0.22;
    }

    private function loadImage(string $path): ?\GdImage
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($path) ?: null,
            'png' => @imagecreatefrompng($path) ?: null,
            'webp' => function_exists('imagecreatefromwebp') ? (@imagecreatefromwebp($path) ?: null) : null,
            default => null,
        };
    }
}
