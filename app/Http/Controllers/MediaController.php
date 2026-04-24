<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Kép-feltöltés végpont — random fájlnévvel és extension whitelist-tel.
 */
class MediaController extends Controller
{
    private const ALLOWED_EXTENSIONS = ['jpeg', 'jpg', 'png', 'gif', 'webp'];

    public function uploadMediaFile(Request $request)
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:5120'],
            'folder' => ['nullable', 'string', 'in:avatars,recipes,reviews,tools']
        ]);

        $folder = $request->input('folder', 'recipes');
        $file = $request->file('file');

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $extension = $file->extension();
        }

        $filename = now()->format('YmdHis') . '_' . Str::random(16) . '.' . $extension;

        $path = $file->storeAs($folder, $filename, 'public');

        return response()->json([
            'message' => 'Fájl sikeresen feltöltve.',
            'url' => url(Storage::url($path)),
            'path' => $path
        ], 201);
    }
}
