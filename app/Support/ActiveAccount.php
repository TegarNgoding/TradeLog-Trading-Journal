<?php

namespace App\Support;

use App\Models\TradingAccount;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ActiveAccount
{
    public const SESSION_KEY = 'tradelog.active_account_id';

    public static function set(?int $accountId): void
    {
        if ($accountId === null) {
            session()->forget(self::SESSION_KEY);
            return;
        }

        $exists = Auth::user()
            ?->tradingAccounts()
            ->where('id', $accountId)
            ->exists();

        if ($exists) {
            session([self::SESSION_KEY => $accountId]);
        } else {
            session()->forget(self::SESSION_KEY);
        }
    }

    public static function id(): ?int
    {
        $id = session(self::SESSION_KEY);
        if (! $id) {
            return null;
        }

        $exists = Auth::user()
            ?->tradingAccounts()
            ->where('id', $id)
            ->exists();

        if (! $exists) {
            session()->forget(self::SESSION_KEY);
            return null;
        }

        return (int) $id;
    }

    public static function get(): ?TradingAccount
    {
        $id = self::id();
        return $id ? Auth::user()?->tradingAccounts()->find($id) : null;
    }

    public static function accountIds(): Collection
    {
        $user = Auth::user();
        if (! $user) {
            return collect();
        }

        $activeId = self::id();
        if ($activeId !== null) {
            return collect([$activeId]);
        }

        return $user->tradingAccounts()->pluck('id');
    }
}