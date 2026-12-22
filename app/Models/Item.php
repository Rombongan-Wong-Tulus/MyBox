<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    // qr_code_id, division_id, created_by, code diisi server
    protected $fillable = [
        'name', 'category', 'condition', 'location',
        'description', 'image_url', 'public_fields_config',
    ];

    protected function casts(): array
    {
        return ['public_fields_config' => 'array'];
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(QrCode::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
