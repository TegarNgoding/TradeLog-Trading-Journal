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

            if (filled($attachment->file_data)) {
                $binary = base64_decode((string) $attachment->file_data, true);
                if ($binary !== false && strlen($binary) > 0) {
                    $mime = $attachment->mime_type ?: 'image/jpeg';
                    $rawPath = str_contains((string) $attachment->path, ':')
                        ? explode(':', (string) $attachment->path, 2)[1]
                        : (string) $attachment->path;
                    $filename = basename($rawPath) ?: 'screenshot.jpg';

                    return response()->stream(function () use ($binary) {
                        echo $binary;
                    }, 200, [
                        'Content-Type' => $mime,
                        'Content-Length' => (string) strlen($binary),
                        'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
                        'Cache-Control' => 'private, max-age=3600',
                    ]);
                }
            }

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

        if ($disk === 'db') {
            abort(404, 'Data screenshot tidak ditemukan di database.');
        }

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
                        ['Cache-Control' => 'private, max-age=3600'],
                        'inline'
                    );
                }
            } catch (\Throwable $e) {
                report($e);
                continue;
            }
        }

        abort(404, 'File screenshot tidak ditemukan di storage.');
    }
}