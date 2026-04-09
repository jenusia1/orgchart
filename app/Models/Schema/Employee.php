<?php

namespace App\Models\Schema;

use App\Http\Helpers\HashIdHelper;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'department_id',
        'firstname',
        'lastname',
        'middlename',
        'position',
        'phone',
        'mobile',
        'email',
        'country',
        'city',
        'post_index',
        'post_address',
        'room',
        'tags',
        'tasks',
        'hire_date',
        'dob',
        'status',
        'photo',
        'color',
        'order',
        'type',
        'schema_id',
    ];

    protected $casts = [
        'tags' => 'array',
        'hire_date' => 'date',
        'dob' => 'date',
    ];

    public function schema(): BelongsTo
    {
        return $this->belongsTo(Schema::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function managedDepartments(): HasMany
    {
        return $this->hasMany(Department::class, 'manager_id');
    }

    public function managedOrganization(): HasOne
    {
        return $this->hasOne(Organization::class, 'manager_id');
    }

    protected function IdHash(): Attribute
    {
        return Attribute::make(
            get: fn () => HashIdHelper::encode($this->id)
        );
    }

    public function getDepartmentIdHashAttribute(): ?string
    {
        return $this->department_id ? HashIdHelper::encode($this->department_id) : null;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::url("schemas/{$this->schema->id_hash}/employees/{$this->photo}") : null;
    }

    public function getTagsArrayAttribute(): ?array
    {
        return $this->tags ? json_decode($this->tags) : null;
    }

    public function getTasksArrayAttribute(): ?array
    {
        return $this->tasks ? json_decode($this->tasks) : null;
    }

    public function getHashIdAttribute()
    {
        return HashIdHelper::encode($this->id);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->firstname . ' ' . $this->lastname . ' ' . $this->middlename);
    }

    public function isInvestor(): bool
    {
        return $this->type === 'investor';
    }

    public function getIsInvestorAttribute(): bool
    {
        return $this->type === 'investor';
    }

}

