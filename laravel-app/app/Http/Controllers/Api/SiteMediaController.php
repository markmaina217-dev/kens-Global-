<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteMedia;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SiteMediaController extends Controller
{
    private const SLOTS = [
        'brand-mark' => 'Brand mark',
        'home-hero' => 'Home hero creative mark',
        'home-feature' => 'Home creative mark feature',
        'about-hero' => 'About hero creative mark',
        'jobs-hero' => 'Opportunities hero image',
    ];

    public function index(): JsonResponse
    {
        $media = SiteMedia::query()->get()->keyBy('slot')->map(fn (SiteMedia $item): array => [
            'label' => $item->label,
            'url' => asset($item->path),
            'mime_type' => $item->mime_type,
            'updated_at' => $item->updated_at,
        ]);

        return response()->json(['slots' => self::SLOTS, 'media' => $media]);
    }

    public function store(Request $request, string $slot, AuditLogger $audit): JsonResponse
    {
        abort_unless(isset(self::SLOTS[$slot]), 404, 'Unknown site media slot.');
        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
        ]);

        $file = $validated['image'];
        $extension = $file->extension() ?: 'img';
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        $directory = public_path('uploads/site-media');
        File::ensureDirectoryExists($directory);
        $filename = Str::uuid().'.'.$extension;
        $file->move($directory, $filename);
        $path = 'uploads/site-media/'.$filename;

        $previousPath = SiteMedia::query()->where('slot', $slot)->value('path');
        $media = SiteMedia::updateOrCreate(['slot' => $slot], [
            'label' => self::SLOTS[$slot],
            'path' => $path,
            'mime_type' => $mimeType,
            'uploaded_by' => $request->user()->id,
        ]);
        if ($previousPath && str_starts_with($previousPath, 'uploads/site-media/')) {
            File::delete(public_path($previousPath));
        }
        $audit->record($request, 'site_media.replaced', $media, ['slot' => $slot]);

        return response()->json(['media' => [
            'slot' => $slot,
            'label' => $media->label,
            'url' => asset($media->path),
        ]], $media->wasRecentlyCreated ? 201 : 200);
    }
}
