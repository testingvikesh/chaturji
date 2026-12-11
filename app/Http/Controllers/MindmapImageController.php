<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Support\MindmapImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MindmapImageController extends Controller
{
    public function show(Material $material, string $page): StreamedResponse
    {
        $path = MindmapImage::path($material->id, $page);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function store(Request $request, Material $material): RedirectResponse
    {
        $this->canManage();

        $validated = $request->validate([
            'page' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        MindmapImage::store($material->id, $validated['page'], $request->file('image'));

        return back()->with('success', 'Mindmap image saved for page '.$validated['page'].'.');
    }

    public function destroy(Request $request, Material $material, string $page): RedirectResponse
    {
        $this->canManage();
        MindmapImage::delete($material->id, $page);

        return back()->with('success', 'Mindmap image deleted.');
    }

    private function canManage(): void
    {
        $role = auth()->user()->role ?? null;
        abort_unless(in_array($role, ['admin', 'teacher'], true), 403);
    }
}
