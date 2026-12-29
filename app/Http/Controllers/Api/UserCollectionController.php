<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UserCollectionController extends Controller
{
    public function index(Request $request, User $user): UserResource
    {
        $this->ensureOwnCollection($request, $user);

        return new UserResource($user->load('media'));
    }

    public function store(Request $request, User $user, Media $media)
    {
        $this->ensureOwnCollection($request, $user);

        $attachedIds = $user->media()->syncWithoutDetaching([$media->id])['attached'];
        $status = $attachedIds === []
            ? Response::HTTP_OK
            : Response::HTTP_CREATED;

        return (new UserResource($user->load('media')))
            ->additional([
                'message' => $attachedIds === []
                    ? 'Media sudah ada di koleksi pengguna.'
                    : 'Media berhasil ditambahkan ke koleksi pengguna.',
            ])
            ->response()
            ->setStatusCode($status);
    }

    public function destroy(Request $request, User $user, Media $media)
    {
        $this->ensureOwnCollection($request, $user);

        $user->media()->detach($media->id);

        return (new UserResource($user->load('media')))
            ->additional(['message' => 'Media dihapus dari koleksi pengguna.'])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    private function ensureOwnCollection(Request $request, User $user): void
    {
        if ($request->user('api')?->getKey() !== $user->getKey()) {
            abort(response()->json([
                'message' => 'Akses ditolak. Koleksi ini milik pengguna lain.',
            ], Response::HTTP_FORBIDDEN));
        }
    }
}
