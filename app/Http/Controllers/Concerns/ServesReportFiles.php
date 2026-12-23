<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Report photos and documents are the inspector's evidence, so they are kept
// on the private "local" disk (storage/app), never under public/.
// The only way to open one is a route that checks the token and the scope first,
// then calls this.
trait ServesReportFiles
{
    // the disk every report photo and document is stored on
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

    // Called after the row is gone for good. A file that could not be deleted
    // is written to the log, because the row cannot come back.
    private function deleteReportFile(string $path): void
    {
        if (! Storage::disk(self::REPORT_FILES_DISK)->delete($path)) {
            report(new RuntimeException("Report file was not deleted: $path"));
        }
    }
}
