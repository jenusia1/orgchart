<?php

namespace App\Models\Schema;

use App\Http\Helpers\HashIdHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'name',
        'phone',
        'color',
        'info',
        'manager_id',
        'order',
        'schema_id',
    ];

    public function schema(): BelongsTo
    {
        return $this->belongsTo(Schema::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'department_id');
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(Vacancy::class, 'department_id');
    }

    public function getIdHashAttribute(): string
    {
        return HashIdHelper::encode($this->id);
    }

    public function getParentIdHashAttribute(): ?string
    {
        return $this->parent_id ? HashIdHelper::encode($this->parent_id) : null;
    }

    public function getManagerIdHashAttribute(): ?string
    {
        return $this->manager_id ? HashIdHelper::encode($this->manager_id) : null;
    }

    public function getHashidAttribute()
    {
        return HashIdHelper::encode($this->id);
    }

    public function getAllChildren(): \Illuminate\Support\Collection
    {
        $children = collect();

        foreach ($this->children as $child) {
            $children->push($child);
            $children = $children->merge($child->getAllChildren());
        }

        return $children;
    }

}

