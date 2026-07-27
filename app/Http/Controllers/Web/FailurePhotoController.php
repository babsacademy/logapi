<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Mouvement;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FailurePhotoController extends Controller
{
    public function __invoke(Mouvement $mouvement): StreamedResponse
    {
        Gate::authorize('view', $mouvement);
        abort_if(blank($mouvement->photo_path), 404);
        abort_unless(Storage::disk('local')->exists($mouvement->photo_path), 404);

        return Storage::disk('local')->response(
            $mouvement->photo_path,
            basename($mouvement->photo_path),
            ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'],
        );
    }
}
