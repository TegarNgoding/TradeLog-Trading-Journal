<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'timezone',
        'base_currency',
        'theme',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'notification_settings',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'notification_settings' => 'array',
        ];
    }

    public function tradingAccounts(): HasMany
    {
        return $this->hasMany(TradingAccount::class);
    }

    public function strategies(): HasMany
    {
        return $this->hasMany(Strategy::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function importBatches(): HasMany
    {
        return $this->hasMany(ImportBatch::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return ! is_null($this->two_factor_secret) && ! is_null($this->two_factor_confirmed_at);
    }

    public function toUserTimezone(Carbon|string|null $utcDateTime): ?Carbon
    {
        if (! $utcDateTime) {
            return null;
        }

        return Carbon::parse($utcDateTime, 'UTC')->setTimezone($this->timezone ?: 'Asia/Jakarta');
    }

    public function formatMoney(string|float|int|null $amount, ?string $currency = null, int $decimals = 2): string
    {
        if ($amount === null) {
            return '-';
        }

        $curr = $currency ?: $this->base_currency ?: 'USD';
        $numeric = (float) $amount;
        $prefix = $numeric < 0 ? '-' : '';
        $formatted = number_format(abs($numeric), $decimals, '.', ',');

        return match ($curr) {
            'IDR' => "{$prefix}Rp {$formatted}",
            'EUR' => "{$prefix}€{$formatted}",
            'GBP' => "{$prefix}£{$formatted}",
            'JPY' => "{$prefix}¥{$formatted}",
            default => "{$prefix}\${$formatted}",
        };
    }
protected ?TradingAccount $cachedDefaultAccount = null;

    public function ensureDefaultAccount(): TradingAccount
    {
        if ($this->cachedDefaultAccount !== null && $this->cachedDefaultAccount->exists) {
            return $this->cachedDefaultAccount;
        }

        if ($this->relationLoaded('tradingAccounts') && $this->tradingAccounts->isNotEmpty()) {
            return $this->cachedDefaultAccount = $this->tradingAccounts->sortBy('id')->first();
        }

        $account = $this->tradingAccounts()->oldest('id')->first();

        if ($account) {
            return $this->cachedDefaultAccount = $account;
        }

        return $this->cachedDefaultAccount = $this->tradingAccounts()->create([
            'name' => 'Jurnal Utama',
            'broker' => 'Manual',
            'platform' => 'Manual',
            'currency' => $this->base_currency ?: 'USD',
            'initial_balance' => 0,
            'status' => 'disconnected',
        ]);
    }
}