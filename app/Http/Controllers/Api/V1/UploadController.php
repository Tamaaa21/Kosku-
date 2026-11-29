<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ImageOptimizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    public function __construct(
        protected ImageOptimizationService $imageOptimizationService
    ) {}

    /**
     * Upload up to 5 images (max 2MB per file) for kos and rooms, auto-converted to WebP.
     */
    public function uploadImages(Request $request): JsonResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:5'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'images.required' => 'Setidaknya satu berkas gambar harus dipilih.',
            'images.max' => 'Maksimal 5 gambar dapat diunggah sekaligus.',
            'images.*.image' => 'Berkas harus berupa gambar valid.',
            'images.*.mimes' => 'Format gambar harus berupa JPG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran masing-masing gambar maksimal 2MB (2048 KB).',
        ]);

        $uploadedUrls = [];

        foreach ($request->file('images') as $file) {
            $path = $this->imageOptimizationService->storeAsWebp($file, 'uploads', 1600, 1600, 82);
            $uploadedUrls[] = url('/storage/'.ltrim($path, '/'));
        }

        return response()->json([
            'message' => 'Gambar berhasil diunggah.',
            'urls' => $uploadedUrls,
        ], 201);
    }
}
