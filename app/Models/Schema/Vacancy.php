<?php

namespace App\Models\Schema;

use App\Http\Helpers\HashIdHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacancy extends Model
{
    use HasFactory;

    protected $fillable = [
        'department_id',
        'name',
        'color',
        'schema_id',
    ];

    public function schema(): BelongsTo
    {
        return $this->belongsTo(Schema::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function getIdHashAttribute(): string
    {
        return HashIdHelper::encode($this->id);
    }

    public function getDepartmentIdHashAttribute(): ?string
    {
        return $this->department_id ? HashIdHelper::encode($this->department_id) : null;
    }
}

