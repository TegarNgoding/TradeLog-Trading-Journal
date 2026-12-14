<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Api\MtWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhook/mt', [MtWebhookController::class, 'receive'])
    ->middleware('throttle:120,1')
    ->name('api.webhook.mt');
    Route::match(['get', 'post'], '/cron/sync', function (Request $request) {
    $secret = (string) env('CRON_SECRET', '');
    $provided = (string) ($request->header('X-Cron-Secret') ?? $request->query('secret', ''));

    if ($secret === '' || ! hash_equals($secret, $provided)) {
        return response()->json(['message' => 'Unauthorized cron request.'], 401);
    }

    Artisan::call('tradelog:sync-accounts');

    return response()->json([
        'status' => 'ok',
        'output' => trim(Artisan::output()),
        'synced_at' => now()->toIso8601String(),
    ]);
})->middleware('throttle:30,1')->name('api.cron.sync');