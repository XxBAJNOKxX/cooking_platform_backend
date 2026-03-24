<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function uploadMediaFile(Request $request)
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:5120'],
            'folder' => ['nullable', 'string', 'in:avatars,recipes,reviews,tools']
        ]);

        $folder = $request->input('folder', 'uploads');
        $path = $request->file('file')->store($folder, 'public');

        return response()->json([
            'message' => 'File uploaded successfully',
            'url' => url(Storage::url($path)),
            'path' => $path
        ], 201);
    }
}
