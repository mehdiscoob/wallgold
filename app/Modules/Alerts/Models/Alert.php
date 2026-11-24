<?php

namespace App\Modules\Alerts\Models;

use App\Models\User;
use App\Modules\Alerts\Database\Factories\AlertFactory;
use App\Modules\Alerts\Enums\AlertDirection;
use App\Modules\Alerts\Enums\AlertStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    use HasFactory;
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

    protected static function newFactory(): AlertFactory
    {
        return AlertFactory::new();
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
