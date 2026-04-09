<?php

namespace App\Models\Tariff;

use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    protected $fillable = ['name', 'price', 'max_employees', 'max_departments',
        'max_invites', 'editable', 'description', 'modules'];

    protected $casts = [
        'modules' => 'array',
        'can_edit' => 'boolean',
    ];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function isActive(): bool
    {
        return $this->subscriptions()->where('status', 'active')->exists();
    }
}
