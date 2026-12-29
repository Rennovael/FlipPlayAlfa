<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UploadMediaCoverRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $query = Media::query()->with('users')->orderBy('title');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->string('search')->toString().'%');
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        return MediaResource::collection($query->get());
    }

    public function store(StoreMediaRequest $request)
    {
        $attributes = $request->validated();
        $cover = $attributes['cover'] ?? null;
        unset($attributes['cover']);

        if ($cover) {
            $attributes['file_path'] = $cover->store('covers', 'public');
        }

        $media = Media::create($attributes);

        return (new MediaResource($media->load('users')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Media $media)
    {
        return new MediaResource($media->load('users'));
    }

    public function cover(Media $media)
    {
        if (! $media->file_path || ! Storage::disk('public')->exists($media->file_path)) {
            return response()->json(['message' => 'Cover tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        return Storage::disk('public')->response($media->file_path);
    }

    public function uploadCover(UploadMediaCoverRequest $request, Media $media)
    {
        $previousPath = $media->file_path;
        $media->file_path = $request->file('cover')->store('covers', 'public');
        $media->save();

        if ($previousPath) {
            Storage::disk('public')->delete($previousPath);
        }

        return new MediaResource($media->load('users'));
    }

    public function update(UpdateMediaRequest $request, Media $media)
    {
        $attributes = $request->validated();
        $cover = $attributes['cover'] ?? null;
        unset($attributes['cover']);

        if ($cover) {
            $previousPath = $media->file_path;
            $attributes['file_path'] = $cover->store('covers', 'public');
            $media->update($attributes);

            if ($previousPath) {
                Storage::disk('public')->delete($previousPath);
            }
        } else {
            $media->update($attributes);
        }

        return new MediaResource($media->load('users'));
    }

    public function destroy(Media $media): Response
    {
        $coverPath = $media->file_path;
        $media->delete();

        if ($coverPath) {
            Storage::disk('public')->delete($coverPath);
        }

        return response()->noContent();
    }
}
