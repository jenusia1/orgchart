<?php

namespace App\Models\Schema;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaChange extends Model
{
    use HasFactory;

    protected $fillable = [
        'schema_id',
        'entity_type',
        'entity_id',
        'field',
        'old_value',
        'new_value',
        'user_id',
        'snapshot_id',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
    ];

    public function schema(): BelongsTo
    {
        return $this->belongsTo(Schema::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(SchemaSnapshot::class, 'snapshot_id');
    }
}

