<?php

namespace App\Http\Controllers;

use App\Models\TradeAttachment;
use App\Models\TradeScreenshot;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScreenshotController extends Controller
{
    use AuthorizesRequests;

    public function show(Request $request, string $screenshot): StreamedResponse
    {
        if ($request->query('source') === 'attachment') {
            $attachment = TradeAttachment::with('trade.account')->findOrFail($screenshot);
            $this->authorize('view', $attachment->trade);

            return $this->streamStoredPath((string) $attachment->path);
        }

        $record = TradeScreenshot::with('trade.account')->findOrFail($screenshot);
        $this->authorize('view', $record->trade);

        return $this->streamStoredPath((string) $record->file_path);
    }

    private function streamStoredPath(string $storedPath): StreamedResponse
    {
        [$disk, $relativePath] = str_contains($storedPath, ':')
            ? explode(':', $storedPath, 2)
            : ['public', $storedPath];

        $candidates = array_values(array_unique([$disk, 'public', 'local']));

        foreach ($candidates as $candidate) {
            if ($candidate === 'supabase' && blank(config('filesystems.disks.supabase.bucket'))) {
                continue;
            }
            if ($candidate === 's3' && blank(config('filesystems.disks.s3.bucket'))) {
                continue;
            }

            try {
                if (Storage::disk($candidate)->exists($relativePath)) {
                    return Storage::disk($candidate)->response(
                        $relativePath,
                        basename($relativePath),
                        ['Cache-Control' => 'private, max-age=300'],
                        'inline'
                    );
                }
            } catch (\Throwable) {
                continue;
            }
        }

        abort(404, 'File screenshot tidak ditemukan di storage.');
    }
}