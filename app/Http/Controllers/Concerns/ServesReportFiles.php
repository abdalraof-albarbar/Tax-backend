<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Report photos and documents are the inspector's evidence, and an employee photo is
// personal, so they are kept on the private "local" disk (storage/app), never under public/.
// The only way to open one is a route that checks the token and the scope first,
// then calls this.
trait ServesReportFiles
{
    // the disk every report photo, document and employee photo is stored on
    private const REPORT_FILES_DISK = 'local';

    private function reportFileResponse(?string $path): StreamedResponse
    {
        $disk = Storage::disk(self::REPORT_FILES_DISK);

        // the row exists but its file is missing (an old upload that was lost)
        abort_if($path === null || ! $disk->exists($path), 404, 'File not found');

        // inline: the browser or the app shows it instead of saving it.
        // no-store: the file is not kept in a shared or browser cache after logout.
        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
