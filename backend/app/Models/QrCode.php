<?php

namespace App\Models;

use App\Enums\QrStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class QrCode extends Model
{
    protected $fillable = ['token', 'batch_code'];

    protected function casts(): array
    {
        return [
            'status' => QrStatus::class,
            'claimed_at' => 'datetime',
        ];
    }

    public function item(): HasOne
    {
        return $this->hasOne(Item::class);
    }

    public function claimer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }
}
