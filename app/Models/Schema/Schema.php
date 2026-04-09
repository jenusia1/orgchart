<?php

namespace App\Models\Schema;

use App\Http\Helpers\HashIdHelper;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Schema extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'user_id',
        'published_at',
        'published_from_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): HasOne
    {
        return $this->hasOne(Organization::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(Vacancy::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(SchemaSnapshot::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(SchemaChange::class);
    }

    public function getIdHashAttribute()
    {
        return HashIdHelper::encode($this->id);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $id = HashIdHelper::decode($value);
        if (!$id) abort(404);

        return $this->where('id', $id)->firstOrFail();
    }

}

