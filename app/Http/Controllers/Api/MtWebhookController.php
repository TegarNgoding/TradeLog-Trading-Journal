<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TradingAccount;
use App\Services\Sync\TradeSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MtWebhookController extends Controller
{
    public function receive(Request $request, TradeSyncService $syncService): JsonResponse
    {
        $token = $request->header('X-Webhook-Token')
            ?? $request->bearerToken()
            ?? $request->input('webhook_token');

        if (blank($token)) {
            return response()->json(['ok' => false, 'message' => 'Missing webhook token.'], 401);
        }

        $account = TradingAccount::where('webhook_token', $token)
            ->where('connection_method', 'ea_webhook')
            ->first();

        if (! $account) {
            return response()->json(['ok' => false, 'message' => 'Invalid webhook token.'], 401);
        }

        if (! $account->is_sync_enabled) {
            return response()->json(['ok' => false, 'message' => 'Account sync is paused.'], 403);
        }

        $log = $syncService->syncAccount($account, [
            'payload' => $request->all(),
            'broker_timezone' => $request->input('broker_timezone', 'UTC'),
        ]);

        return response()->json([
            'ok' => $log->status === 'success',
            'trades_added' => $log->trades_added,
            'message' => $log->message,
        ], $log->status === 'success' ? 200 : 422);
    }
}