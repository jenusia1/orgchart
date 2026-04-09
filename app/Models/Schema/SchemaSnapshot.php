<?php

namespace App\Models\Schema;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchemaSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'schema_id',
        'data',
        'reason',
        'version',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function schema(): BelongsTo
    {
        return $this->belongsTo(Schema::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(SchemaChange::class, 'snapshot_id');
    }
}

