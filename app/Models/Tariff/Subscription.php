<?php

namespace App\Models\Tariff;

use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = ['user_id', 'tariff_id', 'expires_at', 'status'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    protected function formattedExpiresAt(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->expires_at
                ? \Carbon\Carbon::parse($this->expires_at)->locale('ru')->translatedFormat('d F Y')
                : null
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tariff()
    {
        return $this->belongsTo(Tariff::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
