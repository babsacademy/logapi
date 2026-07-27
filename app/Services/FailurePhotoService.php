<?php

namespace App\Services;

use App\Models\Equipement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FailurePhotoService
{
    public function store(?UploadedFile $photo, Equipement $equipement): ?string
    {
        return $photo?->store("failure-reports/{$equipement->uuid}", 'local');
    }

    public function delete(?string $path): void
    {
        if (filled($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
