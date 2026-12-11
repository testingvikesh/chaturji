<?php

namespace App\Support;

class JoinQr
{
    public static function svg(string $text): string
    {
        require_once __DIR__.'/qrcode-lib.php';

        $qr = \QRCode::getMinimumQRCode($text, \QR_ERROR_CORRECT_LEVEL_M);
        $count = $qr->getModuleCount();
        $scale = 8;
        $margin = 2;
        $size = ($count + ($margin * 2)) * $scale;
        $rects = '';

        for ($row = 0; $row < $count; $row++) {
            for ($col = 0; $col < $count; $col++) {
                if (! $qr->isDark($row, $col)) {
                    continue;
                }
                $x = ($col + $margin) * $scale;
                $y = ($row + $margin) * $scale;
                $rects .= '<rect x="'.$x.'" y="'.$y.'" width="'.$scale.'" height="'.$scale.'" fill="#1a367c"/>';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$size.' '.$size.'" shape-rendering="crispEdges" role="img">'
            .'<rect width="100%" height="100%" fill="#ffffff"/>'
            .$rects
            .'</svg>';
    }

    public static function joinUrl(): string
    {
        $host = request()->getHttpHost();
        $local = $host === 'localhost'
            || str_starts_with($host, '127.0.0.1')
            || str_starts_with($host, 'localhost:');
        $scheme = $local ? request()->getScheme() : 'https';

        return $scheme.'://'.$host.'/join';
    }
}
