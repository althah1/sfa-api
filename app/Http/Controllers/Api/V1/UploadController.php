<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file'   => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120', // maks 5 MB
            'folder' => 'nullable|string|max:50',
        ]);

        // Sanitasi nama folder agar aman dari path traversal
        $folder = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('folder', 'general')) ?: 'general';

        $file = $request->file('file');
        $ext = $file->getClientOriginalExtension();
        $filename = now()->format('YmdHis') . '_' . Str::random(10) . '.' . $ext;

        // Tersimpan di storage/app/public/uploads/{folder}/{filename}
        $path = $file->storeAs("uploads/{$folder}", $filename, 'public');

        return response()->json([
            'message' => 'Berkas berhasil diunggah.',
            'path'    => $path,                       // contoh: uploads/perusahaan/20261203_abc.png
            'url'     => Storage::url($path),         // contoh: /storage/uploads/perusahaan/20261203_abc.png
            'full_url'=> asset(Storage::url($path)),  // contoh: http://127.0.0.1:8000/storage/uploads/...
        ], 201);
    }
}