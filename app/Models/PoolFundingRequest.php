<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoolFundingRequest extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'requested_by', 'amount', 'reference', 'description', 'attachment_path'];

    protected $casts = ['company_id' => 'integer'];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
