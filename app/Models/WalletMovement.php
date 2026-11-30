<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WalletMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'wallet_id', 'transaction_id', 'pool_funding_request_id', 'recorded_by',
        'direction', 'amount', 'balance_after',
    ];
}
