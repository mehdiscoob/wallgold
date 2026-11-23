<?php

namespace App\Modules\Alerts\Models;

use App\Models\User;
use App\Modules\Alerts\Enums\AlertDirection;
use App\Modules\Alerts\Enums\AlertStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    protected $fillable = [
        'user_id',
        'target_price',
        'direction',
        'status',
        'triggered_at',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'target_price' => 'decimal:8',
            'direction' => AlertDirection::class,
            'status' => AlertStatus::class,
            'triggered_at' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === AlertStatus::ACTIVE;
    }
}
