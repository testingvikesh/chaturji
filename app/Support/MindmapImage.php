<?php

namespace App\Support;

use App\Models\Material;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MindmapImage
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public static function url(Material $material, string $page): ?string
    {
        $page = self::page($page);
        if ($page === '' || self::path($material->id, $page) === null) {
            return null;
        }

        return route('mindmap-images.show', ['material' => $material, 'page' => $page]);
    }

    public static function path(int $materialId, string $page): ?string
    {
        $page = self::page($page);
        if ($page === '') {
            return null;
        }

        foreach (self::EXTENSIONS as $extension) {
            $path = "mindmaps/{$materialId}/{$page}.{$extension}";
            if (Storage::disk('local')->exists($path)) {
                return $path;
            }
        }

        return null;
    }

    public static function store(int $materialId, string $page, UploadedFile $file): void
    {
        $page = self::page($page);
        self::delete($materialId, $page);

        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg'));
        if (! in_array($extension, self::EXTENSIONS, true)) {
            $extension = 'jpg';
        }

        $file->storeAs("mindmaps/{$materialId}", $page.'.'.$extension, 'local');
    }

    public static function delete(int $materialId, string $page): void
    {
        $page = self::page($page);
        if ($page === '') {
            return;
        }

        foreach (self::EXTENSIONS as $extension) {
            Storage::disk('local')->delete("mindmaps/{$materialId}/{$page}.{$extension}");
        }
    }

    public static function page(string $page): string
    {
        $page = trim($page);

        return preg_match('/^[A-Za-z0-9._-]{1,40}$/', $page) === 1 ? $page : '';
    }
}
