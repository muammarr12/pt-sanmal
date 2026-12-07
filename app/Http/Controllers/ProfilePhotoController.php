<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfilePhotoController extends Controller
{
    public function __invoke(User $user): StreamedResponse
    {
        $requestUser = auth()->user();

        abort_unless(
            $requestUser->id === $user->id || $requestUser->isManager(),
            403,
            'Anda tidak dapat melihat foto profil pengguna ini.'
        );

        $path = $user->profile_photo_path;

        abort_unless(filled($path), 404);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ], 'inline');
    }
}
