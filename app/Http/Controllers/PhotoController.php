<?php

namespace App\Http\Controllers;

use App\Models\FollowUpPhoto;
use App\Models\ReportPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PhotoController extends Controller
{
    public function report(ReportPhoto $photo)
    {
        Gate::authorize('view', $photo->report);

        return $this->serve($photo->path);
    }

    public function followUp(FollowUpPhoto $followUpPhoto)
    {
        Gate::authorize('view', $followUpPhoto->report);

        return $this->serve($followUpPhoto->path);
    }

    private function serve(string $path)
    {
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}