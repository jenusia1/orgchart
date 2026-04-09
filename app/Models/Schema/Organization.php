<?php

namespace App\Models\Schema;

use App\Http\Helpers\HashIdHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use function dd;

class Organization extends Model
{
    protected $fillable = [
        'name',
        'logo',
        'color',
        'manager_id',
        'schema_id'
    ];

    public function schema(): BelongsTo
    {
        return $this->belongsTo(Schema::class);
    }

    public function default(): self
    {
        $this->name = 'Новая организация';
        $this->color = '112e68';
        $this->manager_id = null;

        return $this;
    }

    public function manager()
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class, 'schema_id', 'schema_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'schema_id', 'schema_id');
    }

    public function getIdHashAttribute(): string
    {
        return HashIdHelper::encode($this->id);
    }

    public function getManagerIdHashAttribute(): ?string
    {
        return $this->manager_id ? HashIdHelper::encode($this->manager_id) : null;
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo) return null;
        return Storage::url("schemas/{$this->schema->id_hash}/organization/{$this->logo}");
    }

    public function toArray()
    {
        $array = parent::toArray();
        $array['logo_url'] = $this->logo_url;
        return $array;
    }

}
