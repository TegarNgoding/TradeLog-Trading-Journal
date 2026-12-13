<?php

namespace App\Http\Controllers;

use App\Models\TradeScreenshot;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScreenshotController extends Controller
{
    use AuthorizesRequests;

    public function show(TradeScreenshot $screenshot): StreamedResponse
    {
        $trade = $screenshot->trade()->with('account')->firstOrFail();
        $this->authorize('view', $trade);

        $disk = Storage::disk('local')->exists($screenshot->file_path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($screenshot->file_path), 404);

        return Storage::disk($disk)->response($screenshot->file_path);
    }
}