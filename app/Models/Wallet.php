<?php

namespace App\Models;

use Cknow\Money\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wallet extends Model
{
    use HasFactory;

    public const SYSTEM_POOL_KEY = 'system-pool';

    private const MAX_BALANCE_MINOR_UNITS = 9999999999;

    protected $fillable = [
        'user_id',
        'balance',
        'system_key',
        'company_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function addToWallet(int|float|string $amount): void
    {
        $this->balance = $this->fromMinorUnits(
            $this->toMinorUnits($this->balance) + $this->toMinorUnits($amount)
        );
    }

    public function reduceFromWallet(int|float|string $amount): void
    {
        $this->balance = $this->fromMinorUnits(
            $this->toMinorUnits($this->balance) - $this->toMinorUnits($amount)
        );
    }

    public function hasSufficientBalance(int|float|string $amount): bool
    {
        return $this->toMinorUnits($this->balance) >= $this->toMinorUnits($amount);
    }

    public function canAddToWallet(int|float|string $amount): bool
    {
        return $this->toMinorUnits($this->balance) + $this->toMinorUnits($amount)
            <= self::MAX_BALANCE_MINOR_UNITS;
    }

    public function getFormattedBalanceAttribute(): Money
    {
        return Money::NGN($this->balance, true);
    }

    private function toMinorUnits(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function fromMinorUnits(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
